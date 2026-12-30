<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Storefront\WishlistService;
use App\Domain\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlist) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $products = $request->user()->wishlistItems()
            ->with(['product.vendor', 'product.category', 'product.media'])
            ->latest()
            ->get()
            ->map(fn ($item) => $item->product)
            ->filter()
            ->values();

        return ProductResource::collection($products);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(['product_id' => ['required', 'string']]);
        $product = $this->findProduct($validated['product_id']);

        if (! $this->wishlist->has($request->user(), $product)) {
            $this->wishlist->toggle($request->user(), $product);
        }

        return response()->json(['saved' => true, 'product_id' => $product->public_id], 201);
    }

    public function destroy(Request $request, string $product): JsonResponse
    {
        $model = $this->findProduct($product);

        if ($this->wishlist->has($request->user(), $model)) {
            $this->wishlist->toggle($request->user(), $model);
        }

        return response()->json(['saved' => false, 'product_id' => $model->public_id]);
    }

    private function findProduct(string $id): Product
    {
        return Product::query()
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('slug', $id))
            ->firstOrFail();
    }
}
