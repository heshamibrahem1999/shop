<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Exceptions\EmptyCartException;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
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
    ) {}

    /**
     * @return Collection<int, Order>
     */
    public function execute(
        User $user,
        Address $address,
        PaymentMethod $paymentMethod = PaymentMethod::CashOnDelivery,
        ?string $notes = null,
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

        $orders = DB::transaction(function () use ($user, $address, $paymentMethod, $notes, $lines): Collection {
            // Re-read every product fresh and locked, in a stable order,
            // so prices, availability and stock are current.
            $products = Product::query()
                ->whereIn('id', $lines->map(fn (CartLine $line): int => $line->product->getKey()))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $freshLines = $lines->map(function (CartLine $line) use ($products): CartLine {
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

                return new CartLine($product, $line->quantity);
            });

            foreach ($freshLines as $line) {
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

            $orders = $freshLines
                ->groupBy(fn (CartLine $line): string => $line->product->vendor_id.'|'.$line->product->currency)
                ->map(function (Collection $vendorLines) use ($user, $address, $paymentMethod, $notes): Order {
                    $first = $vendorLines->first();
                    $subtotalMinor = (int) $vendorLines->sum(fn (CartLine $line): int => $line->lineTotalMinor());

                    $order = Order::query()->create([
                        'user_id' => $user->getKey(),
                        'vendor_id' => $first->product->vendor_id,
                        'address_id' => $address->getKey(),
                        'status' => OrderStatus::Pending,
                        'payment_method' => $paymentMethod,
                        'payment_status' => 'unpaid',
                        'currency' => $first->product->currency,
                        'subtotal_minor' => $subtotalMinor,
                        'shipping_minor' => 0,
                        'total_minor' => $subtotalMinor,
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
                            'product_name' => $line->product->name,
                            'product_sku' => $line->product->sku,
                            'unit_price_minor' => $line->product->price_minor,
                            'quantity' => $line->quantity,
                            'line_total_minor' => $line->lineTotalMinor(),
                        ]);
                    }

                    return $order->load(['items', 'vendor']);
                })
                ->values();

            $this->cart->clear();

            return $orders;
        });

        return $orders;
    }
}
