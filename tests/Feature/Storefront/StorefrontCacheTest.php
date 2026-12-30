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

    public function test_homepage_and_nav_survive_a_serializing_cache_store(): void
    {
        // The default cache store is the database, which serializes
        // values; model objects come back as incomplete classes there.
        // Cached storefront data must therefore be plain arrays, which
        // this checks by loading the homepage and an app-layout page
        // twice: once to fill the cache, once to read it back.
        config(['cache.default' => 'database']);

        $vendor = Vendor::factory()->create(['slug' => 'serializing-store', 'status' => VendorStatus::Active]);
        $category = Category::factory()->create(['name' => 'Serializing Category']);
        Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Serializing Product',
            'currency' => 'EGP',
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Serializing Product');
        $this->get(route('home'))->assertOk()->assertSee('Serializing Product');

        $this->get(route('login'))->assertOk()->assertSee('Serializing Category');
        $this->get(route('login'))->assertOk()->assertSee('Serializing Category');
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
