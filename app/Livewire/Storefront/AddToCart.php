<?php

namespace App\Livewire\Storefront;

use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Component;

final class AddToCart extends Component
{
    public Product $product;

    public int $quantity = 1;

    public bool $compact = false;

    public function mount(Product $product, bool $compact = false): void
    {
        $this->product = $product;
        $this->compact = $compact;
    }

    public function add(): ?RedirectResponse
    {
        app(CartService::class)->add($this->product, $this->quantity);

        session()->flash('status', __(':name added to your cart.', ['name' => $this->product->name]));

        return redirect()->route('cart.index');
    }

    public function render(): View
    {
        return view('livewire.storefront.add-to-cart');
    }
}
