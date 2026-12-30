<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_shows_only_active_products_from_active_vendors(): void
    {
        $category = Category::factory()->create();
        $activeVendor = Vendor::factory()->create();
        $suspendedVendor = Vendor::factory()->suspended()->create();

        Product::factory()->create([
            'vendor_id' => $activeVendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Visible Product',
        ]);
        Product::factory()->draft()->create([
            'vendor_id' => $activeVendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Draft Product',
        ]);
        Product::factory()->archived()->create([
            'vendor_id' => $activeVendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Archived Product',
        ]);
        Product::factory()->create([
            'vendor_id' => $suspendedVendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Suspended Store Product',
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Visible Product')
            ->assertDontSee('Draft Product')
            ->assertDontSee('Archived Product')
            ->assertDontSee('Suspended Store Product');
    }

    public function test_product_detail_is_public_for_visible_products_and_hidden_otherwise(): void
    {
        $category = Category::factory()->create();
        $vendor = Vendor::factory()->create(['slug' => 'cairo-living']);
        $suspendedVendor = Vendor::factory()->suspended()->create(['slug' => 'closed-store']);

        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Ceramic Vase',
            'slug' => 'ceramic-vase',
            'price_minor' => 45000,
            'currency' => 'EGP',
        ]);
        $draft = Product::factory()->draft()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'slug' => 'hidden-vase',
        ]);
        $suspendedProduct = Product::factory()->create([
            'vendor_id' => $suspendedVendor->getKey(),
            'category_id' => $category->getKey(),
            'slug' => 'closed-vase',
        ]);

        $this->get(route('products.show', ['vendorSlug' => 'cairo-living', 'productSlug' => 'ceramic-vase']))
            ->assertOk()
            ->assertSee('Ceramic Vase')
            ->assertSee('EGP 450')
            ->assertSee($vendor->name);

        $this->get(route('products.show', ['vendorSlug' => 'cairo-living', 'productSlug' => $draft->slug]))
            ->assertNotFound();

        $this->get(route('products.show', ['vendorSlug' => 'closed-store', 'productSlug' => $suspendedProduct->slug]))
            ->assertNotFound();

        $this->assertSame('ceramic-vase', $product->slug);
    }

    public function test_listing_can_be_filtered_by_category_and_searched_by_name(): void
    {
        $electronics = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);
        $fashion = Category::factory()->create(['name' => 'Fashion', 'slug' => 'fashion']);
        $vendor = Vendor::factory()->create();

        Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $electronics->getKey(),
            'name' => 'Wireless Headphones',
        ]);
        Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $fashion->getKey(),
            'name' => 'Cotton Hoodie',
        ]);

        $this->get(route('products.index', ['category' => 'electronics']))
            ->assertOk()
            ->assertSee('Wireless Headphones')
            ->assertDontSee('Cotton Hoodie');

        $this->get(route('products.index', ['q' => 'hoodie']))
            ->assertOk()
            ->assertSee('Cotton Hoodie')
            ->assertDontSee('Wireless Headphones');
    }

    public function test_homepage_renders_seeded_catalog_data(): void
    {
        $this->seed();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Fashion')
            ->assertSee('Electronics')
            ->assertSee('Wireless Headphones')
            ->assertSee('Cairo Living');

        $this->assertDatabaseHas('categories', ['slug' => 'electronics']);
        $this->assertDatabaseHas('vendors', ['slug' => 'cairo-living', 'status' => 'active']);
        $this->assertDatabaseHas('vendors', ['slug' => 'north-star-store', 'status' => 'active']);
        $this->assertDatabaseHas('vendors', ['slug' => 'delta-home-goods', 'status' => 'active']);
        // 17 base catalog products + 10 demo-store products.
        $this->assertDatabaseCount('products', 27);
    }
}
