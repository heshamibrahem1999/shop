<?php

namespace App\Application\Ordering;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;

/**
 * One product (in one chosen variant, when the product has options)
 * in a cart, whether the cart lives in the session (guest) or in
 * the database (signed-in user).
 */
final readonly class CartLine
{
    public function __construct(
        public Product $product,
        public int $quantity,
        public ?ProductVariant $variant = null,
    ) {}

    /**
     * Stable identity of the line within a cart.
     */
    public function key(): string
    {
        return $this->product->getKey().':'.($this->variant?->getKey() ?? 0);
    }

    public function unitPriceMinor(): int
    {
        return $this->variant?->effectivePriceMinor() ?? $this->product->effectivePriceMinor();
    }

    public function unitPrice(): Money
    {
        return Money::ofMinor($this->unitPriceMinor(), $this->product->currency);
    }

    public function formattedUnitPrice(): string
    {
        return MoneyFormatter::format($this->unitPrice());
    }

    public function variantLabel(): ?string
    {
        return $this->variant?->label();
    }

    public function stockQuantity(): int
    {
        return $this->variant !== null ? $this->variant->stock_quantity : $this->product->stock_quantity;
    }

    public function lineTotalMinor(): int
    {
        return $this->unitPriceMinor() * $this->quantity;
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice()->multipliedBy($this->quantity);
    }

    public function formattedLineTotal(): string
    {
        return MoneyFormatter::format($this->lineTotal());
    }

    public function isAvailable(): bool
    {
        return $this->product->status === ProductStatus::Active
            && $this->product->vendor->status === VendorStatus::Active
            && (bool) $this->product->category->is_active
            && ($this->variant === null || $this->variant->is_active);
    }

    public function exceedsStock(): bool
    {
        return $this->quantity > $this->stockQuantity();
    }
}
