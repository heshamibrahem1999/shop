<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateOrderStatusAction
{
    public function execute(Order $order, OrderStatus $next): Order
    {
        return DB::transaction(function () use ($order, $next): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if (! $order->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "An order that is {$order->status->label()} cannot become {$next->label()}.",
                ]);
            }

            if ($next === OrderStatus::Cancelled) {
                $this->restock($order);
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

            return $order->fresh(['items', 'vendor', 'user']);
        });
    }

    private function restock(Order $order): void
    {
        foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
            Product::query()
                ->whereKey($item->product_id)
                ->increment('stock_quantity', $item->quantity);
        }
    }
}
