<?php

namespace App\Application\Storefront;

use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Collection;

/**
 * Recently viewed products are kept in the session, most recent first,
 * so the list works for guests and signed-in shoppers alike.
 */
final class RecentlyViewedService
{
    public const MAX_PRODUCTS = 12;

    private const SESSION_KEY = 'recently_viewed.product_ids';

    public function record(Product $product): void
    {
        $ids = array_values(array_diff($this->ids(), [$product->getKey()]));
        array_unshift($ids, $product->getKey());

        session()->put(self::SESSION_KEY, array_slice($ids, 0, self::MAX_PRODUCTS));
    }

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

    /**
     * @param  array<int, int>  $excludeIds
     * @return Collection<int, Product>
     */
    public function products(array $excludeIds = [], int $limit = 4): Collection
    {
        $ids = array_values(array_diff($this->ids(), $excludeIds));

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
            ->take($limit)
            ->values();
    }
}
