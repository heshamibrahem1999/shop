<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categorySlug = (string) $request->query('category', '');
        $dealsOnly = $request->boolean('deals');
        $vendorSlug = (string) $request->query('vendor', '');

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%'))
            ->when($categorySlug !== '', fn ($query) => $query
                ->whereHas('category', fn ($categoryQuery) => $categoryQuery
                    ->where('slug', $categorySlug)))
            ->when($vendorSlug !== '', fn ($query) => $query
                ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery
                    ->where('slug', $vendorSlug)))
            ->when($dealsOnly, fn ($query) => $query->where(function ($inner): void {
                $inner->where(function ($compareAt): void {
                    $compareAt->whereNotNull('compare_at_price_minor')
                        ->whereColumn('compare_at_price_minor', '>', 'price_minor');
                })->orWhere(function ($flash): void {
                    $flash->whereNotNull('deal_price_minor')
                        ->where('deal_starts_at', '<=', now())
                        ->where('deal_ends_at', '>', now())
                        ->whereColumn('deal_price_minor', '<', 'price_minor');
                });
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('storefront.products.index', [
            'products' => $products,
            'categories' => Category::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'search' => $search,
            'categorySlug' => $categorySlug,
            'dealsOnly' => $dealsOnly,
        ]);
    }

    public function show(string $vendorSlug, string $productSlug): View
    {
        $product = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->where('slug', $productSlug)
            ->whereHas('vendor', fn ($query) => $query->where('slug', $vendorSlug))
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->latest()
            ->limit(4)
            ->get();

        return view('storefront.products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
