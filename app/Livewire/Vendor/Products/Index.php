<?php

namespace App\Livewire\Vendor\Products;

use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Products')]
final class Index extends Component
{
    use WithPagination;

    public Vendor $vendor;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('viewAny', [Product::class, $vendor]);

        $this->vendor = $vendor;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $productId): void
    {
        $product = $this->vendor->products()->findOrFail($productId);

        Gate::authorize('delete', $product);

        $product->delete();

        session()->flash('status', __('Product deleted.'));
    }

    public function render(): View
    {
        Gate::authorize('viewAny', [Product::class, $this->vendor]);

        $products = $this->vendor->products()
            ->with(['category', 'media'])
            ->when($this->search !== '', fn ($query) => $query
                ->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->status !== '', fn ($query) => $query
                ->where('status', $this->status))
            ->latest()
            ->paginate(12);

        return view('livewire.vendor.products.index', [
            'products' => $products,
        ]);
    }
}
