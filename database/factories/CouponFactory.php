<?php

namespace Database\Factories;

use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'code' => 'SAVE'.fake()->unique()->numberBetween(1000, 999999),
            'type' => CouponType::Percent,
            'percent_off' => 10,
            'amount_minor' => null,
            'currency' => 'EGP',
            'min_subtotal_minor' => null,
            'max_uses' => null,
            'per_user_limit' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }

    public function fixed(int $amountMinor = 5000): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CouponType::Fixed,
            'percent_off' => null,
            'amount_minor' => $amountMinor,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
