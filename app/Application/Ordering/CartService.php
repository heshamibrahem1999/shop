<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Ordering\Models\Cart;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Guests keep their cart in the session; signed-in users keep theirs in
 * the database so it follows them between devices. On sign-in the guest
 * cart is merged into the user's cart.
 *
 * A cart line is a product plus, for products with options, the chosen
 * variant. Each variant is its own line with its own price and stock.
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

    public function add(Product $product, int $quantity = 1, ?ProductVariant $variant = null): void
    {
        $this->assertPurchasable($product);
        $variant = $this->assertVariant($product, $variant);

        $quantity = max(1, $quantity);
        $current = $this->quantityOf($product, $variant);
        $desired = $current + $quantity;
        $stock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;

        if ($desired > $stock) {
            throw ValidationException::withMessages([
                'cart' => $stock > 0
                    ? "Only {$stock} of {$product->name} available; your cart already holds {$current}."
                    : "{$product->name} is out of stock.",
            ]);
        }

        $this->put($product, $variant, $desired);
    }

    public function updateQuantity(Product $product, int $quantity, ?ProductVariant $variant = null): void
    {
        if ($quantity < 1) {
            $this->remove($product, $variant);

            return;
        }

        $this->assertPurchasable($product);
        $variant = $this->assertVariant($product, $variant, allowInactive: true);
        $stock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;

        if ($quantity > $stock) {
            throw ValidationException::withMessages([
                'cart' => "Only {$stock} of {$product->name} available.",
            ]);
        }

        $this->put($product, $variant, $quantity);
    }

    public function remove(Product $product, ?ProductVariant $variant = null): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $cart = $this->cartFor($user);
            $cart->items()
                ->where('product_id', $product->getKey())
                ->where('product_variant_id', $variant?->getKey())
                ->delete();
            $cart->touch();

            return;
        }

        $items = $this->guestItems();
        unset($items[$this->guestKey($product->getKey(), $variant?->getKey())]);
        session()->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $cart = $this->cartFor($user);
            $cart->items()->delete();
            $cart->touch();
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * Move whatever a guest collected into their account cart after
     * signing in. Quantities are capped at current stock; products
     * and variants that are no longer purchasable are dropped.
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
            ->whereIn('id', collect(array_keys($guestItems))->map(
                fn (string $key): int => (int) explode(':', $key)[0],
            )->unique())
            ->get()
            ->keyBy('id');
        $variants = ProductVariant::query()
            ->where('is_active', true)
            ->whereIn('id', collect(array_keys($guestItems))->map(
                fn (string $key): int => (int) (explode(':', $key)[1] ?? 0),
            )->filter()->unique())
            ->get()
            ->keyBy('id');

        foreach ($guestItems as $key => $quantity) {
            [$productId, $variantId] = array_pad(explode(':', $key), 2, '0');
            $product = $products->get((int) $productId);

            if ($product === null) {
                continue;
            }

            $variant = (int) $variantId > 0 ? $variants->get((int) $variantId) : null;

            if ((int) $variantId > 0 && ($variant === null || $variant->product_id !== $product->getKey())) {
                continue;
            }

            if ($variant === null && $product->hasVariants()) {
                continue;
            }

            $stock = $variant !== null ? $variant->stock_quantity : $product->stock_quantity;
            $existing = (int) $cart->items()
                ->where('product_id', $product->getKey())
                ->where('product_variant_id', $variant?->getKey())
                ->value('quantity');

            $merged = min($existing + (int) $quantity, $stock);

            if ($merged < 1) {
                continue;
            }

            $cart->items()->updateOrCreate(
                [
                    'product_id' => $product->getKey(),
                    'product_variant_id' => $variant?->getKey(),
                ],
                ['quantity' => $merged],
            );
        }

        $cart->touch();
        session()->forget(self::SESSION_KEY);
    }

    public function cartFor(User $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
    }

    /**
     * Products with active variants can only be bought as a chosen
     * variant; a variant must belong to the product.
     */
    private function assertVariant(Product $product, ?ProductVariant $variant, bool $allowInactive = false): ?ProductVariant
    {
        if ($variant !== null) {
            $fresh = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->where('product_id', $product->getKey())
                ->first();

            if ($fresh === null || (! $allowInactive && ! $fresh->is_active)) {
                throw ValidationException::withMessages([
                    'cart' => __('That option is no longer available for :name.', ['name' => $product->name]),
                ]);
            }

            return $fresh;
        }

        if ($product->hasVariants()) {
            throw ValidationException::withMessages([
                'cart' => __('Choose the options for :name first.', ['name' => $product->name]),
            ]);
        }

        return null;
    }

    private function quantityOf(Product $product, ?ProductVariant $variant): int
    {
        $user = Auth::user();

        if ($user instanceof User) {
            return (int) $this->cartFor($user)->items()
                ->where('product_id', $product->getKey())
                ->where('product_variant_id', $variant?->getKey())
                ->value('quantity');
        }

        return (int) ($this->guestItems()[$this->guestKey($product->getKey(), $variant?->getKey())] ?? 0);
    }

    private function put(Product $product, ?ProductVariant $variant, int $quantity): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $cart = $this->cartFor($user);
            $cart->items()->updateOrCreate(
                [
                    'product_id' => $product->getKey(),
                    'product_variant_id' => $variant?->getKey(),
                ],
                ['quantity' => $quantity],
            );
            // Keep the cart timestamp honest for abandoned-cart
            // reminders: item changes count as activity.
            $cart->touch();

            return;
        }

        $items = $this->guestItems();
        $items[$this->guestKey($product->getKey(), $variant?->getKey())] = $quantity;
        session()->put(self::SESSION_KEY, $items);
    }

    /**
     * @return Collection<int, CartLine>
     */
    private function userLines(User $user): Collection
    {
        return $this->cartFor($user)->items()
            ->with(['product.vendor', 'product.category', 'product.media', 'variant.optionValues.group', 'variant.product'])
            ->orderBy('id')
            ->get()
            ->filter(fn ($item): bool => $item->product !== null)
            ->map(function ($item): CartLine {
                $variant = $item->variant;

                if ($variant !== null) {
                    $variant->setRelation('product', $item->product);
                }

                return new CartLine($item->product, (int) $item->quantity, $variant);
            })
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
            ->whereIn('id', collect(array_keys($items))->map(
                fn (string $key): int => (int) explode(':', $key)[0],
            )->unique())
            ->get()
            ->keyBy('id');
        $variants = ProductVariant::query()
            ->with('optionValues.group')
            ->whereIn('id', collect(array_keys($items))->map(
                fn (string $key): int => (int) (explode(':', $key)[1] ?? 0),
            )->filter()->unique())
            ->get()
            ->keyBy('id');

        return collect($items)
            ->map(function (int $quantity, string $key) use ($products, $variants): ?CartLine {
                [$productId, $variantId] = array_pad(explode(':', $key), 2, '0');
                $product = $products->get((int) $productId);

                if ($product === null) {
                    return null;
                }

                $variant = (int) $variantId > 0 ? $variants->get((int) $variantId) : null;

                if ((int) $variantId > 0 && ($variant === null || $variant->product_id !== $product->getKey())) {
                    return null;
                }

                if ($variant !== null) {
                    $variant->setRelation('product', $product);
                }

                return new CartLine($product, $quantity, $variant);
            })
            ->filter()
            ->values();
    }

    private function guestKey(int $productId, ?int $variantId): string
    {
        return $productId.':'.($variantId ?? 0);
    }

    /**
     * Session cart as "productId:variantId" => quantity. Plain
     * product ids from before variants existed still read fine.
     *
     * @return array<string, int>
     */
    private function guestItems(): array
    {
        $items = session()->get(self::SESSION_KEY, []);

        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $key => $quantity) {
            if (! is_numeric($quantity) || (int) $quantity < 1) {
                continue;
            }

            $parts = explode(':', (string) $key);

            if (! is_numeric($parts[0])) {
                continue;
            }

            $variantId = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : 0;
            $normalized[$this->guestKey((int) $parts[0], $variantId)] = (int) $quantity;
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
