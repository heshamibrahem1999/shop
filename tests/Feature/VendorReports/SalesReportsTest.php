<?php

namespace Tests\Feature\VendorReports;

use App\Application\Reports\SalesReportService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Vendor\Reports\Index as VendorReports;
use App\Models\User;
use Database\Seeders\VendorAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_report_aggregates_revenue_orders_and_top_products(): void
    {
        [$vendor, $owner] = $this->makeVendor('report-store');
        $buyer = User::factory()->buyer()->create();
        $repeatBuyer = User::factory()->buyer()->create();

        // Today: two delivered orders from the same buyer.
        $this->makeOrder($vendor, $repeatBuyer, OrderStatus::Delivered, 10000, now(), [
            ['Brass Lamp', 2, 5000],
        ]);
        $this->makeOrder($vendor, $repeatBuyer, OrderStatus::Delivered, 6000, now(), [
            ['Brass Lamp', 1, 5000],
            ['Linen Shade', 1, 1000],
        ]);
        // Yesterday: one pending (not collected), one cancelled.
        $this->makeOrder($vendor, $buyer, OrderStatus::Pending, 9000, now()->subDay(), [
            ['Linen Shade', 3, 3000],
        ]);
        $this->makeOrder($vendor, $buyer, OrderStatus::Cancelled, 4000, now()->subDay(), [
            ['Brass Lamp', 1, 4000],
        ]);
        // Outside the 14-day window: ignored.
        $this->makeOrder($vendor, $buyer, OrderStatus::Delivered, 50000, now()->subDays(30), [
            ['Old Lamp', 5, 10000],
        ]);

        $report = app(SalesReportService::class)->report($vendor, 'day');

        $this->assertCount(14, $report['buckets']);
        $this->assertSame(3, $report['orders_count']);
        $this->assertSame(16000, $report['revenue_minor']);
        $this->assertSame(8000, $report['average_order_minor']);
        $this->assertSame(7, $report['items_sold']);
        $this->assertSame(66.7, $report['delivered_rate']);
        $this->assertSame(25.0, $report['cancellation_rate']);
        $this->assertSame(50.0, $report['repeat_buyer_rate']);

        $today = $report['buckets'][13];
        $this->assertSame(2, $today['orders']);
        $this->assertSame(16000, $today['revenue_minor']);
        $yesterday = $report['buckets'][12];
        $this->assertSame(1, $yesterday['orders']);
        $this->assertSame(0, $yesterday['revenue_minor']);

        // Top products exclude the cancelled order and the old window.
        $top = $report['top_products'];
        $this->assertSame('Linen Shade', $top[0]->product_name);
        $this->assertSame(4, (int) $top[0]->units_sold);
        $this->assertSame('Brass Lamp', $top[1]->product_name);
        $this->assertSame(3, (int) $top[1]->units_sold);
        $this->assertSame(15000, (int) $top[1]->revenue_minor);

        $this->actingAs($owner);
        Livewire::test(VendorReports::class, ['vendor' => $vendor])
            ->assertSee('Sales reports')
            ->assertSee('Brass Lamp')
            ->set('period', 'month')
            ->assertSee('Revenue by month');

        // Another store's owner cannot read these reports.
        [, $otherOwner] = $this->makeVendor('other-report-store');
        $this->actingAs($otherOwner);
        Livewire::test(VendorReports::class, ['vendor' => $vendor])->assertForbidden();
    }

    public function test_weekly_and_monthly_buckets_group_orders(): void
    {
        [$vendor] = $this->makeVendor('bucket-store');
        $buyer = User::factory()->buyer()->create();

        $this->makeOrder($vendor, $buyer, OrderStatus::Delivered, 10000, now(), [['Lamp', 1, 10000]]);
        $this->makeOrder($vendor, $buyer, OrderStatus::Delivered, 20000, now()->subWeeks(2), [['Lamp', 2, 10000]]);
        $this->makeOrder($vendor, $buyer, OrderStatus::Delivered, 30000, now()->subMonths(3), [['Lamp', 3, 10000]]);

        $weekly = app(SalesReportService::class)->report($vendor, 'week');
        $this->assertCount(12, $weekly['buckets']);
        $this->assertSame(30000, $weekly['revenue_minor']);
        $this->assertSame(10000, $weekly['buckets'][11]['revenue_minor']);
        $this->assertSame(20000, $weekly['buckets'][9]['revenue_minor']);

        $monthly = app(SalesReportService::class)->report($vendor, 'month');
        $this->assertCount(12, $monthly['buckets']);
        $this->assertSame(60000, $monthly['revenue_minor']);
        // The order from two weeks ago is still in the current month.
        $this->assertSame(30000, $monthly['buckets'][11]['revenue_minor']);
        $this->assertSame(30000, $monthly['buckets'][8]['revenue_minor']);
    }

    public function test_csv_exports_contain_orders_and_products_for_the_owner_only(): void
    {
        [$vendor, $owner] = $this->makeVendor('csv-store');
        $buyer = User::factory()->buyer()->create(['name' => 'Csv Buyer', 'email' => 'csv@example.test']);
        $order = $this->makeOrder($vendor, $buyer, OrderStatus::Delivered, 12500, now(), [
            ['Csv Lamp', 2, 6000],
        ]);
        $order->forceFill(['shipping_minor' => 500, 'shipping_zone_name' => 'Alexandria delivery'])->save();

        Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create(['name' => 'Lighting'])->getKey(),
            'name' => 'Csv Lamp',
            'sku' => 'CSV-1',
            'price_minor' => 6000,
            'currency' => 'EGP',
            'stock_quantity' => 7,
        ]);

        $this->actingAs($owner);

        $ordersCsv = $this->get(route('vendor.reports.orders.csv', ['vendor' => $vendor->public_id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Order,"Placed at",Buyer,"Buyer email",Status', $ordersCsv);
        $this->assertStringContainsString($order->reference(), $ordersCsv);
        $this->assertStringContainsString('"Csv Buyer",csv@example.test,delivered', $ordersCsv);
        $this->assertStringContainsString('Alexandria delivery', $ordersCsv);
        $this->assertStringContainsString('125.00', $ordersCsv);
        $this->assertStringContainsString('"Csv Lamp x2"', $ordersCsv);

        $productsCsv = $this->get(route('vendor.reports.products.csv', ['vendor' => $vendor->public_id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Product,SKU,Category,Status', $productsCsv);
        $this->assertStringContainsString('"Csv Lamp",CSV-1,Lighting,active,EGP,60.00', $productsCsv);

        [, $otherOwner] = $this->makeVendor('csv-other-store');
        $this->actingAs($otherOwner)
            ->get(route('vendor.reports.orders.csv', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    /**
     * @param  array<int, array{string, int, int}>  $items  name, quantity, unit price minor
     */
    private function makeOrder(
        Vendor $vendor,
        User $buyer,
        OrderStatus $status,
        int $totalMinor,
        \DateTimeInterface $placedAt,
        array $items,
    ): Order {
        $order = Order::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'user_id' => $buyer->getKey(),
            'status' => $status,
            'payment_status' => $status === OrderStatus::Delivered ? 'paid' : 'unpaid',
            'currency' => 'EGP',
            'subtotal_minor' => $totalMinor,
            'total_minor' => $totalMinor,
            'created_at' => $placedAt,
            'updated_at' => $placedAt,
        ]);

        foreach ($items as [$name, $quantity, $unitPrice]) {
            $order->items()->create([
                'product_name' => $name,
                'unit_price_minor' => $unitPrice,
                'quantity' => $quantity,
                'line_total_minor' => $unitPrice * $quantity,
            ]);
        }

        return $order;
    }

    /**
     * @return array{Vendor, User}
     */
    private function makeVendor(string $slug): array
    {
        $this->seed(VendorAccessSeeder::class);
        $owner = User::factory()->seller()->create();

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(name: ucfirst(str_replace('-', ' ', $slug)), slug: $slug, defaultCurrency: 'EGP'),
        );
        $vendor->update(['status' => VendorStatus::Active]);

        return [$vendor->fresh(), $owner];
    }
}
