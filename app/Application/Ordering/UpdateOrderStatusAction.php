<?php

namespace App\Application\Ordering;

use App\Application\Catalog\InventoryService;
use App\Application\GiftCards\GiftCardService;
use App\Application\Loyalty\LoyaltyService;
use App\Application\Payouts\PayoutService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateOrderStatusAction
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PayoutService $payouts,
        private readonly LoyaltyService $loyalty,
        private readonly GiftCardService $giftCards,
    ) {}

    public function execute(Order $order, OrderStatus $next): Order
    {
        $updated = DB::transaction(function () use ($order, $next): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if (! $order->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "An order that is {$order->status->label()} cannot become {$next->label()}.",
                ]);
            }

            if ($next === OrderStatus::Cancelled) {
                $this->restock($order);
                // Points and gift-card money spent on the order go
                // back to the buyer.
                $this->loyalty->refundForCancelledOrder($order);
                $this->giftCards->refundForCancelledOrder($order);
            }

            $order->forceFill([
                'status' => $next,
                'confirmed_at' => $next === OrderStatus::Confirmed ? now() : $order->confirmed_at,
                'shipped_at' => $next === OrderStatus::Shipped ? now() : $order->shipped_at,
                'delivered_at' => $next === OrderStatus::Delivered ? now() : $order->delivered_at,
                'cancelled_at' => $next === OrderStatus::Cancelled ? now() : $order->cancelled_at,
                'payment_status' => $next === OrderStatus::Delivered
                    ? 'paid'
                    : $order->payment_status,
            ])->save();

            if ($next === OrderStatus::Delivered) {
                // The store earns its money and the buyer earns
                // points once the order is in their hands.
                $this->payouts->recordDelivered($order);
                $this->loyalty->earnForOrder($order);
            }

            return $order->fresh(['items', 'vendor', 'user']);
        });

        // The buyer hears about every status change, by mail and in
        // their notification list. Sent after commit so it can never
        // roll back the transition itself.
        $updated->user?->notify(OrderStatusChangedNotification::forOrder($updated));

        return $updated;
    }

    private function restock(Order $order): void
    {
        foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
            $product = Product::query()->find($item->product_id);

            if ($product === null) {
                continue;
            }

            $variant = $item->product_variant_id !== null
                ? ProductVariant::query()->find($item->product_variant_id)
                : null;

            $this->inventory->restock($product, $variant, $item->quantity, 'cancel', $order);
        }
    }
}
