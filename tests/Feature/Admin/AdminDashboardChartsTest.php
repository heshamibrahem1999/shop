<?php

namespace Tests\Feature\Admin;

use App\Application\Reports\MarketplaceStatsService;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_series_buckets_orders_and_collected_revenue(): void
    {
        Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => 'paid',
            'currency' => 'EGP',
            'total_minor' => 20000,
            'created_at' => now()->subDays(2),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Pending,
            'currency' => 'EGP',
            'total_minor' => 5000,
            'created_at' => now()->subDays(2),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Cancelled,
            'currency' => 'EGP',
            'total_minor' => 7000,
            'created_at' => now()->subDays(2),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => 'paid',
            'currency' => 'USD',
            'total_minor' => 3000,
            'created_at' => now(),
        ]);

        $stats = app(MarketplaceStatsService::class)->dailySeries();

        $this->assertCount(14, $stats['days']);
        $twoDaysAgo = collect($stats['days'])->firstWhere('date', today()->subDays(2)->toDateString());
        $this->assertSame(2, $twoDaysAgo['orders'], 'cancelled orders are excluded from the order count');

        $egp = collect($stats['revenue_by_currency']['EGP'])
            ->firstWhere('date', today()->subDays(2)->toDateString());
        $this->assertSame(20000, $egp['revenue_minor'], 'only delivered or paid orders count as collected');

        $usd = collect($stats['revenue_by_currency']['USD'])
            ->firstWhere('date', today()->toDateString());
        $this->assertSame(3000, $usd['revenue_minor']);

        $this->assertNotEmpty($stats['top_stores']);
        $this->assertSame(20000, $stats['top_stores'][0]['revenue_minor']);
    }

    public function test_admin_dashboard_renders_charts(): void
    {
        Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => 'paid',
            'currency' => 'EGP',
            'total_minor' => 15000,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Orders — last 14 days')
            ->assertSee('Revenue collected — last 14 days')
            ->assertSee('Top stores by collected revenue (14 days)');
    }
}
