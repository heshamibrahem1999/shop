<?php

namespace App\Livewire\Vendor\Inventory;

use App\Application\Catalog\InventoryService;
use App\Domain\Catalog\Models\InventoryMovement;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Stock levels for every product and variant, manual adjustments
 * with a reason, and the movement ledger behind them.
 */
#[Layout('layouts.app')]
#[Title('Inventory')]
final class Index extends Component
{
    use WithPagination;

    public Vendor $vendor;

    public string $search = '';

    public string $type = '';

    /** "product:{id}" or "variant:{id}" */
    public string $target = '';

    public ?int $adjustment = null;

    public string $reason = '';

    public function mount(Vendor $vendor): void
    {
        $this->authorizeInventory($vendor);
        $this->vendor = $vendor;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function adjust(): void
    {
        $this->authorizeInventory($this->vendor);

        $this->validate([
            'target' => ['required', 'string'],
            'adjustment' => ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        [$kind, $id] = array_pad(explode(':', $this->target), 2, '0');

        if ($kind === 'variant') {
            $variant = ProductVariant::query()
                ->whereHas('product', fn ($query) => $query->where('vendor_id', $this->vendor->getKey()))
                ->with('product')
                ->findOrFail((int) $id);
            $product = $variant->product;
        } else {
            $variant = null;
            $product = $this->vendor->products()->findOrFail((int) $id);
        }

        app(InventoryService::class)->adjust(
            $product,
            $variant,
            (int) $this->adjustment,
            $this->reason,
            auth()->user(),
        );

        $this->adjustment = null;
        $this->reason = '';
        session()->flash('status', __('Stock adjusted.'));
    }

    public function render(): View
    {
        $products = $this->vendor->products()
            ->with(['variants.optionValues.group'])
            ->when($this->search !== '', fn ($query) => $query
                ->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('sku', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->get();

        $movements = InventoryMovement::query()
            ->where('vendor_id', $this->vendor->getKey())
            ->with(['product', 'variant.optionValues.group', 'user', 'order'])
            ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
            ->latest()
            ->paginate(20);

        return view('livewire.vendor.inventory.index', [
            'products' => $products,
            'movements' => $movements,
        ]);
    }

    private function authorizeInventory(Vendor $vendor): void
    {
        $user = auth()->user();

        abort_unless(
            $user !== null
                && (Gate::forUser($user)->allows('manageInventory', $vendor)
                    || Gate::forUser($user)->allows('manageCatalog', $vendor)),
            403,
        );
    }
}
