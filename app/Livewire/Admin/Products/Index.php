<?php

namespace App\Livewire\Admin\Products;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin products')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $vendor = '';

    #[Url]
    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedVendor(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Take any product off the storefront. Archiving is reversible with
     * restore(), so it is the moderation action for listings that break
     * marketplace rules.
     */
    public function archive(string $productPublicId): void
    {
        $product = $this->findProduct($productPublicId);

        if ($product->status === ProductStatus::Archived) {
            throw ValidationException::withMessages([
                'product' => "{$product->name} is already archived.",
            ]);
        }

        $fromStatus = $product->status->value;
        $product->forceFill(['status' => ProductStatus::Archived])->save();

        app(AdminAuditLogger::class)->log('product.archived', $product, [
            'from_status' => $fromStatus,
            'vendor' => $product->vendor?->name,
        ]);

        session()->flash('status', "{$product->name} has been archived and is no longer on sale.");
    }

    /**
     * Bring an archived product back. It returns to active when its
     * store is active; otherwise it waits as a draft.
     */
    public function restore(string $productPublicId): void
    {
        $product = $this->findProduct($productPublicId);

        if ($product->status !== ProductStatus::Archived) {
            throw ValidationException::withMessages([
                'product' => "Only archived products can be restored; {$product->name} is {$product->status->label()}.",
            ]);
        }

        $restored = $product->vendor?->status === VendorStatus::Active
            ? ProductStatus::Active
            : ProductStatus::Draft;

        $product->forceFill(['status' => $restored])->save();

        app(AdminAuditLogger::class)->log('product.restored', $product, [
            'to_status' => $restored->value,
            'vendor' => $product->vendor?->name,
        ]);

        session()->flash('status', "{$product->name} has been restored as {$restored->label()}.");
    }

    public function render(): View
    {
        $status = ProductStatus::tryFrom($this->status);
        $search = trim($this->search);

        return view('livewire.admin.products.index', [
            'products' => Product::query()
                ->with(['vendor', 'category', 'media'])
                ->when($status !== null, fn ($query) => $query->where('status', $status->value))
                ->when($this->vendor !== '', fn ($query) => $query
                    ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery
                        ->where('public_id', $this->vendor)))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%');
                }))
                ->latest()
                ->paginate(15),
            'statuses' => ProductStatus::cases(),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'public_id', 'name']),
            'counts' => Product::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }

    private function findProduct(string $productPublicId): Product
    {
        return Product::query()
            ->with('vendor')
            ->where('public_id', $productPublicId)
            ->firstOrFail();
    }
}
