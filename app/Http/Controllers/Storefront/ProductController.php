<?php

namespace App\Http\Controllers\Storefront;

use App\Application\Storefront\RecentlyViewedService;
use App\Application\Storefront\RecommendationService;
use App\Domain\Analytics\Models\SearchLog;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Support\Seo\SeoData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * The price shoppers actually pay, as a SQL expression: the flash
     * deal price while its window is open, otherwise the regular price.
     * Plain CASE works the same on SQLite and MySQL.
     */
    private const EFFECTIVE_PRICE_SQL = '(case when deal_price_minor is not null '
        .'and deal_starts_at is not null and deal_ends_at is not null '
        .'and deal_starts_at <= ? and deal_ends_at > ? '
        .'and deal_price_minor < price_minor then deal_price_minor else price_minor end)';

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categorySlug = (string) $request->query('category', '');
        $vendorSlug = (string) $request->query('vendor', '');
        $dealsOnly = $request->boolean('deals') || $request->boolean('on_sale');
        $inStockOnly = $request->boolean('in_stock');
        $minPrice = $this->priceToMinor($request->query('min_price'));
        $maxPrice = $this->priceToMinor($request->query('max_price'));
        $minRating = $this->minRating($request->query('min_rating'));
        $sort = (string) $request->query('sort', 'newest');

        if (! in_array($sort, ['newest', 'price_asc', 'price_desc', 'rating', 'name'], true)) {
            $sort = 'newest';
        }

        $now = now()->toDateTimeString();

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search): void {
                $inner->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                        ->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                        ->where('name', 'like', '%'.$search.'%'));
            }))
            ->when($categorySlug !== '', fn (Builder $query) => $query
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('slug', $categorySlug)))
            ->when($vendorSlug !== '', fn (Builder $query) => $query
                ->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                    ->where('slug', $vendorSlug)))
            ->when($dealsOnly, fn (Builder $query) => $query->where($this->onSaleScope()))
            ->when($inStockOnly, fn (Builder $query) => $query->where('stock_quantity', '>', 0))
            ->when($minPrice !== null, fn (Builder $query) => $query
                ->whereRaw(self::EFFECTIVE_PRICE_SQL.' >= ?', [$now, $now, $minPrice]))
            ->when($maxPrice !== null, fn (Builder $query) => $query
                ->whereRaw(self::EFFECTIVE_PRICE_SQL.' <= ?', [$now, $now, $maxPrice]))
            ->when($minRating !== null, fn (Builder $query) => $query
                ->whereIn('id', DB::table('product_reviews')
                    ->select('product_id')
                    ->where('is_hidden', false)
                    ->groupBy('product_id')
                    ->havingRaw('avg(rating) >= cast(? as decimal(4,2))', [$minRating])))
            ->tap(function (Builder $query) use ($sort, $now): void {
                match ($sort) {
                    'price_asc' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL.' asc', [$now, $now])->latest(),
                    'price_desc' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL.' desc', [$now, $now])->latest(),
                    'rating' => $query->orderByDesc('visible_reviews_avg_rating')
                        ->orderByDesc('visible_reviews_count')
                        ->latest(),
                    'name' => $query->orderBy('name'),
                    default => $query->latest(),
                };
            })
            ->paginate(12)
            ->withQueryString();

        if ($search !== '') {
            SearchLog::query()->create([
                'term' => mb_strtolower($search),
                'results_count' => $products->total(),
                'user_id' => $request->user()?->getKey(),
            ]);
        }

        return view('storefront.products.index', [
            'seo' => SeoData::make(
                title: __('Products — Shop'),
                description: __('Products from local stores, with cash on delivery.'),
                canonical: route('products.index'),
                jsonLd: [SeoData::breadcrumbs([
                    ['name' => __('Home'), 'url' => route('home')],
                    ['name' => __('Products'), 'url' => route('products.index')],
                ])],
            ),
            'products' => $products,
            'categories' => Category::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'vendors' => Vendor::query()
                ->where('status', VendorStatus::Active->value)
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'search' => $search,
            'categorySlug' => $categorySlug,
            'vendorSlug' => $vendorSlug,
            'dealsOnly' => $dealsOnly,
            'inStockOnly' => $inStockOnly,
            'minPrice' => $request->query('min_price', ''),
            'maxPrice' => $request->query('max_price', ''),
            'minRating' => $request->query('min_rating', ''),
            'sort' => $sort,
        ]);
    }

    /**
     * Instant search suggestions for the header search box: matching
     * products, categories and stores as JSON.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        if (mb_strlen($search) < 2) {
            return response()->json(['products' => [], 'categories' => [], 'vendors' => []]);
        }

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'media'])
            ->where('name', 'like', '%'.$search.'%')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'vendor' => $product->vendor->name,
                'price' => $product->formattedEffectivePrice(),
                'image' => $product->imageUrl(),
                'url' => route('products.show', [
                    'vendorSlug' => $product->vendor->slug,
                    'productSlug' => $product->slug,
                ]),
            ]);

        $categories = Category::query()
            ->active()
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (Category $category): array => [
                'name' => $category->name,
                'url' => route('products.index', ['category' => $category->slug]),
            ]);

        $vendors = Vendor::query()
            ->where('status', VendorStatus::Active->value)
            ->where('name', 'like', '%'.$search.'%')
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (Vendor $vendor): array => [
                'name' => $vendor->name,
                'url' => route('store.show', ['slug' => $vendor->slug]),
            ]);

        return response()->json([
            'products' => $products,
            'categories' => $categories,
            'vendors' => $vendors,
        ]);
    }

    public function show(
        string $vendorSlug,
        string $productSlug,
        RecentlyViewedService $recentlyViewed,
        RecommendationService $recommendations,
    ): View {
        $product = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->where('slug', $productSlug)
            ->whereHas('vendor', fn (Builder $query) => $query->where('slug', $vendorSlug))
            ->firstOrFail();

        $recentlyViewedProducts = $recentlyViewed->products([$product->getKey()]);
        $recentlyViewed->record($product);

        return view('storefront.products.show', [
            'seo' => SeoData::make(
                title: __(':name — Shop', ['name' => $product->name]),
                description: $product->description ?: __('Shop at :name — products, reviews and cash on delivery.', ['name' => $product->vendor->name]),
                canonical: route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]),
                image: $product->imageUrl('large'),
                type: 'product',
                jsonLd: [
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'Product',
                        'name' => $product->name,
                        'description' => $product->description,
                        'sku' => $product->sku,
                        'image' => $product->imageUrl('large'),
                        'category' => $product->category->name,
                        'brand' => ['@type' => 'Brand', 'name' => $product->vendor->name],
                        'offers' => [
                            '@type' => 'Offer',
                            'url' => route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug]),
                            'priceCurrency' => $product->currency,
                            'price' => number_format($product->effectivePriceMinor() / 100, 2, '.', ''),
                            'availability' => $product->isInStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        ],
                        ...($product->reviewsCount() > 0 ? ['aggregateRating' => [
                            '@type' => 'AggregateRating',
                            'ratingValue' => $product->averageRating(),
                            'reviewCount' => $product->reviewsCount(),
                        ]] : []),
                    ],
                    SeoData::breadcrumbs([
                        ['name' => __('Home'), 'url' => route('home')],
                        ['name' => __('Products'), 'url' => route('products.index')],
                        ['name' => $product->category->name, 'url' => route('products.index', ['category' => $product->category->slug])],
                        ['name' => $product->name, 'url' => route('products.show', ['vendorSlug' => $product->vendor->slug, 'productSlug' => $product->slug])],
                    ]),
                ],
            ),
            'product' => $product,
            'relatedProducts' => $recommendations->forProduct($product),
            'recentlyViewedProducts' => $recentlyViewedProducts,
        ]);
    }

    private function onSaleScope(): \Closure
    {
        return function (Builder $query): void {
            $query->where(function (Builder $compareAt): void {
                $compareAt->whereNotNull('compare_at_price_minor')
                    ->whereColumn('compare_at_price_minor', '>', 'price_minor');
            })->orWhere(function (Builder $flash): void {
                $flash->whereNotNull('deal_price_minor')
                    ->where('deal_starts_at', '<=', now())
                    ->where('deal_ends_at', '>', now())
                    ->whereColumn('deal_price_minor', '<', 'price_minor');
            });
        };
    }

    private function priceToMinor(mixed $value): ?int
    {
        if (! is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return (int) round((float) $value * 100);
    }

    private function minRating(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $rating = (float) $value;

        return $rating > 0 && $rating <= 5 ? $rating : null;
    }
}
