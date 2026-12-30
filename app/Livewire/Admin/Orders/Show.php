<?php

namespace App\Livewire\Admin\Orders;

use App\Application\Admin\AdminAuditLogger;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Admin order details')]
final class Show extends Component
{
    use AuthorizesAdmin;

    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = $order->load(['user', 'vendor', 'items']);
    }

    /**
     * Administrators may move an order along the same transitions the
     * store can, for example when a store cannot act. Invalid jumps are
     * rejected by the shared action, which also restocks on cancel.
     */
    public function updateStatus(string $status): void
    {
        $next = OrderStatus::tryFrom($status);

        abort_if($next === null, 422);

        $fromStatus = $this->order->status->value;
        $this->order = app(UpdateOrderStatusAction::class)->execute($this->order, $next);

        app(AdminAuditLogger::class)->log('order.status_changed', $this->order, [
            'from_status' => $fromStatus,
            'to_status' => $next->value,
            'vendor' => $this->order->vendor?->name,
        ], 'Order '.$this->order->reference());

        session()->flash('status', __('Order :reference is now :status.', ['reference' => $this->order->reference(), 'status' => $next->label()]));
    }

    public function render(): View
    {
        return view('livewire.admin.orders.show', [
            'order' => $this->order->fresh(['user', 'vendor', 'items']),
        ]);
    }
}
