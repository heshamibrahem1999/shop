<?php

namespace App\Http\Resources\Api\V1;

use App\Application\Ordering\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in shopper's cart, built from CartService lines.
 */
class CartResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CartService $cart */
        $cart = $this->resource;
        $lines = $cart->lines();

        return [
            'items' => $lines->map(fn ($line): array => [
                'product' => new ProductResource($line->product),
                'variant' => $line->variant === null ? null : [
                    'id' => $line->variant->public_id,
                    'sku' => $line->variant->sku,
                    'label' => $line->variantLabel(),
                    'price_minor' => $line->unitPriceMinor(),
                    'stock_quantity' => $line->variant->stock_quantity,
                ],
                'quantity' => $line->quantity,
                'line_total_minor' => $line->lineTotalMinor(),
                'available' => $line->isAvailable(),
            ])->all(),
            'items_count' => (int) $lines->sum('quantity'),
            'totals_by_currency' => $cart->totalsByCurrency(),
        ];
    }
}
