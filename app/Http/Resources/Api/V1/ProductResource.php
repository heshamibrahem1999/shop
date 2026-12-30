<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'sku' => $this->sku,
            'price_minor' => $this->effectivePriceMinor(),
            'regular_price_minor' => $this->price_minor,
            'compare_at_price_minor' => $this->compare_at_price_minor,
            'currency' => $this->currency,
            'formatted_price' => $this->formattedEffectivePrice(),
            'discount_percentage' => $this->discountPercentage(),
            'flash_deal' => $this->isFlashDealActive() ? [
                'ends_at' => $this->deal_ends_at?->toIso8601String(),
            ] : null,
            'stock_quantity' => $this->stock_quantity,
            'in_stock' => $this->isInStock(),
            'rating' => $this->averageRating(),
            'reviews_count' => $this->reviewsCount(),
            'image_url' => $this->imageUrl('card'),
            'image_srcset' => $this->imageSrcset(),
            'url' => route('products.show', [
                'vendorSlug' => $this->vendor->slug,
                'productSlug' => $this->slug,
            ]),
            'store' => new StoreResource($this->whenLoaded('vendor')),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
