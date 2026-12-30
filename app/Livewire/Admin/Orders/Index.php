<?php

namespace App\Livewire\Admin\Orders;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin orders')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $status = OrderStatus::tryFrom($this->status);
        $search = trim($this->search);

        return view('livewire.admin.orders.index', [
            'orders' => Order::query()
                ->with(['user', 'vendor', 'items'])
                ->when($status !== null, fn ($query) => $query->where('status', $status->value))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->whereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'))
                        ->orWhereHas('vendor', fn ($vendorQuery) => $vendorQuery
                            ->where('name', 'like', '%'.$search.'%'));

                    if (is_numeric(ltrim($search, '#'))) {
                        $inner->orWhere('id', (int) ltrim($search, '#'));
                    }
                }))
                ->latest()
                ->paginate(15),
            'statuses' => OrderStatus::cases(),
            'counts' => Order::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }
}
