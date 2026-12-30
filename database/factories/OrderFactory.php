<?php

namespace Database\Factories;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'user_id' => User::factory(),
            'vendor_id' => Vendor::factory(),
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => 'unpaid',
            'currency' => 'EGP',
            'subtotal_minor' => 10000,
            'shipping_minor' => 0,
            'total_minor' => 10000,
            'recipient_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'country_code' => 'EG',
            'state' => 'Alexandria',
            'city' => 'Alexandria',
            'postal_code' => '21500',
            'address_line_1' => fake()->streetAddress(),
        ];
    }
}
