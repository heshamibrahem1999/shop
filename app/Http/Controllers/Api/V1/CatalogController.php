<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\StoreResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->active()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function stores(): AnonymousResourceCollection
    {
        $stores = Vendor::query()
            ->where('status', VendorStatus::Active->value)
            ->withCount(['products' => fn (Builder $query) => $query
                ->where('status', ProductStatus::Active->value)])
            ->orderBy('name')
            ->paginate(20);

        return StoreResource::collection($stores);
    }

    public function store(string $store): StoreResource
    {
        $vendor = Vendor::query()
            ->where('status', VendorStatus::Active->value)
            ->withCount(['products' => fn (Builder $query) => $query
                ->where('status', ProductStatus::Active->value)])
            ->where(fn (Builder $query) => $query
                ->where('public_id', $store)
                ->orWhere('slug', $store))
            ->firstOrFail();

        return new StoreResource($vendor);
    }
}
