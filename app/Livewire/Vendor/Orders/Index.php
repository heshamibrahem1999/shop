<?php

namespace App\Livewire\Vendor\Orders;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Store orders')]
final class Index extends Component
{
    use WithPagination;

    public Vendor $vendor;

    #[Url]
    public string $status = '';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('manageOrders', $vendor);

        $this->vendor = $vendor;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('manageOrders', $this->vendor);

        $status = OrderStatus::tryFrom($this->status);

        return view('livewire.vendor.orders.index', [
            'vendor' => $this->vendor,
            'orders' => $this->vendor->orders()
                ->with(['user', 'items'])
                ->when($status !== null, fn ($query) => $query->where('status', $status->value))
                ->latest()
                ->paginate(15),
            'statuses' => OrderStatus::cases(),
            'counts' => $this->vendor->orders()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }
}
