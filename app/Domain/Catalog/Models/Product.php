<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Storefront\Models\ProductQuestion;
use App\Domain\Storefront\Models\WishlistItem;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
 * @property int|null $deal_price_minor
 * @property Carbon|null $deal_starts_at
 * @property Carbon|null $deal_ends_at
 * @property string $currency
 * @property int $stock_quantity
 * @property ProductStatus $status
 * @property Vendor $vendor
 * @property Category $category
 * @property Carbon|null $deal_starts_at
 * @property Carbon|null $deal_ends_at
 * @property ProductStatus $status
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
    'deal_price_minor',
    'deal_starts_at',
    'deal_ends_at',
    'currency',
    'stock_quantity',
    'low_stock_threshold',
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
            'deal_price_minor' => 'integer',
            'deal_starts_at' => 'datetime',
            'deal_ends_at' => 'datetime',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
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

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function visibleReviews(): HasMany
    {
        return $this->reviews()->visible();
    }

    /** @return HasMany<ProductQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }

    /** @return HasMany<WishlistItem, $this> */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /** @return HasMany<ProductOptionGroup, $this> */
    public function optionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    /**
     * True when shoppers must pick options (size, color, ...) before
     * buying: at least one active variant exists.
     */
    public function hasVariants(): bool
    {
        if ($this->relationLoaded('activeVariants')) {
            return $this->activeVariants->isNotEmpty();
        }

        if ($this->relationLoaded('variants')) {
            return $this->variants->contains(fn (ProductVariant $variant): bool => $variant->is_active);
        }

        return $this->activeVariants()->exists();
    }

    /**
     * Average of visible ratings, or null when nobody has reviewed yet.
     * Uses the withAvg aggregate when the listing query loaded it.
     */
    public function averageRating(): ?float
    {
        $average = $this->getAttribute('visible_reviews_avg_rating');

        if ($average !== null) {
            return round((float) $average, 1);
        }

        if ($this->getAttribute('visible_reviews_count') !== null
            && (int) $this->getAttribute('visible_reviews_count') === 0) {
            return null;
        }

        $average = $this->visibleReviews()->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function reviewsCount(): int
    {
        $count = $this->getAttribute('visible_reviews_count');

        return $count !== null ? (int) $count : $this->visibleReviews()->count();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->sharpen(10);

        $this->addMediaConversion('card')
            ->width(600)
            ->height(600)
            ->sharpen(10);

        $this->addMediaConversion('large')
            ->width(1200)
            ->height(1200)
            ->sharpen(10);
    }

    /**
     * Products that may be shown in the public storefront: published by an
     * active vendor in an active category. A store on vacation is paused,
     * so its products are hidden everywhere this scope is used — listing,
     * search, cart and checkout included — until it reopens.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ProductStatus::Active->value)
            ->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                ->where('status', VendorStatus::Active->value)
                ->where(fn (Builder $vacationQuery) => $vacationQuery
                    ->where('vacation_mode', false)
                    ->orWhere(fn (Builder $returnQuery) => $returnQuery
                        ->whereNotNull('vacation_until')
                        ->where('vacation_until', '<', today()->toDateString()))))
            ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                ->where('is_active', true));
    }

    /**
     * Products whose flash deal window covers the current moment.
     * Expiry is a time comparison, so no scheduled job is needed for
     * prices to revert.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeWithActiveFlashDeal(Builder $query): Builder
    {
        return $query
            ->whereNotNull('deal_price_minor')
            ->whereNotNull('deal_starts_at')
            ->whereNotNull('deal_ends_at')
            ->where('deal_starts_at', '<=', now())
            ->where('deal_ends_at', '>', now())
            ->whereColumn('deal_price_minor', '<', 'price_minor');
    }

    public function isFlashDealActive(): bool
    {
        return $this->deal_price_minor !== null
            && $this->deal_price_minor < $this->price_minor
            && $this->deal_starts_at !== null
            && $this->deal_ends_at !== null
            && $this->deal_starts_at->lte(now())
            && $this->deal_ends_at->gt(now());
    }

    /**
     * The price shoppers actually pay right now: the flash deal price
     * while its window is open, otherwise the regular price.
     */
    public function effectivePriceMinor(): int
    {
        return $this->isFlashDealActive() ? (int) $this->deal_price_minor : $this->price_minor;
    }

    public function effectivePrice(): Money
    {
        return Money::ofMinor($this->effectivePriceMinor(), $this->currency);
    }

    public function formattedEffectivePrice(): string
    {
        return $this->formatMoney($this->effectivePrice());
    }

    /**
     * The crossed-out "was" price: the regular price during a flash
     * deal, otherwise the compare-at price when one is set.
     */
    public function formattedWasPrice(): ?string
    {
        if ($this->isFlashDealActive()) {
            $was = max($this->price_minor, (int) $this->compare_at_price_minor);

            return $this->formatMoney(Money::ofMinor($was, $this->currency));
        }

        return $this->formattedCompareAtPrice();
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
        $was = $this->isFlashDealActive()
            ? max($this->price_minor, (int) $this->compare_at_price_minor)
            : $this->compare_at_price_minor;
        $now = $this->effectivePriceMinor();

        if ($was === null || $was <= $now) {
            return null;
        }

        return (int) round((1 - $now / $was) * 100);
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    /**
     * Stock level at or below which the store team is alerted: the
     * product's own threshold, else the store default, else 5.
     */
    public function effectiveLowStockThreshold(): int
    {
        return $this->low_stock_threshold
            ?? $this->vendor->low_stock_threshold
            ?? 5;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->effectiveLowStockThreshold();
    }

    public function imageUrl(?string $conversion = null): ?string
    {
        $media = $this->getFirstMedia('images');

        if ($media === null) {
            return null;
        }

        if ($conversion !== null && $media->hasGeneratedConversion($conversion)) {
            return $media->getUrl($conversion);
        }

        return $media->getUrl() ?: null;
    }

    /**
     * Responsive srcset for the product image from the generated
     * conversions, falling back to the original when conversions have
     * not been generated yet (queued conversions, seeded media).
     */
    public function imageSrcset(): ?string
    {
        $media = $this->getFirstMedia('images');

        if ($media === null) {
            return null;
        }

        $candidates = [];

        foreach (['thumb' => 300, 'card' => 600, 'large' => 1200] as $conversion => $width) {
            if ($media->hasGeneratedConversion($conversion)) {
                $candidates[] = $media->getUrl($conversion).' '.$width.'w';
            }
        }

        return $candidates === [] ? null : implode(', ', $candidates);
    }

    private function formatMoney(Money $money): string
    {
        return MoneyFormatter::format($money);
    }
}
