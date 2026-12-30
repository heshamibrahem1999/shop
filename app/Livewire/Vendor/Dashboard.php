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

    public bool $vacation_mode = false;

    public string $vacation_message = '';

    public string $vacation_until = '';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('view', $vendor);

        $this->vendor = $vendor;
        $this->vacation_mode = (bool) $vendor->vacation_mode;
        $this->vacation_message = (string) $vendor->vacation_message;
        $this->vacation_until = $vendor->vacation_until?->toDateString() ?? '';
    }

    /**
     * Pause or reopen the store. While vacation mode is on, products
     * leave the public storefront and cannot be added to a cart or
     * checked out; existing orders keep moving as usual.
     */
    public function saveVacation(): void
    {
        Gate::authorize('update', $this->vendor);

        $validated = $this->validate([
            'vacation_mode' => ['boolean'],
            'vacation_message' => ['nullable', 'string', 'max:255'],
            'vacation_until' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $this->vendor->update([
            'vacation_mode' => $validated['vacation_mode'],
            'vacation_message' => $validated['vacation_mode']
                ? (trim((string) $validated['vacation_message']) ?: null)
                : null,
            'vacation_until' => $validated['vacation_mode']
                ? ($validated['vacation_until'] ?: null)
                : null,
        ]);

        $this->vendor->refresh();
        $this->vacation_message = (string) $this->vendor->vacation_message;
        $this->vacation_until = $this->vendor->vacation_until?->toDateString() ?? '';

        session()->flash('status', $this->vendor->isOnVacation()
            ? __('Vacation mode is on. Your products are hidden from shoppers until the store reopens.')
            : __('Vacation mode is off. Your store is open again.'));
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

        // The blade reads the public property, so keep the counted model there.
        $this->vendor = $vendor;

        $lowStockProducts = $vendor->products()
            ->where('status', ProductStatus::Active->value)
            ->orderBy('stock_quantity')
            ->get()
            ->filter(fn ($product): bool => $product->isLowStock())
            ->values();

        return view('livewire.vendor.dashboard', [
            'vendor' => $vendor,
            'lowStockProducts' => $lowStockProducts,
            'canManageVacation' => Gate::allows('update', $vendor),
        ]);
    }
}
