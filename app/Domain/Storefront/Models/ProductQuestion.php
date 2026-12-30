<?php

namespace App\Domain\Storefront\Models;

use App\Domain\Catalog\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $answered_at
 */
#[Fillable([
    'product_id',
    'user_id',
    'question',
    'answer',
    'answered_by_user_id',
    'answered_at',
    'is_hidden',
])]
class ProductQuestion extends Model
{
    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by_user_id');
    }

    /**
     * @param  Builder<ProductQuestion>  $query
     * @return Builder<ProductQuestion>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }
}
