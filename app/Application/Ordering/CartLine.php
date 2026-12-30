<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;

/**
 * One product in a cart, whether the cart lives in the session (guest)
 * or in the database (signed-in user).
 */
final readonly class CartLine
{
    public function __construct(
        public Product $product,
        public int $quantity,
    ) {}

    public function lineTotalMinor(): int
    {
        return $this->product->effectivePriceMinor() * $this->quantity;
    }

    public function lineTotal(): Money
    {
        return $this->product->effectivePrice()->multipliedBy($this->quantity);
    }

    public function formattedLineTotal(): string
    {
        return MoneyFormatter::format($this->lineTotal());
    }

    public function isAvailable(): bool
    {
        return $this->product->status === ProductStatus::Active
            && $this->product->vendor?->status === VendorStatus::Active
            && (bool) $this->product->category?->is_active;
    }

    public function exceedsStock(): bool
    {
        return $this->quantity > $this->product->stock_quantity;
    }
}
