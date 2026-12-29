<?php

namespace Database\Factories;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::headline(fake()->unique()->words(3, true));

        return [
            'public_id' => (string) Str::ulid(),
            'vendor_id' => Vendor::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 999999),
            'description' => fake()->sentence(),
            'sku' => 'SKU-'.fake()->unique()->numberBetween(10000, 999999),
            'price_minor' => fake()->numberBetween(500, 50000),
            'compare_at_price_minor' => null,
            'currency' => 'EGP',
            'stock_quantity' => fake()->numberBetween(0, 100),
            'status' => ProductStatus::Active,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Draft,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProductStatus::Archived,
        ]);
    }

    public function discounted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'compare_at_price_minor' => (int) round($attributes['price_minor'] * 1.5),
        ]);
    }
}
