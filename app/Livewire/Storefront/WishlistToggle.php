<?php

namespace App\Livewire\Storefront;

use App\Application\Storefront\WishlistService;
use App\Domain\Catalog\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

final class WishlistToggle extends Component
{
    public Product $product;

    public bool $compact = false;

    public bool $saved = false;

    public function mount(Product $product, bool $compact = false): void
    {
        $this->product = $product;
        $this->compact = $compact;

        $user = Auth::user();
        $this->saved = $user instanceof User
            && app(WishlistService::class)->has($user, $product);
    }

    public function toggle(): ?RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            session()->flash('status', __('Sign in to save items for later.'));

            return redirect()->route('login');
        }

        $this->saved = app(WishlistService::class)->toggle($user, $this->product);

        session()->flash('status', $this->saved
            ? "{$this->product->name} saved to your wishlist."
            : "{$this->product->name} removed from your wishlist.");

        return null;
    }

    public function render(): View
    {
        return view('livewire.storefront.wishlist-toggle');
    }
}
