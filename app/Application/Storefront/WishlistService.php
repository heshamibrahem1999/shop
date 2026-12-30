<?php

namespace App\Application\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Domain\Storefront\Models\WishlistItem;
use App\Models\User;
use Illuminate\Support\Collection;

final class WishlistService
{
    /**
     * Toggle a product in the user's saved items.
     *
     * @return bool true when the product is now saved
     */
    public function toggle(User $user, Product $product): bool
    {
        $existing = WishlistItem::query()
            ->where('user_id', $user->getKey())
            ->where('product_id', $product->getKey())
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        WishlistItem::query()->create([
            'user_id' => $user->getKey(),
            'product_id' => $product->getKey(),
            // Remember the price so a later drop can be alerted.
            'price_at_add_minor' => $product->effectivePriceMinor(),
        ]);

        return true;
    }

    public function has(User $user, Product $product): bool
    {
        return WishlistItem::query()
            ->where('user_id', $user->getKey())
            ->where('product_id', $product->getKey())
            ->exists();
    }

    /**
     * Saved products that are still on sale, newest first.
     *
     * @return Collection<int, Product>
     */
    public function products(User $user): Collection
    {
        return Product::query()
            ->publiclyVisible()
            ->with(['vendor', 'category', 'media'])
            ->withAvg('visibleReviews', 'rating')
            ->withCount('visibleReviews')
            ->whereHas('wishlistItems', fn ($query) => $query
                ->where('user_id', $user->getKey()))
            ->orderByDesc(
                WishlistItem::query()
                    ->select('created_at')
                    ->whereColumn('wishlist_items.product_id', 'products.id')
                    ->where('wishlist_items.user_id', $user->getKey())
                    ->limit(1),
            )
            ->get();
    }

    public function count(User $user): int
    {
        return WishlistItem::query()->where('user_id', $user->getKey())->count();
    }
}
