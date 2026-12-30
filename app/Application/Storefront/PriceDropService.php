<?php

namespace App\Application\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Domain\Storefront\Models\WishlistItem;
use App\Notifications\PriceDropNotification;

/**
 * Watches saved items for price drops. Each wishlist row remembers
 * the effective price when it was saved (or last alerted); when the
 * product's effective price falls below that, the owner is told
 * once and the remembered price moves down, so the next alert
 * needs a further drop.
 */
final class PriceDropService
{
    public function checkProduct(Product $product): void
    {
        $currentMinor = $product->effectivePriceMinor();

        WishlistItem::query()
            ->where('product_id', $product->getKey())
            ->with('user')
            ->chunkById(100, function ($items) use ($product, $currentMinor): void {
                foreach ($items as $item) {
                    if ($item->price_at_add_minor === null) {
                        $item->forceFill(['price_at_add_minor' => $currentMinor])->saveQuietly();

                        continue;
                    }

                    if ($currentMinor < $item->price_at_add_minor) {
                        $oldMinor = (int) $item->price_at_add_minor;
                        $item->forceFill(['price_at_add_minor' => $currentMinor])->saveQuietly();
                        $product->loadMissing('vendor');
                        $item->user?->notify(
                            PriceDropNotification::forProduct($product, $oldMinor),
                        );
                    }
                }
            });
    }
}
