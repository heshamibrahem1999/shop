<?php

namespace App\Livewire\Orders;

use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Returns\OrderReturnService;
use App\Application\Storefront\RecentlyViewedService;
use App\Application\Storefront\RecommendationService;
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

    public string $return_reason = '';

    /** @var array<int, int> order item id => quantity to return */
    public array $return_quantities = [];

    public function mount(Order $order): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $order->user_id === $user->getKey(), 404);

        $this->order = $order->load(['vendor', 'items', 'returns.items']);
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

    public function requestReturn(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $this->order->user_id === $user->getKey(), 404);

        $this->validate([
            'return_reason' => ['required', 'string', 'max:2000'],
            'return_quantities' => ['array'],
            'return_quantities.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $return = app(OrderReturnService::class)->request(
            $user,
            $this->order,
            $this->return_reason,
            array_map('intval', $this->return_quantities),
        );

        $this->return_reason = '';
        $this->return_quantities = [];
        $this->order = $this->order->fresh(['vendor', 'items', 'returns.items']);

        session()->flash('status', 'Return '.$return->reference().' requested. The store will review it and let you know.');
    }

    public function render(): View
    {
        $order = $this->order->fresh(['vendor', 'items', 'returns.items']);

        return view('livewire.orders.show', [
            'order' => $order,
            'returnableQuantities' => app(OrderReturnService::class)->returnableQuantities($order),
            'recentlyViewedProducts' => app(RecentlyViewedService::class)->products(),
            'recommendedProducts' => app(RecommendationService::class)->forShopper(),
        ]);
    }
}
