<?php

namespace App\Livewire\Storefront;

use App\Application\Catalog\ProductVariantService;
use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Component;

final class AddToCart extends Component
{
    public Product $product;

    public int $quantity = 1;

    public bool $compact = false;

    /** @var array<int, int> option group id => chosen value id */
    public array $selectedOptions = [];

    public function mount(Product $product, bool $compact = false): void
    {
        $this->product = $product;
        $this->compact = $compact;

        if (! $compact && $product->hasVariants()) {
            // Start on the first in-stock variant so price and stock
            // are meaningful before the shopper touches anything.
            $variant = app(ProductVariantService::class)->activeVariants($product)
                ->first(fn (ProductVariant $candidate): bool => $candidate->stock_quantity > 0)
                ?? app(ProductVariantService::class)->activeVariants($product)->first();

            if ($variant !== null) {
                foreach ($variant->optionValues as $value) {
                    $this->selectedOptions[$value->product_option_group_id] = $value->getKey();
                }
            }
        }
    }

    public function selectedVariant(): ?ProductVariant
    {
        if (! $this->product->hasVariants()) {
            return null;
        }

        return app(ProductVariantService::class)->resolve($this->product, $this->selectedOptions);
    }

    public function add(): ?RedirectResponse
    {
        app(CartService::class)->add($this->product, $this->quantity, $this->selectedVariant());

        session()->flash('status', __(':name added to your cart.', ['name' => $this->product->name]));

        return redirect()->route('cart.index');
    }

    public function render(): View
    {
        $variant = $this->compact ? null : $this->selectedVariant();

        return view('livewire.storefront.add-to-cart', [
            'optionGroups' => $this->compact
                ? collect()
                : $this->product->optionGroups()->with('values')->get()
                    ->filter(fn ($group): bool => $group->values->isNotEmpty()),
            'selectedVariant' => $variant,
            'hasVariants' => $this->product->hasVariants(),
        ]);
    }
}
