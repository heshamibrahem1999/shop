<?php

namespace App\Livewire\Vendor\Orders;

use App\Application\Ordering\UpdateOrderStatusAction;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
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

    public function mount(Vendor $vendor, Order $order): void
    {
        Gate::authorize('manageOrders', $vendor);

        abort_unless($order->vendor_id === $vendor->getKey(), 404);

        $this->vendor = $vendor;
        $this->order = $order->load(['user', 'items']);
    }

    public function updateStatus(string $status): void
    {
        Gate::authorize('manageOrders', $this->vendor);

        $next = OrderStatus::tryFrom($status);

        abort_if($next === null, 422);

        $this->order = app(UpdateOrderStatusAction::class)->execute($this->order, $next);

        session()->flash('status', 'Order '.$this->order->reference().' is now '.$next->label().'.');
    }

    public function render(): View
    {
        return view('livewire.vendor.orders.show', [
            'vendor' => $this->vendor,
            'order' => $this->order->fresh(['user', 'items']),
        ]);
    }
}
