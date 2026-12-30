<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Ordering\CartService;
use App\Domain\Catalog\Models\Product;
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
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $this->cart->add($this->findProduct($validated['product_id']), $validated['quantity'] ?? 1);

        return new CartResource($this->cart);
    }

    public function update(Request $request, string $product): CartResource
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $this->cart->updateQuantity($this->findProduct($product), $validated['quantity']);

        return new CartResource($this->cart);
    }

    public function destroy(string $product): CartResource
    {
        $this->cart->remove($this->findProduct($product));

        return new CartResource($this->cart);
    }

    private function findProduct(string $id): Product
    {
        return Product::query()
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('slug', $id))
            ->firstOrFail();
    }
}
