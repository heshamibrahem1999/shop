<?php

namespace App\Domain\Reviews\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use App\Support\Models\HasPublicId;
use Database\Factories\ProductReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $rating
 * @property bool $is_hidden
 */
#[Fillable([
    'product_id',
    'user_id',
    'order_id',
    'rating',
    'title',
    'body',
    'is_hidden',
])]
class ProductReview extends Model
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): ProductReviewFactory
    {
        return ProductReviewFactory::new();
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Reviews shoppers may see: everything except rows an administrator
     * hid for abuse. Hidden reviews also stay out of rating averages.
     *
     * @param  Builder<ProductReview>  $query
     * @return Builder<ProductReview>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }
}
