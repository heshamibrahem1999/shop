<?php

namespace App\Livewire\Storefront;

use App\Application\Storefront\CompareService;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class CompareToggle extends Component
{
    public Product $product;

    public bool $compact = false;

    public bool $inCompare = false;

    public function mount(Product $product, bool $compact = false): void
    {
        $this->product = $product;
        $this->compact = $compact;
        $this->inCompare = app(CompareService::class)->has($product);
    }

    public function toggle(): void
    {
        $compare = app(CompareService::class);

        if (! $this->inCompare && $compare->isFull()) {
            $this->addError('compare', 'You can compare up to '.CompareService::MAX_PRODUCTS.' products. Remove one first.');

            return;
        }

        $this->resetValidation('compare');
        $this->inCompare = $compare->toggle($this->product);

        session()->flash('status', $this->inCompare
            ? "{$this->product->name} added to compare ({$compare->count()} of ".CompareService::MAX_PRODUCTS.').'
            : "{$this->product->name} removed from compare.");
    }

    public function render(): View
    {
        return view('livewire.storefront.compare-toggle');
    }
}
