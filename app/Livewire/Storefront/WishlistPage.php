<?php

namespace App\Livewire\Storefront;

use App\Application\Ordering\CartService;
use App\Application\Storefront\WishlistService;
use App\Domain\Catalog\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Saved items')]
final class WishlistPage extends Component
{
    public function remove(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);
        app(WishlistService::class)->toggle($this->user(), $product);

        session()->flash('status', "{$product->name} removed from your wishlist.");
    }

    public function moveToCart(int $productId): void
    {
        $product = Product::query()->findOrFail($productId);

        app(CartService::class)->add($product, 1);

        session()->flash('status', "{$product->name} added to your cart.");
    }

    public function render(): View
    {
        return view('livewire.storefront.wishlist-page', [
            'products' => app(WishlistService::class)->products($this->user()),
        ]);
    }

    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
