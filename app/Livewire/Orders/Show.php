<?php

namespace App\Livewire\Orders;

use App\Application\Ordering\UpdateOrderStatusAction;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Order details')]
final class Show extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $order->user_id === $user->getKey(), 404);

        $this->order = $order->load(['vendor', 'items']);
    }

    public function cancelOrder(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $this->order->user_id === $user->getKey(), 404);

        if ($this->order->status !== OrderStatus::Pending) {
            $this->addError('status', 'Only a pending order can be cancelled. Contact the store for help with this order.');

            return;
        }

        $this->order = app(UpdateOrderStatusAction::class)
            ->execute($this->order, OrderStatus::Cancelled);

        session()->flash('status', 'Order '.$this->order->reference().' has been cancelled and its items returned to stock.');
    }

    public function render(): View
    {
        return view('livewire.orders.show', [
            'order' => $this->order->fresh(['vendor', 'items']),
        ]);
    }
}
