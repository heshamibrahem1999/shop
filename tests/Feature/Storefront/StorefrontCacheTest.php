<?php

namespace Tests\Feature\Storefront;

use App\Application\Storefront\StorefrontCache;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class StorefrontCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_change_invalidates_homepage_and_sitemap_caches(): void
    {
        $vendor = Vendor::factory()->create(['slug' => 'cache-store', 'status' => VendorStatus::Active]);
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Before Rename',
            'currency' => 'EGP',
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Before Rename');
        $version = app(StorefrontCache::class)->version();

        $product->update(['name' => 'After Rename']);

        $this->assertGreaterThan($version, app(StorefrontCache::class)->version());
        $this->get(route('home'))->assertOk()->assertSee('After Rename')->assertDontSee('Before Rename');
        $this->get(route('sitemap'))->assertOk()->assertSee($product->slug, false);
    }

    public function test_scheduler_registers_maintenance_tasks(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('deactivate-expired-coupons', $output);
        $this->assertStringContainsString('prune-expired-team-invitations', $output);
        $this->assertStringContainsString('prune-abandoned-carts', $output);
        $this->assertStringContainsString('shop:warm-sitemap', $output);
    }

    public function test_warm_sitemap_command_rebuilds_the_cache(): void
    {
        $this->artisan('shop:warm-sitemap')->assertSuccessful();
        $this->get(route('sitemap'))->assertOk();
    }
}
