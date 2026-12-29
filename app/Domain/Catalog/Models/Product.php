<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Support\Models\HasPublicId;
use Brick\Money\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $public_id
 * @property int $vendor_id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $sku
 * @property int $price_minor
 * @property int|null $compare_at_price_minor
 * @property string $currency
 * @property int $stock_quantity
 * @property ProductStatus $status
 * @property Vendor $vendor
 * @property Category $category
 */
#[Fillable([
    'vendor_id',
    'category_id',
    'name',
    'slug',
    'description',
    'sku',
    'price_minor',
    'compare_at_price_minor',
    'currency',
    'stock_quantity',
    'status',
])]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasPublicId, InteractsWithMedia;

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'compare_at_price_minor' => 'integer',
            'stock_quantity' => 'integer',
            'status' => ProductStatus::class,
        ];
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->width(600);
    }

    /**
     * Products that may be shown in the public storefront: published by an
     * active vendor in an active category.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ProductStatus::Active->value)
            ->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                ->where('status', VendorStatus::Active->value))
            ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                ->where('is_active', true));
    }

    public function price(): Money
    {
        return Money::ofMinor($this->price_minor, $this->currency);
    }

    public function compareAtPrice(): ?Money
    {
        return $this->compare_at_price_minor === null
            ? null
            : Money::ofMinor($this->compare_at_price_minor, $this->currency);
    }

    public function formattedPrice(): string
    {
        return $this->formatMoney($this->price());
    }

    public function formattedCompareAtPrice(): ?string
    {
        $compareAt = $this->compareAtPrice();

        return $compareAt === null ? null : $this->formatMoney($compareAt);
    }

    public function discountPercentage(): ?int
    {
        if ($this->compare_at_price_minor === null || $this->compare_at_price_minor <= $this->price_minor) {
            return null;
        }

        return (int) round((1 - $this->price_minor / $this->compare_at_price_minor) * 100);
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    public function imageUrl(): ?string
    {
        $media = $this->getFirstMedia('images');

        return $media?->getUrl() ?: null;
    }

    private function formatMoney(Money $money): string
    {
        $symbol = match ($money->getCurrency()->getCurrencyCode()) {
            'USD' => '$',
            'EGP' => 'EGP ',
            default => $money->getCurrency()->getCurrencyCode().' ',
        };

        $amount = $money->getAmount()->toFloat();

        return $symbol.number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    }
}
