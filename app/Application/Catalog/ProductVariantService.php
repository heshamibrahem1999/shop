<?php

namespace App\Application\Catalog;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Option groups, values and the variant rows built from them.
 * Generating combinations is additive: existing variants keep
 * their SKU, price and stock, and combinations that no longer
 * match the options are left for the store to deactivate.
 */
final class ProductVariantService
{
    private const MAX_VARIANTS = 200;

    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * Create a variant row for every combination of option values
     * that does not have one yet. Returns how many were created.
     */
    public function generateCombinations(Product $product): int
    {
        $groups = $product->optionGroups()->with('values')->get()
            ->filter(fn ($group): bool => $group->values->isNotEmpty())
            ->values();

        if ($groups->isEmpty()) {
            throw ValidationException::withMessages([
                'options' => __('Add at least one option with values first.'),
            ]);
        }

        $combinations = [[]];

        foreach ($groups as $group) {
            $next = [];

            foreach ($combinations as $combination) {
                foreach ($group->values as $value) {
                    $next[] = [...$combination, $value->getKey()];
                }
            }

            $combinations = $next;

            if (count($combinations) > self::MAX_VARIANTS) {
                throw ValidationException::withMessages([
                    'options' => __('That would create more than :count variants. Remove some option values first.', ['count' => self::MAX_VARIANTS]),
                ]);
            }
        }

        return DB::transaction(function () use ($product, $combinations): int {
            $created = 0;

            foreach ($combinations as $valueIds) {
                $signature = $this->signature($valueIds);

                $variant = ProductVariant::query()->firstOrCreate(
                    [
                        'product_id' => $product->getKey(),
                        'option_signature' => $signature,
                    ],
                    ['stock_quantity' => 0, 'is_active' => true],
                );

                if ($variant->wasRecentlyCreated) {
                    $variant->optionValues()->sync($valueIds);
                    $created++;
                }
            }

            $this->inventory->syncProductStock($product);

            return $created;
        });
    }

    /**
     * The active variant matching one chosen value per option group,
     * or null when the selection is incomplete or not sold.
     *
     * @param  array<int, int>  $valueIdsByGroup  group id => value id
     */
    public function resolve(Product $product, array $valueIdsByGroup): ?ProductVariant
    {
        $groups = $product->optionGroups()->with('values')->get()
            ->filter(fn ($group): bool => $group->values->isNotEmpty());

        if ($groups->isEmpty()) {
            return null;
        }

        $valueIds = [];

        foreach ($groups as $group) {
            $valueId = (int) ($valueIdsByGroup[$group->getKey()] ?? 0);

            if (! $group->values->contains('id', $valueId)) {
                return null;
            }

            $valueIds[] = $valueId;
        }

        return $product->variants()
            ->where('is_active', true)
            ->where('option_signature', $this->signature($valueIds))
            ->with('optionValues.group')
            ->first();
    }

    /**
     * @param  array<int, int>  $valueIds
     */
    public function signature(array $valueIds): string
    {
        $ids = array_map('intval', $valueIds);
        sort($ids);

        return implode('-', $ids);
    }

    /**
     * Active variants with their option values, for the product page
     * and the API.
     *
     * @return Collection<int, ProductVariant>
     */
    public function activeVariants(Product $product): Collection
    {
        return $product->variants()
            ->where('is_active', true)
            ->with('optionValues.group')
            ->orderBy('id')
            ->get();
    }
}
