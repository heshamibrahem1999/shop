<?php

namespace App\Application\Storefront;

use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Collection;

/**
 * The compare tray lives in the session so guests can use it too.
 * It holds at most four products.
 */
final class CompareService
{
    public const MAX_PRODUCTS = 4;

    private const SESSION_KEY = 'compare.product_ids';

    /**
     * @return array<int, int>
     */
    public function ids(): array
    {
        $ids = session()->get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));
    }

    public function has(Product $product): bool
    {
        return in_array($product->getKey(), $this->ids(), true);
    }

    /**
     * @return bool true when the product is now in the tray
     */
    public function toggle(Product $product): bool
    {
        $ids = $this->ids();

        if (in_array($product->getKey(), $ids, true)) {
            session()->put(self::SESSION_KEY, array_values(array_diff($ids, [$product->getKey()])));

            return false;
        }

        if (count($ids) >= self::MAX_PRODUCTS) {
            return false;
        }

        $ids[] = $product->getKey();
        session()->put(self::SESSION_KEY, $ids);

        return true;
    }

    public function isFull(): bool
    {
        return count($this->ids()) >= self::MAX_PRODUCTS;
    }

    public function remove(Product $product): void
    {
        session()->put(self::SESSION_KEY, array_values(array_diff($this->ids(), [$product->getKey()])));
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /**
     * Products in the tray, in the order they were added. Products that
     * left the storefront drop out of the list.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $ids = $this->ids();

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id): ?Product => $products->get($id))
            ->filter()
            ->values();
    }
}
