<?php

namespace App\Application\Storefront;

use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Lightweight recommendations from the shopper's own browsing: products
 * from the same categories and stores as the ones they viewed, leaving
 * out anything already viewed or sitting in the cart.
 */
final class RecommendationService
{
    public function __construct(
        private readonly RecentlyViewedService $recentlyViewed,
        private readonly CartService $cart,
    ) {}

    /**
     * Suggestions for a product page: same category or same store.
     *
     * @return Collection<int, Product>
     */
    public function forProduct(Product $product, int $limit = 4): Collection
    {
        $excludeIds = $this->excludedIds([$product->getKey()]);

        return $this->baseQuery()
            ->where(function ($query) use ($product): void {
                $query->where('category_id', $product->category_id)
                    ->orWhere('vendor_id', $product->vendor_id);
            })
            ->whereNotIn('id', $excludeIds)
            ->orderByDesc('visible_reviews_avg_rating')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Suggestions for the homepage and account pages, based on the
     * categories and stores behind the recently viewed list. Empty when
     * the shopper has not viewed anything yet.
     *
     * @return Collection<int, Product>
     */
    public function forShopper(int $limit = 4): Collection
    {
        $viewedIds = $this->recentlyViewed->ids();

        if ($viewedIds === []) {
            return collect();
        }

        $viewed = Product::query()
            ->whereIn('id', $viewedIds)
            ->get(['id', 'category_id', 'vendor_id']);

        if ($viewed->isEmpty()) {
            return collect();
        }

        return $this->baseQuery()
            ->where(function ($query) use ($viewed): void {
                $query->whereIn('category_id', $viewed->pluck('category_id')->unique())
                    ->orWhereIn('vendor_id', $viewed->pluck('vendor_id')->unique());
            })
            ->whereNotIn('id', $this->excludedIds())
            ->orderByDesc('visible_reviews_avg_rating')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<int, int>  $extraIds
     * @return array<int, int>
     */
    private function excludedIds(array $extraIds = []): array
    {
        $cartIds = $this->cart->lines()
            ->map(fn ($line): int => $line->product->getKey())
            ->all();

        return array_values(array_unique([
            ...$extraIds,
            ...$this->recentlyViewed->ids(),
            ...$cartIds,
        ]));
    }

    /** @return Builder<Product> */
    private function baseQuery(): Builder
    {
        return Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews');
    }
}
