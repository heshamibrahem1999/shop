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
            'has_variants' => $this->hasVariants(),
            'option_groups' => $this->whenLoaded('optionGroups', fn () => $this->optionGroups->map(fn ($group): array => [
                'id' => $group->getKey(),
                'name' => $group->name,
                'values' => $group->values->map(fn ($value): array => [
                    'id' => $value->getKey(),
                    'value' => $value->value,
                ])->all(),
            ])->all()),
            'variants' => $this->whenLoaded('activeVariants', fn () => $this->activeVariants->map(fn ($variant): array => [
                'id' => $variant->public_id,
                'sku' => $variant->sku,
                'label' => $variant->label(),
                'price_minor' => $variant->effectivePriceMinor(),
                'regular_price_minor' => $variant->regularPriceMinor(),
                'price_delta_minor' => (int) $variant->price_delta_minor,
                'stock_quantity' => $variant->stock_quantity,
                'in_stock' => $variant->stock_quantity > 0,
                'image_url' => $variant->imageUrl(),
                'option_value_ids' => $variant->optionValues->pluck('id')->all(),
            ])->all()),
            'store' => new StoreResource($this->whenLoaded('vendor')),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
