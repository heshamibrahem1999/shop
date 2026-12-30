<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CartResource;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): CartResource
    {
        return new CartResource($this->cart);
    }

    public function store(Request $request): CartResource
    {
        $validated = $request->validate([
            'product_id' => ['required', 'string'],
            'variant_id' => ['nullable', 'string'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $product = $this->findProduct($validated['product_id']);
        $this->cart->add(
            $product,
            $validated['quantity'] ?? 1,
            $this->findVariant($product, $validated['variant_id'] ?? null),
        );

        return new CartResource($this->cart);
    }

    public function update(Request $request, string $product): CartResource
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
            'variant_id' => ['nullable', 'string'],
        ]);

        $model = $this->findProduct($product);
        $this->cart->updateQuantity(
            $model,
            $validated['quantity'],
            $this->findVariant($model, $validated['variant_id'] ?? null),
        );

        return new CartResource($this->cart);
    }

    public function destroy(Request $request, string $product): CartResource
    {
        $model = $this->findProduct($product);
        $this->cart->remove(
            $model,
            $this->findVariant($model, $request->query('variant_id')),
        );

        return new CartResource($this->cart);
    }

    private function findVariant(Product $product, ?string $id): ?ProductVariant
    {
        if ($id === null || $id === '') {
            return null;
        }

        return $product->variants()
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('id', $id))
            ->firstOrFail();
    }

    private function findProduct(string $id): Product
    {
        return Product::query()
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('slug', $id))
            ->firstOrFail();
    }
}
