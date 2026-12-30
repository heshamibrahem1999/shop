<?php

namespace App\Livewire\Storefront;

use App\Application\Storefront\CompareService;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Compare products')]
final class ComparePage extends Component
{
    public function remove(int $productId): void
    {
        $product = Product::query()->find($productId);

        if ($product !== null) {
            app(CompareService::class)->remove($product);
        }
    }

    public function clear(): void
    {
        app(CompareService::class)->clear();
    }

    public function render(): View
    {
        return view('livewire.storefront.compare-page', [
            'products' => app(CompareService::class)->products(),
            'maxProducts' => CompareService::MAX_PRODUCTS,
        ]);
    }
}
