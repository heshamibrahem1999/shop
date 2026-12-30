<?php

namespace App\Http\Controllers\Storefront;

use App\Application\Storefront\RecentlyViewedService;
use App\Application\Storefront\RecommendationService;
use App\Application\Storefront\StorefrontCache;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Support\Seo\SeoData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function __invoke(RecentlyViewedService $recentlyViewed, RecommendationService $recommendations, StorefrontCache $cache): View
    {
        $homepage = config('shop-homepage');

        $homepage['heroSlides'] = array_map(
            static fn (array $slide): array => [
                ...$slide,
                'image' => asset($slide['image']),
                'alt' => __($slide['alt']),
            ],
            $homepage['heroSlides'],
        );

        $visibleProducts = fn (): Builder => Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews');

        // Public sections are shared by every visitor, so which rows
        // they show is cached together; recently-viewed and
        // recommendations stay per-shopper and are never cached. Only
        // ids go into the cache — model objects do not survive
        // unserializing from the database/file cache stores — and the
        // rows are rehydrated below in their cached order.
        $sectionIds = $cache->remember('homepage.sections', 300, function () use ($visibleProducts): array {
            $flashDeals = $visibleProducts()
                ->withActiveFlashDeal()
                ->orderBy('deal_ends_at')
                ->limit(3)
                ->get();

            return [
                'category_ids' => Category::query()
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->pluck('id')
                    ->all(),
                'flash_deal_ids' => $flashDeals->pluck('id')->all(),
                'flash_deals_end_at' => $flashDeals->min('deal_ends_at')?->toIso8601String(),
                'trending_product_ids' => $visibleProducts()
                    ->orderByDesc('stock_quantity')
                    ->latest()
                    ->limit(4)
                    ->pluck('products.id')
                    ->all(),
                'new_arrival_ids' => $visibleProducts()
                    ->latest()
                    ->limit(4)
                    ->pluck('products.id')
                    ->all(),
                'featured_product_ids' => $visibleProducts()
                    ->latest()
                    ->limit(6)
                    ->pluck('products.id')
                    ->all(),
                'vendor_ids' => Vendor::query()
                    ->where('status', VendorStatus::Active->value)
                    ->withCount(['products' => fn (Builder $query) => $query->where('status', ProductStatus::Active->value)])
                    ->orderByDesc('products_count')
                    ->orderBy('name')
                    ->limit(4)
                    ->pluck('id')
                    ->all(),
            ];
        });

        $productsByIds = function (array $ids) use ($visibleProducts): EloquentCollection {
            if ($ids === []) {
                return new EloquentCollection;
            }

            $order = array_flip($ids);

            return $visibleProducts()
                ->whereIn('products.id', $ids)
                ->get()
                ->sortBy(fn (Product $product): int => $order[$product->getKey()])
                ->values();
        };

        $categoryOrder = array_flip($sectionIds['category_ids']);
        $categories = Category::query()
            ->whereIn('id', $sectionIds['category_ids'])
            ->get()
            ->sortBy(fn (Category $category): int => $categoryOrder[$category->getKey()])
            ->values();

        $vendorOrder = array_flip($sectionIds['vendor_ids']);
        $vendors = Vendor::query()
            ->whereIn('id', $sectionIds['vendor_ids'])
            ->withCount(['products' => fn (Builder $query) => $query->where('status', ProductStatus::Active->value)])
            ->get()
            ->sortBy(fn (Vendor $vendor): int => $vendorOrder[$vendor->getKey()])
            ->values();

        return view('storefront.home', [
            'seo' => SeoData::make(
                canonical: route('home'),
                jsonLd: [SeoData::organization()],
            ),
            'homepage' => $homepage,
            'categories' => $categories,
            'flashDeals' => $productsByIds($sectionIds['flash_deal_ids']),
            'flashDealsEndAt' => $sectionIds['flash_deals_end_at']
                ? Carbon::parse($sectionIds['flash_deals_end_at'])
                : null,
            'trendingProducts' => $productsByIds($sectionIds['trending_product_ids']),
            'newArrivals' => $productsByIds($sectionIds['new_arrival_ids']),
            'featuredProducts' => $productsByIds($sectionIds['featured_product_ids']),
            'vendors' => $vendors,
            'recentlyViewedProducts' => $recentlyViewed->products(),
            'recommendedProducts' => $recommendations->forShopper(),
        ]);
    }
}
