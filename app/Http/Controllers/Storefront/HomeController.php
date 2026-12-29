<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Controller;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $homepage = config('shop-homepage');

        $homepage['heroSlides'] = array_map(
            static fn (array $slide): array => [
                ...$slide,
                'image' => asset($slide['image']),
            ],
            $homepage['heroSlides'],
        );

        $visibleProducts = fn (): Builder => Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media']);

        return view('storefront.home', [
            'homepage' => $homepage,
            'categories' => Category::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'flashDeals' => $visibleProducts()
                ->whereNotNull('compare_at_price_minor')
                ->whereColumn('compare_at_price_minor', '>', 'price_minor')
                ->orderByRaw('(compare_at_price_minor - price_minor) * 1.0 / compare_at_price_minor DESC')
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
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
        ]);
    }
}
