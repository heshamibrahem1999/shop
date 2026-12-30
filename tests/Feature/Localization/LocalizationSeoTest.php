<?php

namespace Tests\Feature\Localization;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_to_arabic_and_sees_rtl_storefront(): void
    {
        $this->makeProduct('RTL Widget');

        $this->post(route('locale.update', 'ar'))->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('الرئيسية')
            ->assertSee('العروض الخاطفة');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('المنتجات');

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false);
    }

    public function test_locale_choice_persists_on_the_user_account(): void
    {
        $user = User::factory()->buyer()->create();

        $this->actingAs($user)
            ->post(route('locale.update', 'ar'))
            ->assertRedirect();

        $this->assertSame('ar', $user->fresh()->locale);

        // A fresh session still renders Arabic from the saved preference.
        $this->flushSession();
        $this->actingAs($user->fresh())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('dir="rtl"', false);
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->post(route('locale.update', 'fr'))->assertNotFound();
    }

    public function test_key_pages_render_in_arabic(): void
    {
        $product = $this->makeProduct('Arabic Page Widget');
        $this->post(route('locale.update', 'ar'));

        $this->get(route('login'))->assertOk()->assertSee('تسجيل الدخول');
        $this->get(route('products.show', [
            'vendorSlug' => $product->vendor->slug,
            'productSlug' => $product->slug,
        ]))->assertOk()->assertSee('أضف إلى السلة');
        $this->get(route('store.show', ['slug' => $product->vendor->slug]))
            ->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_homepage_and_product_pages_carry_seo_meta_and_json_ld(): void
    {
        $product = $this->makeProduct('SEO Widget');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('"@type":"Organization"', false);

        $this->get(route('products.show', [
            'vendorSlug' => $product->vendor->slug,
            'productSlug' => $product->slug,
        ]))
            ->assertOk()
            ->assertSee('property="og:type" content="product"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('SEO Widget');
    }

    public function test_sitemap_lists_products_categories_and_stores(): void
    {
        $product = $this->makeProduct('Sitemap Widget');

        $response = $this->get(route('sitemap'))->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee(route('products.show', [
            'vendorSlug' => $product->vendor->slug,
            'productSlug' => $product->slug,
        ]), false);
        $response->assertSee(route('store.show', ['slug' => $product->vendor->slug]), false);
        $response->assertSee('category='.$product->category->slug, false);
    }

    public function test_robots_txt_points_at_the_sitemap_and_blocks_private_areas(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /checkout', $robots);
    }

    public function test_storefront_has_accessibility_landmarks_and_labels(): void
    {
        $this->makeProduct('A11y Widget');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Skip to content')
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('for="home-search"', false)
            ->assertSee('aria-label="Switch language"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false);
    }

    private function makeProduct(string $name): Product
    {
        $vendor = Vendor::factory()->create([
            'slug' => 'store-'.fake()->unique()->numberBetween(1000, 999999),
            'status' => VendorStatus::Active,
        ]);

        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'name' => $name,
            'price_minor' => 2500,
            'currency' => 'EGP',
            'stock_quantity' => 5,
        ]);
    }
}
