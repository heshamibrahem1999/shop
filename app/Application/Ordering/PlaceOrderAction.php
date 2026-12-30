<?php

namespace App\Application\Ordering;

use App\Application\Catalog\InventoryService;
use App\Application\Promotions\CouponService;
use App\Application\Sellers\VendorMemberNotifier;
use App\Application\Shipping\ShippingService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Exceptions\EmptyCartException;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Domain\Ordering\Models\Order;
use App\Domain\Promotions\Models\CouponUsage;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the signed-in user's cart into one order per vendor.
 *
 * Stock is reserved with a conditional update inside the transaction
 * (decrement only while enough remains), so two buyers racing for the
 * last unit cannot both succeed; the loser rolls back with no orders
 * created and their cart untouched.
 */
final class PlaceOrderAction
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons,
        private readonly VendorMemberNotifier $memberNotifier,
        private readonly ShippingService $shipping,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @return Collection<int, Order>
     */
    public function execute(
        User $user,
        Address $address,
        PaymentMethod $paymentMethod = PaymentMethod::CashOnDelivery,
        ?string $notes = null,
        ?string $couponCode = null,
    ): Collection {
        if ($address->user_id !== $user->getKey()) {
            throw ValidationException::withMessages([
                'address_id' => 'Choose one of your own delivery addresses.',
            ]);
        }

        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new EmptyCartException;
        }

        [$orders, $lowStockAlerts] = DB::transaction(function () use ($user, $address, $paymentMethod, $notes, $couponCode, $lines): array {
            // Re-read every product fresh and locked, in a stable order,
            // so prices, availability and stock are current.
            $products = Product::query()
                ->with('vendor')
                ->whereIn('id', $lines->map(fn (CartLine $line): int => $line->product->getKey()))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $variants = ProductVariant::query()
                ->whereIn('id', $lines->map(fn (CartLine $line): ?int => $line->variant?->getKey())->filter())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $freshLines = $lines->map(function (CartLine $line) use ($products, $variants): CartLine {
                $product = $products->get($line->product->getKey());

                if ($product === null) {
                    throw ValidationException::withMessages([
                        'cart' => "{$line->product->name} is no longer available.",
                    ]);
                }

                $purchasable = Product::query()
                    ->publiclyVisible()
                    ->whereKey($product->getKey())
                    ->exists();

                if (! $purchasable) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} is no longer available for purchase.",
                    ]);
                }

                $variant = null;

                if ($line->variant !== null) {
                    $variant = $variants->get($line->variant->getKey());

                    if ($variant === null || ! $variant->is_active || $variant->product_id !== $product->getKey()) {
                        throw ValidationException::withMessages([
                            'cart' => __('That option is no longer available for :name.', ['name' => $product->name]),
                        ]);
                    }

                    $variant->setRelation('product', $product);
                    $variant->load('optionValues.group');
                } elseif ($product->hasVariants()) {
                    throw ValidationException::withMessages([
                        'cart' => __('Choose the options for :name first.', ['name' => $product->name]),
                    ]);
                }

                return new CartLine($product, $line->quantity, $variant);
            });

            foreach ($freshLines as $line) {
                if ($line->variant !== null) {
                    $reserved = ProductVariant::query()
                        ->whereKey($line->variant->getKey())
                        ->where('stock_quantity', '>=', $line->quantity)
                        ->decrement('stock_quantity', $line->quantity);

                    if ($reserved !== 1) {
                        throw new InsufficientStockException(
                            $line->product->name.' ('.$line->variantLabel().')',
                            (int) $line->variant->stock_quantity,
                        );
                    }
                } else {
                    $reserved = Product::query()
                        ->whereKey($line->product->getKey())
                        ->where('stock_quantity', '>=', $line->quantity)
                        ->decrement('stock_quantity', $line->quantity);

                    if ($reserved !== 1) {
                        throw new InsufficientStockException(
                            $line->product->name,
                            (int) $line->product->stock_quantity,
                        );
                    }
                }
            }

            // Variant stock changed, so mirror the new totals onto
            // the product rows before anything reads them.
            foreach ($freshLines->filter(fn (CartLine $line): bool => $line->variant !== null)
                ->unique(fn (CartLine $line): int => $line->product->getKey()) as $line) {
                $this->inventory->syncProductStock($line->product);
            }

            $groups = $freshLines
                ->groupBy(fn (CartLine $line): string => $line->product->vendor_id.'|'.$line->product->currency);

            // A coupon discounts only the order groups priced in its
            // currency; the discount is shared across them in
            // proportion to their subtotals. The coupon row is locked
            // while its usage limits are checked and recorded, so the
            // last allowed use cannot be spent twice.
            $coupon = null;
            $discountByGroup = [];

            if ($couponCode !== null && trim($couponCode) !== '') {
                $coupon = $this->coupons->findUsable($couponCode, $user, lock: true);

                $eligibleSubtotals = $groups
                    ->filter(fn (Collection $vendorLines): bool => $vendorLines->first()->product->currency === $coupon->currency)
                    ->map(fn (Collection $vendorLines): int => (int) $vendorLines->sum(
                        fn (CartLine $line): int => $line->lineTotalMinor(),
                    ))
                    ->all();

                $discountByGroup = $this->coupons->allocate($coupon, $eligibleSubtotals);
            }

            $orders = $groups
                ->map(function (Collection $vendorLines, string $groupKey) use ($user, $address, $paymentMethod, $notes, $coupon, $discountByGroup): Order {
                    $first = $vendorLines->first();
                    $subtotalMinor = (int) $vendorLines->sum(fn (CartLine $line): int => $line->lineTotalMinor());
                    $discountMinor = (int) ($discountByGroup[$groupKey] ?? 0);

                    // Delivery is priced per store from its shipping
                    // zones, matched on the address governorate/city.
                    // The free-over threshold looks at what the buyer
                    // pays for goods after any coupon. Stores without
                    // a matching zone ship free.
                    $shippingQuote = $this->shipping->quote(
                        $first->product->vendor_id,
                        $first->product->currency,
                        $address->state,
                        $address->city,
                        $subtotalMinor - $discountMinor,
                    );

                    $order = Order::query()->create([
                        'user_id' => $user->getKey(),
                        'vendor_id' => $first->product->vendor_id,
                        'address_id' => $address->getKey(),
                        'status' => OrderStatus::Pending,
                        'payment_method' => $paymentMethod,
                        'payment_status' => 'unpaid',
                        'currency' => $first->product->currency,
                        'subtotal_minor' => $subtotalMinor,
                        'shipping_minor' => $shippingQuote['fee_minor'],
                        'shipping_zone_name' => $shippingQuote['zone']?->name,
                        'discount_minor' => $discountMinor,
                        'coupon_code' => $discountMinor > 0 ? $coupon?->code : null,
                        'total_minor' => $subtotalMinor - $discountMinor + $shippingQuote['fee_minor'],
                        'recipient_name' => $address->recipient_name,
                        'phone' => $address->phone,
                        'country_code' => $address->country_code,
                        'state' => $address->state,
                        'city' => $address->city,
                        'postal_code' => $address->postal_code,
                        'address_line_1' => $address->address_line_1,
                        'address_line_2' => $address->address_line_2,
                        'notes' => $notes,
                    ]);

                    foreach ($vendorLines as $line) {
                        $order->items()->create([
                            'product_id' => $line->product->getKey(),
                            'product_variant_id' => $line->variant?->getKey(),
                            'product_name' => $line->product->name,
                            'product_sku' => $line->variant?->sku ?: $line->product->sku,
                            'variant_label' => $line->variantLabel(),
                            'unit_price_minor' => $line->unitPriceMinor(),
                            'quantity' => $line->quantity,
                            'line_total_minor' => $line->lineTotalMinor(),
                        ]);
                    }

                    return $order->load(['items', 'vendor']);
                })
                ->values();

            // Stock ledger: one entry per line, tied to the order
            // that took the units.
            $orderByGroup = $orders->keyBy(
                fn (Order $order): string => $order->vendor_id.'|'.$order->currency,
            );

            foreach ($freshLines as $line) {
                $stockAfter = $line->variant !== null
                    ? (int) ProductVariant::query()->whereKey($line->variant->getKey())->value('stock_quantity')
                    : (int) Product::query()->whereKey($line->product->getKey())->value('stock_quantity');

                $this->inventory->record(
                    $line->product,
                    $line->variant,
                    'order',
                    -$line->quantity,
                    $stockAfter,
                    $user,
                    $orderByGroup->get($line->product->vendor_id.'|'.$line->product->currency),
                );
            }

            if ($coupon !== null) {
                $discountedOrders = $orders->filter(
                    fn (Order $order): bool => (int) $order->discount_minor > 0,
                );

                CouponUsage::query()->create([
                    'coupon_id' => $coupon->getKey(),
                    'user_id' => $user->getKey(),
                    'order_id' => $discountedOrders->first()?->getKey(),
                    'discount_minor' => (int) $discountedOrders->sum('discount_minor'),
                    'currency' => $coupon->currency,
                ]);
            }

            // Products whose stock crossed their alert level with
            // this order. Alerting once per crossing: a product
            // already at or below the level does not alert again
            // until it has been restocked above it.
            $lowStockAlerts = [];

            foreach ($freshLines->groupBy(fn (CartLine $line): int => $line->product->getKey()) as $productLines) {
                $line = $productLines->first();
                $threshold = $line->product->effectiveLowStockThreshold();
                $stockBefore = (int) $line->product->stock_quantity;
                $stockAfter = $stockBefore - (int) $productLines->sum('quantity');

                if ($stockBefore > $threshold && $stockAfter <= $threshold) {
                    $product = clone $line->product;
                    $product->stock_quantity = $stockAfter;
                    $lowStockAlerts[] = [$product, $threshold];
                }
            }

            $this->cart->clear();

            return [$orders, $lowStockAlerts];
        });

        // Tell the store team members who handle orders. Sent after the
        // transaction commits so a notification failure can never roll
        // back a placed order.
        foreach ($orders as $order) {
            $order->load(['vendor', 'user']);
            $this->memberNotifier->notify(
                $order->vendor,
                ['vendor_owner', 'vendor_admin', 'fulfillment_staff'],
                NewOrderNotification::forOrder($order),
            );
        }

        foreach ($lowStockAlerts as [$product, $threshold]) {
            $this->memberNotifier->notify(
                $product->vendor,
                ['vendor_owner', 'vendor_admin', 'inventory_manager'],
                LowStockNotification::forProduct($product, $threshold),
            );
        }

        return $orders;
    }
}
