<?php

namespace Tests\Feature\Storefront;

use App\Application\Ordering\CartService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Application\Storefront\CompareService;
use App\Application\Storefront\RecentlyViewedService;
use App\Application\Storefront\RecommendationService;
use App\Application\Storefront\WishlistService;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Storefront\ComparePage;
use App\Livewire\Storefront\CompareToggle;
use App\Livewire\Storefront\WishlistPage;
use App\Livewire\Storefront\WishlistToggle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BuyerExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_wishlist_toggle_requires_sign_in_and_saves_for_the_owner_only(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();

        Livewire::test(WishlistToggle::class, ['product' => $product])
            ->call('toggle')
            ->assertRedirect(route('login'));

        $this->get(route('wishlist.index'))->assertRedirect(route('login'));

        $this->actingAs($buyer);
        Livewire::test(WishlistToggle::class, ['product' => $product, 'compact' => true])
            ->call('toggle')
            ->assertSet('saved', true);

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $buyer->getKey(),
            'product_id' => $product->getKey(),
        ]);

        // The other shopper's wishlist stays empty and isolated.
        $this->actingAs($other);
        Livewire::test(WishlistPage::class)->assertSee('Nothing saved yet');
        $this->assertSame(0, app(WishlistService::class)->count($other));

        $this->actingAs($buyer);
        Livewire::test(WishlistPage::class)
            ->assertSee($product->name)
            ->call('moveToCart', $product->getKey());
        $this->assertSame(1, app(CartService::class)->count());

        Livewire::test(WishlistPage::class)
            ->call('remove', $product->getKey())
            ->assertSee('Nothing saved yet');
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_compare_tray_holds_four_products_in_the_session(): void
    {
        $products = collect(range(1, 5))->map(fn (): Product => $this->makeProduct());

        foreach ($products->take(4) as $product) {
            Livewire::test(CompareToggle::class, ['product' => $product, 'compact' => true])
                ->call('toggle')
                ->assertSet('inCompare', true)
                ->assertHasNoErrors();
        }

        $this->assertSame(4, app(CompareService::class)->count());

        Livewire::test(CompareToggle::class, ['product' => $products[4]])
            ->call('toggle')
            ->assertSet('inCompare', false)
            ->assertHasErrors('compare');

        Livewire::test(ComparePage::class)
            ->assertSee($products[0]->name)
            ->assertSee($products[3]->name)
            ->assertDontSee($products[4]->name)
            ->call('remove', $products[0]->getKey())
            ->assertDontSee($products[0]->name);

        $this->assertSame(3, app(CompareService::class)->count());

        Livewire::test(ComparePage::class)->call('clear')->assertSee('Nothing to compare yet');
        $this->assertSame(0, app(CompareService::class)->count());
    }

    public function test_recently_viewed_tracks_product_pages_and_shows_on_home_and_account(): void
    {
        $first = $this->makeProduct();
        $second = $this->makeProduct();

        $this->get(route('products.show', [
            'vendorSlug' => $first->vendor->slug,
            'productSlug' => $first->slug,
        ]))->assertOk();

        $this->get(route('products.show', [
            'vendorSlug' => $second->vendor->slug,
            'productSlug' => $second->slug,
        ]))->assertOk()->assertSee('Recently viewed')->assertSee($first->name);

        $this->assertSame(
            [$second->getKey(), $first->getKey()],
            app(RecentlyViewedService::class)->ids(),
        );

        $this->get(route('home'))->assertOk()->assertSee('Recently viewed')->assertSee($first->name);

        $buyer = User::factory()->buyer()->create();
        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Recently viewed')
            ->assertSee($second->name);
    }

    public function test_recommendations_skip_viewed_and_cart_products(): void
    {
        $vendor = $this->makeVendor('rec-store');
        $category = Category::factory()->create();
        $viewed = $this->makeProduct(vendor: $vendor, category: $category);
        $inCart = $this->makeProduct(vendor: $vendor, category: $category);
        $suggested = $this->makeProduct(vendor: $vendor, category: $category);
        $unrelated = $this->makeProduct();

        app(RecentlyViewedService::class)->record($viewed);
        app(CartService::class)->add($inCart, 1);

        $forShopper = app(RecommendationService::class)->forShopper();
        $this->assertTrue($forShopper->contains('id', $suggested->getKey()));
        $this->assertFalse($forShopper->contains('id', $viewed->getKey()));
        $this->assertFalse($forShopper->contains('id', $inCart->getKey()));
        $this->assertFalse($forShopper->contains('id', $unrelated->getKey()));

        $forProduct = app(RecommendationService::class)->forProduct($viewed);
        $this->assertTrue($forProduct->contains('id', $suggested->getKey()));
        $this->assertFalse($forProduct->contains('id', $viewed->getKey()));
        $this->assertFalse($forProduct->contains('id', $inCart->getKey()));
    }

    public function test_listing_filters_and_sorting(): void
    {
        $vendorA = $this->makeVendor('filter-a');
        $vendorB = $this->makeVendor('filter-b');
        $cheap = $this->makeProduct(vendor: $vendorA, priceMinor: 1000, stock: 5, name: 'Alpha Lamp');
        $pricey = $this->makeProduct(vendor: $vendorB, priceMinor: 9000, stock: 5, name: 'Zeta Lamp');
        $soldOut = $this->makeProduct(vendor: $vendorA, priceMinor: 3000, stock: 0, name: 'Beta Lamp');
        $onSale = $this->makeProduct(vendor: $vendorA, priceMinor: 5000, stock: 5, name: 'Gamma Lamp');
        $onSale->update(['compare_at_price_minor' => 8000]);

        ProductReview::factory()->create(['product_id' => $pricey->getKey(), 'rating' => 5]);
        ProductReview::factory()->create(['product_id' => $cheap->getKey(), 'rating' => 2]);

        // Price range uses major units.
        $this->get(route('products.index', ['min_price' => 20, 'max_price' => 60]))
            ->assertOk()
            ->assertSee('Beta Lamp')
            ->assertSee('Gamma Lamp')
            ->assertDontSee('Alpha Lamp')
            ->assertDontSee('Zeta Lamp');

        // Vendor filter.
        $this->get(route('products.index', ['vendor' => $vendorB->slug]))
            ->assertOk()
            ->assertSee('Zeta Lamp')
            ->assertDontSee('Alpha Lamp');

        // In stock + on sale.
        $this->get(route('products.index', ['in_stock' => 1]))
            ->assertOk()
            ->assertDontSee('Beta Lamp')
            ->assertSee('Alpha Lamp');
        $this->get(route('products.index', ['on_sale' => 1]))
            ->assertOk()
            ->assertSee('Gamma Lamp')
            ->assertDontSee('Alpha Lamp');

        // Minimum rating.
        $this->get(route('products.index', ['min_rating' => 4]))
            ->assertOk()
            ->assertSee('Zeta Lamp')
            ->assertDontSee('Alpha Lamp')
            ->assertDontSee('Gamma Lamp');

        // Sorting: price ascending puts the cheapest first, rating puts
        // the five-star product first, name is alphabetical.
        $response = $this->get(route('products.index', ['sort' => 'price_asc']))->assertOk();
        $this->assertLessThan(
            strpos($response->getContent(), 'Zeta Lamp'),
            strpos($response->getContent(), 'Alpha Lamp'),
        );

        $response = $this->get(route('products.index', ['sort' => 'price_desc']))->assertOk();
        $this->assertLessThan(
            strpos($response->getContent(), 'Alpha Lamp'),
            strpos($response->getContent(), 'Zeta Lamp'),
        );

        $response = $this->get(route('products.index', ['sort' => 'rating']))->assertOk();
        $this->assertLessThan(
            strpos($response->getContent(), 'Alpha Lamp'),
            strpos($response->getContent(), 'Zeta Lamp'),
        );

        $response = $this->get(route('products.index', ['sort' => 'name']))->assertOk();
        $this->assertLessThan(
            strpos($response->getContent(), 'Beta Lamp'),
            strpos($response->getContent(), 'Alpha Lamp'),
        );
    }

    public function test_listing_pagination_preserves_the_query_string(): void
    {
        $vendor = $this->makeVendor('paging-store');

        foreach (range(1, 14) as $index) {
            $this->makeProduct(vendor: $vendor, name: 'Paging Lamp '.$index, priceMinor: 1000 + $index);
        }

        $this->get(route('products.index', ['vendor' => $vendor->slug, 'sort' => 'price_asc', 'in_stock' => 1]))
            ->assertOk()
            ->assertSee('vendor='.$vendor->slug, false)
            ->assertSee('sort=price_asc', false)
            ->assertSee('in_stock=1', false)
            ->assertSee('page=2', false);
    }

    public function test_search_suggestions_return_products_categories_and_stores(): void
    {
        $vendor = $this->makeVendor('lamp-world');
        $vendor->update(['name' => 'Lamp World']);
        $category = Category::factory()->create(['name' => 'Lamp Shades']);
        $product = $this->makeProduct(vendor: $vendor, category: $category, name: 'Brass Lamp');
        $this->makeProduct(name: 'Wooden Chair');

        $this->getJson(route('search.suggestions', ['q' => 'lamp']))
            ->assertOk()
            ->assertJsonPath('products.0.name', 'Brass Lamp')
            ->assertJsonPath('products.0.vendor', 'Lamp World')
            ->assertJsonPath('categories.0.name', 'Lamp Shades')
            ->assertJsonPath('vendors.0.name', 'Lamp World')
            ->assertJsonPath('vendors.0.url', route('store.show', ['slug' => $vendor->slug]));

        // Too-short queries suggest nothing.
        $this->getJson(route('search.suggestions', ['q' => 'l']))
            ->assertOk()
            ->assertJsonPath('products', []);
    }

    public function test_vendor_storefront_shows_products_rating_and_reviews(): void
    {
        $vendor = $this->makeVendor('cairo-living');
        $product = $this->makeProduct(vendor: $vendor, name: 'Storefront Sofa');
        $other = $this->makeProduct(name: 'Elsewhere Chair');

        ProductReview::factory()->create([
            'product_id' => $product->getKey(),
            'rating' => 5,
            'title' => 'Lovely sofa',
            'body' => 'Arrived fast and looks great.',
        ]);
        ProductReview::factory()->hidden()->create([
            'product_id' => $product->getKey(),
            'rating' => 1,
            'body' => 'Hidden words',
        ]);

        $this->get(route('store.show', ['slug' => $vendor->slug]))
            ->assertOk()
            ->assertSee($vendor->name)
            ->assertSee('Storefront Sofa')
            ->assertDontSee('Elsewhere Chair')
            ->assertSee('5.0')
            ->assertSee('Lovely sofa')
            ->assertDontSee('Hidden words');

        // Suspended stores have no public storefront.
        $vendor->update(['status' => VendorStatus::Suspended]);
        $this->get(route('store.show', ['slug' => $vendor->slug]))->assertNotFound();
    }

    private function makeVendor(string $slug): Vendor
    {
        $owner = User::factory()->seller()->create();

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(name: ucfirst(str_replace('-', ' ', $slug)), slug: $slug, defaultCurrency: 'EGP'),
        );

        $vendor->update(['status' => VendorStatus::Active]);

        return $vendor->fresh();
    }

    private function makeProduct(
        ?Vendor $vendor = null,
        ?Category $category = null,
        int $priceMinor = 1000,
        int $stock = 10,
        ?string $name = null,
    ): Product {
        return Product::factory()->create([
            'vendor_id' => ($vendor ?? $this->makeVendor('store-'.fake()->unique()->numberBetween(1000, 999999)))->getKey(),
            'category_id' => ($category ?? Category::factory()->create())->getKey(),
            'name' => $name ?? 'Product '.fake()->unique()->numberBetween(1000, 999999),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
        ]);
    }
}
