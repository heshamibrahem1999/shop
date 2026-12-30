<?php

namespace App\Livewire\Vendor\Orders;

use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Returns\OrderReturnService;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Order details')]
final class Show extends Component
{
    public Vendor $vendor;

    public Order $order;

    public string $return_note = '';

    public string $refund_note = '';

    public function mount(Vendor $vendor, Order $order): void
    {
        Gate::authorize('manageOrders', $vendor);

        abort_unless($order->vendor_id === $vendor->getKey(), 404);

        $this->vendor = $vendor;
        $this->order = $order->load(['user', 'items', 'returns.items']);
    }

    public function updateStatus(string $status): void
    {
        Gate::authorize('manageOrders', $this->vendor);

        $next = OrderStatus::tryFrom($status);

        abort_if($next === null, 422);

        $this->order = app(UpdateOrderStatusAction::class)->execute($this->order, $next);

        session()->flash('status', __('Order :reference is now :status.', ['reference' => $this->order->reference(), 'status' => $next->label()]));
    }

    public function approveReturn(string $returnPublicId): void
    {
        $return = app(OrderReturnService::class)->approve($this->findReturn($returnPublicId), trim($this->return_note) ?: null);
        $this->afterReturnChange($return, 'approved');
    }

    public function rejectReturn(string $returnPublicId): void
    {
        $return = app(OrderReturnService::class)->reject($this->findReturn($returnPublicId), trim($this->return_note) ?: null);
        $this->afterReturnChange($return, 'rejected');
    }

    public function markReturnReceived(string $returnPublicId): void
    {
        $return = app(OrderReturnService::class)->markReceived($this->findReturn($returnPublicId));
        $this->afterReturnChange($return, 'received and restocked');
    }

    public function markReturnRefunded(string $returnPublicId): void
    {
        $this->validate(['refund_note' => ['required', 'string', 'max:2000']]);

        $return = app(OrderReturnService::class)->markRefunded($this->findReturn($returnPublicId), $this->refund_note);
        $this->refund_note = '';
        $this->afterReturnChange($return, 'refunded');
    }

    public function render(): View
    {
        return view('livewire.vendor.orders.show', [
            'vendor' => $this->vendor,
            'order' => $this->order->fresh(['user', 'items', 'returns.items']),
        ]);
    }

    private function findReturn(string $returnPublicId): OrderReturn
    {
        Gate::authorize('manageOrders', $this->vendor);

        return OrderReturn::query()
            ->where('public_id', $returnPublicId)
            ->where('vendor_id', $this->vendor->getKey())
            ->where('order_id', $this->order->getKey())
            ->firstOrFail();
    }

    private function afterReturnChange(OrderReturn $return, string $verb): void
    {
        $this->return_note = '';
        $this->order = $this->order->fresh(['user', 'items', 'returns.items']);

        session()->flash('status', 'Return '.$return->reference().' '.$verb.'.');
    }
}
