<?php

namespace App\Application\Returns;

use App\Application\Catalog\InventoryService;
use App\Application\Payouts\PayoutService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Returns\Enums\ReturnStatus;
use App\Domain\Returns\Models\OrderReturn;
use App\Models\User;
use App\Notifications\OrderReturnStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buyer return requests on delivered orders and the store-side handling:
 * approve or reject, mark the parcel received (which restocks), then
 * record the manual cash refund.
 */
final class OrderReturnService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PayoutService $payouts,
    ) {}

    /**
     * Quantities of each order item that can still be returned: what was
     * delivered minus what earlier live return requests already cover.
     * Rejected requests free their quantities again.
     *
     * @return array<int, int> order item id => returnable quantity
     */
    public function returnableQuantities(Order $order): array
    {
        $alreadyReturning = [];

        $liveReturns = $order->returns()
            ->where('status', '!=', ReturnStatus::Rejected->value)
            ->with('items')
            ->get();

        foreach ($liveReturns as $return) {
            foreach ($return->items as $item) {
                if ($item->order_item_id !== null) {
                    $alreadyReturning[$item->order_item_id] = ($alreadyReturning[$item->order_item_id] ?? 0) + $item->quantity;
                }
            }
        }

        $returnable = [];

        foreach ($order->items as $item) {
            $returnable[$item->getKey()] = max(0, $item->quantity - ($alreadyReturning[$item->getKey()] ?? 0));
        }

        return $returnable;
    }

    /**
     * @param  array<int, int>  $quantities  order item id => quantity to return
     */
    public function request(User $buyer, Order $order, string $reason, array $quantities): OrderReturn
    {
        if ($order->user_id !== $buyer->getKey()) {
            throw ValidationException::withMessages([
                'return' => 'You can only request a return on your own orders.',
            ]);
        }

        if ($order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages([
                'return' => 'Returns can be requested once an order has been delivered.',
            ]);
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'return_reason' => 'Tell the store why you are returning these items.',
            ]);
        }

        $order->loadMissing('items');
        $returnable = $this->returnableQuantities($order);
        $lines = [];

        foreach ($quantities as $orderItemId => $quantity) {
            $quantity = (int) $quantity;

            if ($quantity < 1) {
                continue;
            }

            $item = $order->items->firstWhere('id', (int) $orderItemId);

            if ($item === null) {
                throw ValidationException::withMessages([
                    'return' => 'One of the selected items is not part of this order.',
                ]);
            }

            if ($quantity > ($returnable[$item->getKey()] ?? 0)) {
                throw ValidationException::withMessages([
                    'return' => 'Only '.($returnable[$item->getKey()] ?? 0)." of {$item->product_name} can still be returned.",
                ]);
            }

            $lines[] = [$item, $quantity];
        }

        if ($lines === []) {
            throw ValidationException::withMessages([
                'return' => 'Choose at least one item to return.',
            ]);
        }

        return DB::transaction(function () use ($buyer, $order, $reason, $lines): OrderReturn {
            $refundMinor = (int) collect($lines)->sum(
                fn (array $line): int => $line[0]->unit_price_minor * $line[1],
            );

            $return = OrderReturn::query()->create([
                'order_id' => $order->getKey(),
                'user_id' => $buyer->getKey(),
                'vendor_id' => $order->vendor_id,
                'status' => ReturnStatus::Requested,
                'refund_status' => 'pending',
                'currency' => $order->currency,
                'refund_amount_minor' => $refundMinor,
                'reason' => $reason,
            ]);

            foreach ($lines as [$item, $quantity]) {
                $return->items()->create([
                    'order_item_id' => $item->getKey(),
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $item->product_name,
                    'unit_price_minor' => $item->unit_price_minor,
                    'quantity' => $quantity,
                    'line_total_minor' => $item->unit_price_minor * $quantity,
                ]);
            }

            return $return->load(['items', 'order', 'vendor', 'user']);
        });
    }

    public function approve(OrderReturn $return, ?string $vendorNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Approved, [
            'vendor_note' => $vendorNote ?: $return->vendor_note,
            'approved_at' => now(),
        ]);
    }

    public function reject(OrderReturn $return, ?string $vendorNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Rejected, [
            'vendor_note' => $vendorNote ?: $return->vendor_note,
            'rejected_at' => now(),
            'refund_status' => 'not_due',
        ]);
    }

    /**
     * The parcel is back with the store: restock each item once and
     * leave the refund pending until the cash is handed back.
     */
    public function markReceived(OrderReturn $return): OrderReturn
    {
        $updated = DB::transaction(function () use ($return): OrderReturn {
            $return = OrderReturn::query()->lockForUpdate()->findOrFail($return->getKey());
            $this->assertTransition($return, ReturnStatus::Received);

            foreach ($return->items()->where('restocked', false)->get() as $item) {
                if ($item->product_id !== null) {
                    $product = Product::query()->find($item->product_id);

                    if ($product !== null) {
                        $variant = $item->product_variant_id !== null
                            ? ProductVariant::query()->find($item->product_variant_id)
                            : null;

                        $this->inventory->restock(
                            $product,
                            $variant,
                            $item->quantity,
                            'return',
                            $return->order,
                        );
                    }
                }

                $item->forceFill(['restocked' => true])->save();
            }

            $return->forceFill([
                'status' => ReturnStatus::Received,
                'received_at' => now(),
                'refund_status' => 'pending',
            ])->save();

            return $return->fresh(['items', 'order', 'vendor', 'user']);
        });

        $this->notifyBuyer($updated);

        return $updated;
    }

    /**
     * Cash-on-delivery refunds are paid back by hand; the note records
     * how (cash, transfer reference, and so on).
     */
    public function markRefunded(OrderReturn $return, string $refundNote): OrderReturn
    {
        if (trim($refundNote) === '') {
            throw ValidationException::withMessages([
                'refund_note' => 'Note how the refund was paid back, for example cash handed to the courier.',
            ]);
        }

        $refunded = $this->transition($return, ReturnStatus::Refunded, [
            'refund_note' => trim($refundNote),
            'refund_status' => 'paid',
            'refunded_at' => now(),
        ]);

        // The store gives the refunded earnings back (and gets its
        // commission on them returned) in the payout ledger.
        $this->payouts->reverseReturn($refunded);

        return $refunded;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(OrderReturn $return, ReturnStatus $next, array $attributes): OrderReturn
    {
        $updated = DB::transaction(function () use ($return, $next, $attributes): OrderReturn {
            $return = OrderReturn::query()->lockForUpdate()->findOrFail($return->getKey());
            $this->assertTransition($return, $next);

            $return->forceFill(['status' => $next, ...$attributes])->save();

            return $return->fresh(['items', 'order', 'vendor', 'user']);
        });

        $this->notifyBuyer($updated);

        return $updated;
    }

    private function assertTransition(OrderReturn $return, ReturnStatus $next): void
    {
        if (! $return->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'return' => "A return that is {$return->status->label()} cannot become {$next->label()}.",
            ]);
        }
    }

    private function notifyBuyer(OrderReturn $return): void
    {
        $return->loadMissing(['order', 'user']);
        $return->user?->notify(OrderReturnStatusNotification::forReturn($return));
    }
}
