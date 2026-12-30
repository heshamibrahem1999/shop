<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in the stock ledger. Rows are written when stock moves
 * (order, cancellation, return or a manual adjustment) and are never
 * edited afterwards.
 */
#[Fillable([
    'vendor_id',
    'product_id',
    'product_variant_id',
    'user_id',
    'order_id',
    'type',
    'quantity_delta',
    'stock_after',
    'reason',
])]
class InventoryMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_delta' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
