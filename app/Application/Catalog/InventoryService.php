<?php

namespace App\Application\Catalog;

use App\Domain\Catalog\Models\InventoryMovement;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every stock movement goes through here so the ledger in
 * inventory_movements always matches what happened to stock:
 * orders take units out, cancellations and received returns put
 * them back, and staff adjustments carry a reason.
 *
 * Products with variants keep their stock on the variants; the
 * product row mirrors the variant total so listings, low-stock
 * alerts and reports keep working unchanged.
 */
final class InventoryService
{
    public function record(
        Product $product,
        ?ProductVariant $variant,
        string $type,
        int $quantityDelta,
        int $stockAfter,
        ?User $actor = null,
        ?Order $order = null,
        ?string $reason = null,
    ): InventoryMovement {
        return InventoryMovement::query()->create([
            'vendor_id' => $product->vendor_id,
            'product_id' => $product->getKey(),
            'product_variant_id' => $variant?->getKey(),
            'user_id' => $actor?->getKey(),
            'order_id' => $order?->getKey(),
            'type' => $type,
            'quantity_delta' => $quantityDelta,
            'stock_after' => $stockAfter,
            'reason' => $reason,
        ]);
    }

    /**
     * Put units back (cancellation or received return) and record it.
     */
    public function restock(
        Product $product,
        ?ProductVariant $variant,
        int $quantity,
        string $type,
        ?Order $order = null,
        ?User $actor = null,
    ): void {
        if ($variant !== null) {
            ProductVariant::query()
                ->whereKey($variant->getKey())
                ->increment('stock_quantity', $quantity);

            $stockAfter = (int) ProductVariant::query()
                ->whereKey($variant->getKey())
                ->value('stock_quantity');

            $this->syncProductStock($product);
        } else {
            Product::query()
                ->whereKey($product->getKey())
                ->increment('stock_quantity', $quantity);

            $stockAfter = (int) Product::query()
                ->whereKey($product->getKey())
                ->value('stock_quantity');
        }

        $this->record($product, $variant, $type, $quantity, $stockAfter, $actor, $order);
    }

    /**
     * Staff adjustment by a signed amount with a required reason.
     * Stock can never be adjusted below zero.
     */
    public function adjust(
        Product $product,
        ?ProductVariant $variant,
        int $quantityDelta,
        string $reason,
        User $actor,
    ): InventoryMovement {
        if ($quantityDelta === 0) {
            throw ValidationException::withMessages([
                'adjustment' => __('Enter how many units to add or remove.'),
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => __('Give a reason for the stock adjustment.'),
            ]);
        }

        return DB::transaction(function () use ($product, $variant, $quantityDelta, $reason, $actor): InventoryMovement {
            if ($variant !== null) {
                $locked = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());
                $stockAfter = $locked->stock_quantity + $quantityDelta;

                if ($stockAfter < 0) {
                    throw ValidationException::withMessages([
                        'adjustment' => __('Stock cannot go below zero; only :count available.', ['count' => $locked->stock_quantity]),
                    ]);
                }

                $locked->forceFill(['stock_quantity' => $stockAfter])->save();
                $this->syncProductStock($product);
            } else {
                $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());
                $stockAfter = $locked->stock_quantity + $quantityDelta;

                if ($stockAfter < 0) {
                    throw ValidationException::withMessages([
                        'adjustment' => __('Stock cannot go below zero; only :count available.', ['count' => $locked->stock_quantity]),
                    ]);
                }

                $locked->forceFill(['stock_quantity' => $stockAfter])->save();
            }

            return $this->record(
                $product,
                $variant,
                'manual',
                $quantityDelta,
                $stockAfter,
                $actor,
                null,
                trim($reason),
            );
        });
    }

    /**
     * Mirror the variant total onto the product row. A no-op for
     * products without variants.
     */
    public function syncProductStock(Product $product): void
    {
        $variants = $product->variants();

        if (! $variants->exists()) {
            return;
        }

        Product::query()
            ->whereKey($product->getKey())
            ->update(['stock_quantity' => (int) $variants->sum('stock_quantity')]);
    }
}
