<?php

namespace Database\Factories;

use App\Domain\Identity\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    protected $model = Address::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'user_id' => User::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'country_code' => 'EG',
            'state' => 'Alexandria',
            'city' => 'Alexandria',
            'postal_code' => '21500',
            'address_line_1' => fake()->streetAddress(),
            'address_line_2' => null,
            'is_default_shipping' => true,
            'is_default_billing' => true,
        ];
    }
}
