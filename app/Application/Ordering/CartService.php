<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Models\Cart;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Guests keep their cart in the session; signed-in users keep theirs in
 * the database so it follows them between devices. On sign-in the guest
 * cart is merged into the user's cart.
 */
final class CartService
{
    private const SESSION_KEY = 'cart.items';

    /**
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        $user = Auth::user();

        if ($user instanceof User) {
            return $this->userLines($user);
        }

        return $this->guestLines();
    }

    public function count(): int
    {
        return (int) $this->lines()->sum('quantity');
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    /**
     * Totals grouped by currency, in minor units. A cart may hold
     * products from stores that price in different currencies.
     *
     * @return array<string, int>
     */
    public function totalsByCurrency(): array
    {
        $totals = [];

        foreach ($this->lines() as $line) {
            $currency = $line->product->currency;
            $totals[$currency] = ($totals[$currency] ?? 0) + $line->lineTotalMinor();
        }

        ksort($totals);

        return $totals;
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $this->assertPurchasable($product);

        $quantity = max(1, $quantity);
        $current = $this->quantityOf($product);
        $desired = $current + $quantity;

        if ($desired > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'cart' => $product->stock_quantity > 0
                    ? "Only {$product->stock_quantity} of {$product->name} available; your cart already holds {$current}."
                    : "{$product->name} is out of stock.",
            ]);
        }

        $this->put($product, $desired);
    }

    public function updateQuantity(Product $product, int $quantity): void
    {
        if ($quantity < 1) {
            $this->remove($product);

            return;
        }

        $this->assertPurchasable($product);

        if ($quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'cart' => "Only {$product->stock_quantity} of {$product->name} available.",
            ]);
        }

        $this->put($product, $quantity);
    }

    public function remove(Product $product): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->cartFor($user)->items()
                ->where('product_id', $product->getKey())
                ->delete();

            return;
        }

        $items = $this->guestItems();
        unset($items[$product->getKey()]);
        session()->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->cartFor($user)->items()->delete();
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * Move whatever a guest collected into their account cart after
     * signing in. Quantities are capped at current stock; products that
     * are no longer purchasable are dropped.
     */
    public function mergeGuestCartInto(User $user): void
    {
        $guestItems = $this->guestItems();

        if ($guestItems === []) {
            return;
        }

        $cart = $this->cartFor($user);
        $products = Product::query()
            ->publiclyVisible()
            ->whereIn('id', array_keys($guestItems))
            ->get()
            ->keyBy('id');

        foreach ($guestItems as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $existing = (int) $cart->items()
                ->where('product_id', $product->getKey())
                ->value('quantity');

            $merged = min($existing + (int) $quantity, $product->stock_quantity);

            if ($merged < 1) {
                continue;
            }

            $cart->items()->updateOrCreate(
                ['product_id' => $product->getKey()],
                ['quantity' => $merged],
            );
        }

        session()->forget(self::SESSION_KEY);
    }

    public function cartFor(User $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
    }

    private function quantityOf(Product $product): int
    {
        $user = Auth::user();

        if ($user instanceof User) {
            return (int) $this->cartFor($user)->items()
                ->where('product_id', $product->getKey())
                ->value('quantity');
        }

        return (int) ($this->guestItems()[$product->getKey()] ?? 0);
    }

    private function put(Product $product, int $quantity): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->cartFor($user)->items()->updateOrCreate(
                ['product_id' => $product->getKey()],
                ['quantity' => $quantity],
            );

            return;
        }

        $items = $this->guestItems();
        $items[$product->getKey()] = $quantity;
        session()->put(self::SESSION_KEY, $items);
    }

    /**
     * @return Collection<int, CartLine>
     */
    private function userLines(User $user): Collection
    {
        return $this->cartFor($user)->items()
            ->with(['product.vendor', 'product.category', 'product.media'])
            ->orderBy('id')
            ->get()
            ->filter(fn ($item): bool => $item->product !== null)
            ->map(fn ($item): CartLine => new CartLine($item->product, (int) $item->quantity))
            ->values();
    }

    /**
     * @return Collection<int, CartLine>
     */
    private function guestLines(): Collection
    {
        $items = $this->guestItems();

        if ($items === []) {
            return collect();
        }

        $products = Product::query()
            ->with(['vendor', 'category', 'media'])
            ->whereIn('id', array_keys($items))
            ->get()
            ->keyBy('id');

        return collect($items)
            ->map(function (int $quantity, int|string $productId) use ($products): ?CartLine {
                $product = $products->get((int) $productId);

                return $product === null ? null : new CartLine($product, $quantity);
            })
            ->filter()
            ->values();
    }

    /**
     * @return array<int, int>
     */
    private function guestItems(): array
    {
        $items = session()->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $productId => $quantity) {
            if (is_numeric($productId) && is_numeric($quantity) && (int) $quantity > 0) {
                $normalized[(int) $productId] = (int) $quantity;
            }
        }

        return $normalized;
    }

    private function assertPurchasable(Product $product): void
    {
        $purchasable = Product::query()
            ->publiclyVisible()
            ->whereKey($product->getKey())
            ->exists();

        if (! $purchasable) {
            throw ValidationException::withMessages([
                'cart' => "{$product->name} is not available for purchase.",
            ]);
        }
    }
}
