<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProductResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Public catalog listing with the same filters as the storefront:
     * q, category (slug), store (slug), deals, in_stock, min/max price
     * (minor units), min_rating and sort.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'store' => ['nullable', 'string', 'max:100'],
            'deals' => ['nullable', 'boolean'],
            'in_stock' => ['nullable', 'boolean'],
            'min_price_minor' => ['nullable', 'integer', 'min:0'],
            'max_price_minor' => ['nullable', 'integer', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,rating,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $products = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->when(! empty($validated['q']), fn (Builder $query) => $query->where(function (Builder $inner) use ($validated): void {
                $term = '%'.$validated['q'].'%';
                $inner->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('sku', 'like', $term);
            }))
            ->when(! empty($validated['category']), fn (Builder $query) => $query
                ->whereHas('category', fn (Builder $category) => $category->where('slug', $validated['category'])))
            ->when(! empty($validated['store']), fn (Builder $query) => $query
                ->whereHas('vendor', fn (Builder $vendor) => $vendor->where('slug', $validated['store'])))
            ->when($request->boolean('deals'), fn (Builder $query) => $query->withActiveFlashDeal())
            ->when($request->boolean('in_stock'), fn (Builder $query) => $query->where('stock_quantity', '>', 0))
            ->when(isset($validated['min_price_minor']), fn (Builder $query) => $query
                ->where('price_minor', '>=', $validated['min_price_minor']))
            ->when(isset($validated['max_price_minor']), fn (Builder $query) => $query
                ->where('price_minor', '<=', $validated['max_price_minor']))
            ->tap(function (Builder $query) use ($validated): void {
                match ($validated['sort'] ?? 'newest') {
                    'price_asc' => $query->orderBy('price_minor')->latest(),
                    'price_desc' => $query->orderByDesc('price_minor')->latest(),
                    'rating' => $query->orderByDesc('visible_reviews_avg_rating')->latest(),
                    'name' => $query->orderBy('name'),
                    default => $query->latest(),
                };
            })
            ->paginate($validated['per_page'] ?? 12)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(string $product): ProductResource
    {
        $model = Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media', 'optionGroups.values', 'activeVariants.optionValues.group', 'activeVariants.product'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->where(fn (Builder $query) => $query
                ->where('public_id', $product)
                ->orWhere('slug', $product))
            ->firstOrFail();

        return new ProductResource($model);
    }
}
