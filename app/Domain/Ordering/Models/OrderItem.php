<?php

namespace App\Domain\Ordering\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'product_id',
    'product_variant_id',
    'product_name',
    'product_sku',
    'variant_label',
    'unit_price_minor',
    'quantity',
    'line_total_minor',
])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'unit_price_minor' => 'integer',
            'quantity' => 'integer',
            'line_total_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unitPrice(): Money
    {
        return Money::ofMinor($this->unit_price_minor, $this->order->currency);
    }

    public function lineTotal(): Money
    {
        return Money::ofMinor($this->line_total_minor, $this->order->currency);
    }

    public function formattedUnitPrice(): string
    {
        return MoneyFormatter::format($this->unitPrice());
    }

    public function formattedLineTotal(): string
    {
        return MoneyFormatter::format($this->lineTotal());
    }
}
