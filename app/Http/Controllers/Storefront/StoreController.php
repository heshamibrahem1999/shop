<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Support\Seo\SeoData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StoreController extends Controller
{
    /**
     * Public storefront for one store: banner, rating summary, the
     * product grid and what buyers said in reviews.
     */
    public function show(Request $request, string $slug): View
    {
        $vendor = Vendor::query()
            ->where('slug', $slug)
            ->where('status', VendorStatus::Active->value)
            ->withCount(['products' => fn (Builder $query) => $query
                ->where('status', ProductStatus::Active->value)])
            ->firstOrFail();

        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->where('vendor_id', $vendor->getKey())
            ->when($search !== '', fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $visibleReviews = ProductReview::query()
            ->visible()
            ->whereHas('product', fn (Builder $query) => $query
                ->where('vendor_id', $vendor->getKey()));

        $ratingCount = (clone $visibleReviews)->count();
        $ratingAverage = $ratingCount > 0
            ? round((float) (clone $visibleReviews)->avg('rating'), 1)
            : null;

        $ratingDistribution = (clone $visibleReviews)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $recentReviews = (clone $visibleReviews)
            ->with(['product', 'user'])
            ->latest()
            ->limit(5)
            ->get();

        return view('storefront.store.show', [
            'seo' => SeoData::make(
                title: __(':name — Shop', ['name' => $vendor->name]),
                description: __('Shop at :name — products, reviews and cash on delivery.', ['name' => $vendor->name]),
                canonical: route('store.show', ['slug' => $vendor->slug]),
                jsonLd: [
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'Store',
                        'name' => $vendor->name,
                        'url' => route('store.show', ['slug' => $vendor->slug]),
                        ...($ratingCount > 0 ? ['aggregateRating' => [
                            '@type' => 'AggregateRating',
                            'ratingValue' => $ratingAverage,
                            'reviewCount' => $ratingCount,
                        ]] : []),
                    ],
                    SeoData::breadcrumbs([
                        ['name' => __('Home'), 'url' => route('home')],
                        ['name' => $vendor->name, 'url' => route('store.show', ['slug' => $vendor->slug])],
                    ]),
                ],
            ),
            'vendor' => $vendor,
            'products' => $products,
            'search' => $search,
            'ratingAverage' => $ratingAverage,
            'ratingCount' => $ratingCount,
            'ratingDistribution' => $ratingDistribution,
            'recentReviews' => $recentReviews,
        ]);
    }
}
