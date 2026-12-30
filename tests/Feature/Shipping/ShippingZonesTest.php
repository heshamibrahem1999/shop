<?php

namespace Tests\Feature\Shipping;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Application\Shipping\ShippingService;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Shipping\Models\ShippingZone;
use App\Livewire\Checkout\Checkout;
use App\Livewire\Vendor\Shipping\Index as VendorShipping;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Database\Seeders\VendorAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingZonesTest extends TestCase
{
    use RefreshDatabase;

    public function test_zone_matching_prefers_the_most_specific_area(): void
    {
        [$vendor] = $this->makeVendor('zone-store');
        ShippingZone::factory()->create([
            'vendor_id' => $vendor->getKey(), 'name' => 'Everywhere', 'fee_minor' => 9000,
        ]);
        ShippingZone::factory()->create([
            'vendor_id' => $vendor->getKey(), 'name' => 'Alexandria governorate',
            'state' => 'Alexandria', 'fee_minor' => 5000,
        ]);
        ShippingZone::factory()->create([
            'vendor_id' => $vendor->getKey(), 'name' => 'Smouha',
            'state' => 'Alexandria', 'city' => 'Smouha', 'fee_minor' => 2500,
        ]);
        ShippingZone::factory()->create([
            'vendor_id' => $vendor->getKey(), 'name' => 'Inactive cheap',
            'state' => 'Alexandria', 'city' => 'Smouha', 'fee_minor' => 100, 'is_active' => false,
        ]);

        $shipping = app(ShippingService::class);

        // Case and spacing in the address text do not matter.
        $quote = $shipping->quote($vendor->getKey(), 'EGP', ' alexandria ', 'SMOUHA', 10000);
        $this->assertSame(2500, $quote['fee_minor']);
        $this->assertSame('Smouha', $quote['zone']->name);

        $quote = $shipping->quote($vendor->getKey(), 'EGP', 'Alexandria', 'Miami', 10000);
        $this->assertSame(5000, $quote['fee_minor']);

        $quote = $shipping->quote($vendor->getKey(), 'EGP', 'Cairo', 'Nasr City', 10000);
        $this->assertSame(9000, $quote['fee_minor']);

        // A currency with no zones ships free.
        $quote = $shipping->quote($vendor->getKey(), 'USD', 'Alexandria', 'Smouha', 10000);
        $this->assertSame(0, $quote['fee_minor']);
        $this->assertNull($quote['zone']);
    }

    public function test_checkout_charges_per_vendor_shipping_with_free_over_threshold(): void
    {
        [$vendorA] = $this->makeVendor('ship-a');
        [$vendorB] = $this->makeVendor('ship-b');

        ShippingZone::factory()->create([
            'vendor_id' => $vendorA->getKey(), 'name' => 'Alexandria delivery',
            'state' => 'Alexandria', 'fee_minor' => 5000, 'free_over_minor' => 20000,
        ]);
        // Vendor B has no zones: free, as before zones existed.

        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create([
            'user_id' => $buyer->getKey(), 'state' => 'Alexandria', 'city' => 'Alexandria',
        ]);

        $productA = $this->makeProduct($vendorA, priceMinor: 10000);
        $productB = $this->makeProduct($vendorB, priceMinor: 7000);

        $this->actingAs($buyer);
        $cart = app(CartService::class);
        $cart->add($productA, 1);
        $cart->add($productB, 1);

        // Checkout preview shows the fee before placing the order.
        Livewire::test(Checkout::class)
            ->assertSee('Alexandria delivery')
            ->assertSee('EGP 50');

        app(PlaceOrderAction::class)->execute($buyer, $address);

        $orderA = Order::query()->where('vendor_id', $vendorA->getKey())->firstOrFail();
        $orderB = Order::query()->where('vendor_id', $vendorB->getKey())->firstOrFail();

        $this->assertSame(5000, $orderA->shipping_minor);
        $this->assertSame('Alexandria delivery', $orderA->shipping_zone_name);
        $this->assertSame(15000, $orderA->total_minor);
        $this->assertSame(0, $orderB->shipping_minor);
        $this->assertNull($orderB->shipping_zone_name);
        $this->assertSame(7000, $orderB->total_minor);

        // At the free-over threshold the fee drops to zero, but the
        // zone snapshot is still recorded.
        $cart->add($productA, 2);
        app(PlaceOrderAction::class)->execute($buyer, $address);

        $freeOrder = Order::query()->where('vendor_id', $vendorA->getKey())->latest('id')->firstOrFail();
        $this->assertSame(0, $freeOrder->shipping_minor);
        $this->assertSame('Alexandria delivery', $freeOrder->shipping_zone_name);
        $this->assertSame(20000, $freeOrder->total_minor);
    }

    public function test_vendor_manages_zones_and_default_low_stock_level(): void
    {
        [$vendor, $owner] = $this->makeVendor('manage-zones');
        $stranger = User::factory()->seller()->create();

        $this->actingAs($stranger);
        Livewire::test(VendorShipping::class, ['vendor' => $vendor])->assertForbidden();

        $this->actingAs($owner);
        Livewire::test(VendorShipping::class, ['vendor' => $vendor])
            ->set('name', 'Cairo delivery')
            ->set('state', 'Cairo')
            ->set('city', '')
            ->set('fee', '75.50')
            ->set('free_over', '600')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Cairo delivery');

        $zone = ShippingZone::query()->firstOrFail();
        $this->assertSame(7550, $zone->fee_minor);
        $this->assertSame(60000, $zone->free_over_minor);
        $this->assertNull($zone->city);

        Livewire::test(VendorShipping::class, ['vendor' => $vendor])
            ->call('edit', $zone->public_id)
            ->assertSet('fee', '75.50')
            ->set('fee', '80')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(8000, $zone->fresh()->fee_minor);

        Livewire::test(VendorShipping::class, ['vendor' => $vendor])
            ->set('low_stock_threshold', 3)
            ->call('saveLowStockThreshold')
            ->assertHasNoErrors();
        $this->assertSame(3, $vendor->fresh()->low_stock_threshold);

        Livewire::test(VendorShipping::class, ['vendor' => $vendor])
            ->call('delete', $zone->public_id)
            ->assertHasNoErrors();
        $this->assertDatabaseCount('shipping_zones', 0);
    }

    public function test_low_stock_alert_fires_once_per_threshold_crossing(): void
    {
        Notification::fake();
        [$vendor, $owner] = $this->makeVendor('low-stock-store');
        $vendor->update(['low_stock_threshold' => 2]);

        $product = $this->makeProduct($vendor, priceMinor: 1000, stock: 4);
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $this->actingAs($buyer);
        $cart = app(CartService::class);

        // 4 -> 3: still above the alert level, no alert.
        $cart->add($product, 1);
        app(PlaceOrderAction::class)->execute($buyer, $address);
        Notification::assertNotSentTo($owner, LowStockNotification::class);

        // 3 -> 2: crosses the level, one alert.
        $cart->add($product->fresh(), 1);
        app(PlaceOrderAction::class)->execute($buyer, $address);
        Notification::assertSentToTimes($owner, LowStockNotification::class, 1);

        // 2 -> 1: already below, no second alert.
        $cart->add($product->fresh(), 1);
        app(PlaceOrderAction::class)->execute($buyer, $address);
        Notification::assertSentToTimes($owner, LowStockNotification::class, 1);

        // Restock above the level, then cross again: a fresh alert.
        $product->fresh()->update(['stock_quantity' => 5]);
        $cart->add($product->fresh(), 3);
        app(PlaceOrderAction::class)->execute($buyer, $address);
        Notification::assertSentToTimes($owner, LowStockNotification::class, 2);
    }

    public function test_product_threshold_overrides_the_store_default_on_the_dashboard(): void
    {
        [$vendor, $owner] = $this->makeVendor('dashboard-stock');
        $vendor->update(['low_stock_threshold' => 1]);

        $lowByProduct = $this->makeProduct($vendor, priceMinor: 1000, stock: 4);
        $lowByProduct->update(['name' => 'Almost Gone Lamp', 'low_stock_threshold' => 5]);
        $healthy = $this->makeProduct($vendor, priceMinor: 1000, stock: 4);
        $healthy->update(['name' => 'Plenty Lamp']);

        $this->assertTrue($lowByProduct->fresh()->isLowStock());
        $this->assertFalse($healthy->fresh()->isLowStock());

        $this->actingAs($owner)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertOk()
            ->assertSee('Low stock alerts (1)')
            ->assertSee('Almost Gone Lamp')
            ->assertDontSee('Plenty Lamp');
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

    private function makeProduct(Vendor $vendor, int $priceMinor, int $stock = 10): Product
    {
        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
        ]);
    }
}
