<?php

namespace Database\Factories;

use App\Domain\Sellers\Models\Vendor;
use App\Domain\Shipping\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    protected $model = ShippingZone::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'vendor_id' => Vendor::factory(),
            'name' => 'Standard delivery',
            'state' => null,
            'city' => null,
            'currency' => 'EGP',
            'fee_minor' => 5000,
            'free_over_minor' => null,
            'is_active' => true,
        ];
    }
}
