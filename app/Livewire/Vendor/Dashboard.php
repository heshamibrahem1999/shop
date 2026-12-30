<?php

namespace App\Livewire\Vendor;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Store dashboard')]
final class Dashboard extends Component
{
    public Vendor $vendor;

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('view', $vendor);

        $this->vendor = $vendor;
    }

    public function render(): View
    {
        $activeStatus = VendorMembershipStatus::Active->value;

        $vendor = Vendor::query()
            ->with([
                'memberships' => fn (HasMany $query) => $query
                    ->where('status', $activeStatus)
                    ->with('user')
                    ->orderBy('created_at'),
            ])
            ->withCount([
                'memberships as active_members_count' => fn (Builder $query) => $query
                    ->where('status', $activeStatus),
                'products',
                'orders',
            ])
            ->findOrFail($this->vendor->getKey());

        Gate::authorize('view', $vendor);

        $lowStockProducts = $vendor->products()
            ->where('status', ProductStatus::Active->value)
            ->orderBy('stock_quantity')
            ->get()
            ->filter(fn ($product): bool => $product->isLowStock())
            ->values();

        return view('livewire.vendor.dashboard', [
            'vendor' => $vendor,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
