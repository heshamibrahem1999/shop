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
use Illuminate\Routing\Controller;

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

        // Public sections are shared by every visitor, so they are
        // cached together; recently-viewed and recommendations stay
        // per-shopper and are never cached.
        $sections = $cache->remember('homepage.sections', 300, function () use ($visibleProducts): array {
            $flashDeals = $visibleProducts()
                ->withActiveFlashDeal()
                ->orderBy('deal_ends_at')
                ->limit(3)
                ->get();

            return [
                'categories' => Category::query()
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(),
                'flashDeals' => $flashDeals,
                'flashDealsEndAt' => $flashDeals->min('deal_ends_at'),
                'trendingProducts' => $visibleProducts()
                    ->orderByDesc('stock_quantity')
                    ->latest()
                    ->limit(4)
                    ->get(),
                'newArrivals' => $visibleProducts()
                    ->latest()
                    ->limit(4)
                    ->get(),
                'featuredProducts' => $visibleProducts()
                    ->latest()
                    ->limit(6)
                    ->get(),
                'vendors' => Vendor::query()
                    ->where('status', VendorStatus::Active->value)
                    ->withCount(['products' => fn (Builder $query) => $query->where('status', ProductStatus::Active->value)])
                    ->orderByDesc('products_count')
                    ->orderBy('name')
                    ->limit(4)
                    ->get(),
            ];
        });

        return view('storefront.home', [
            'seo' => SeoData::make(
                canonical: route('home'),
                jsonLd: [SeoData::organization()],
            ),
            'homepage' => $homepage,
            ...$sections,
            'recentlyViewedProducts' => $recentlyViewed->products(),
            'recommendedProducts' => $recommendations->forShopper(),
        ]);
    }
}
