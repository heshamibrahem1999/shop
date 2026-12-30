<?php

namespace Tests\Feature\Ordering;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_sees_tracking_timeline_with_current_step(): void
    {
        $buyer = User::factory()->buyer()->create();
        $order = Order::factory()->create([
            'user_id' => $buyer->getKey(),
            'status' => OrderStatus::Shipped,
            'confirmed_at' => now()->subDay(),
            'shipped_at' => now()->subHours(3),
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.show', ['order' => $order->public_id]))
            ->assertOk()
            ->assertSee('Track your order')
            ->assertSee('Order placed')
            ->assertSee('Confirmed by the store')
            ->assertSee('On its way')
            ->assertSee('In progress')
            ->assertSee('Delivered');

        $states = collect($order->trackingSteps())->pluck('state', 'key');
        $this->assertSame('done', $states['placed']);
        $this->assertSame('done', $states['confirmed']);
        $this->assertSame('current', $states['shipped']);
        $this->assertSame('upcoming', $states['delivered']);
    }

    public function test_cancelled_order_timeline_ends_at_cancellation(): void
    {
        $buyer = User::factory()->buyer()->create();
        $order = Order::factory()->create([
            'user_id' => $buyer->getKey(),
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        $steps = collect($order->trackingSteps());
        $this->assertSame(['placed', 'confirmed', 'cancelled'], $steps->pluck('key')->all());
        $this->assertSame('done', $steps->firstWhere('key', 'placed')['state']);
        $this->assertSame('upcoming', $steps->firstWhere('key', 'confirmed')['state']);
        $this->assertSame('cancelled', $steps->firstWhere('key', 'cancelled')['state']);

        $this->actingAs($buyer)
            ->get(route('orders.show', ['order' => $order->public_id]))
            ->assertOk()
            ->assertSee('This order was cancelled and its items returned to stock.');
    }

    public function test_delivered_order_timeline_is_fully_done(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'confirmed_at' => now()->subDays(3),
            'shipped_at' => now()->subDays(2),
            'delivered_at' => now()->subDay(),
            'payment_status' => 'paid',
        ]);

        $states = collect($order->trackingSteps())->pluck('state');
        $this->assertSame(['done', 'done', 'done', 'done'], $states->all());
    }
}
