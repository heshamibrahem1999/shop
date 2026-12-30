<?php

namespace App\Livewire\Storefront;

use App\Application\Ordering\CartLine;
use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Your cart')]
final class CartPage extends Component
{
    public function increment(int $productId, int $variantId = 0): void
    {
        $cart = app(CartService::class);
        $line = $this->findLine($productId, $variantId);

        if ($line !== null) {
            $cart->updateQuantity($line->product, $line->quantity + 1, $line->variant);
        }
    }

    public function decrement(int $productId, int $variantId = 0): void
    {
        $cart = app(CartService::class);
        $line = $this->findLine($productId, $variantId);

        if ($line !== null) {
            $cart->updateQuantity($line->product, $line->quantity - 1, $line->variant);
        }
    }

    public function setQuantity(int $productId, int $quantity, int $variantId = 0): void
    {
        $line = $this->findLine($productId, $variantId);
        $product = $line !== null ? $line->product : Product::query()->find($productId);

        if ($product !== null) {
            app(CartService::class)->updateQuantity($product, $quantity, $line?->variant);
        }
    }

    public function remove(int $productId, int $variantId = 0): void
    {
        $line = $this->findLine($productId, $variantId);
        $product = $line !== null ? $line->product : Product::query()->find($productId);

        if ($product !== null) {
            app(CartService::class)->remove($product, $line?->variant);
        }
    }

    private function findLine(int $productId, int $variantId): ?CartLine
    {
        return app(CartService::class)->lines()->first(
            fn ($line): bool => $line->product->getKey() === $productId
                && ($line->variant?->getKey() ?? 0) === $variantId,
        );
    }

    public function render(): View
    {
        $cart = app(CartService::class);

        return view('livewire.storefront.cart-page', [
            'lines' => $cart->lines(),
            'totalsByCurrency' => $cart->totalsByCurrency(),
        ]);
    }
}
