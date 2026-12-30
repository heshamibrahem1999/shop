<?php

namespace App\Domain\Catalog\Models;

use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'product_id',
    'sku',
    'price_minor',
    'price_delta_minor',
    'stock_quantity',
    'image_path',
    'is_active',
    'option_signature',
])]
class ProductVariant extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'price_delta_minor' => 'integer',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsToMany<ProductOptionValue, $this> */
    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductOptionValue::class,
            'product_variant_values',
            'product_variant_id',
            'product_option_value_id',
        )->withTimestamps();
    }

    /**
     * Regular price before any flash deal: the variant's own price
     * when one is set, otherwise the product price plus its delta.
     */
    public function regularPriceMinor(): int
    {
        if ($this->price_minor !== null) {
            return (int) $this->price_minor;
        }

        return max(0, $this->product->price_minor + (int) $this->price_delta_minor);
    }

    /**
     * Price shoppers pay now. A running flash deal takes the same
     * amount off the variant price as it takes off the product price,
     * so delta-priced variants land on deal price plus delta.
     */
    public function effectivePriceMinor(): int
    {
        $regular = $this->regularPriceMinor();

        if (! $this->product->isFlashDealActive()) {
            return $regular;
        }

        $dealSaving = $this->product->price_minor - (int) $this->product->deal_price_minor;

        return max(0, $regular - $dealSaving);
    }

    public function effectivePrice(): Money
    {
        return Money::ofMinor($this->effectivePriceMinor(), $this->product->currency);
    }

    public function formattedEffectivePrice(): string
    {
        return MoneyFormatter::format($this->effectivePrice());
    }

    public function isInStock(): bool
    {
        return $this->is_active && $this->stock_quantity > 0;
    }

    /**
     * Human label such as "Size: Large · Color: Red", in the order
     * the store arranged its option groups.
     */
    public function label(): string
    {
        $values = $this->relationLoaded('optionValues')
            ? $this->optionValues
            : $this->optionValues()->with('group')->get();

        return $values
            ->sortBy(fn (ProductOptionValue $value): array => [
                $value->group !== null ? $value->group->sort_order : 0,
                $value->group?->getKey() ?? 0,
            ])
            ->map(fn (ProductOptionValue $value): string => ($value->group !== null ? $value->group->name : '').': '.$value->value)
            ->implode(' · ');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path === null
            ? null
            : Storage::disk('public')->url($this->image_path);
    }
}
