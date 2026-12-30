<?php

namespace Tests\Feature\Api;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_token_issue_me_and_revoke(): void
    {
        $user = User::factory()->buyer()->create([
            'email' => 'api-buyer@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $this->postJson('/api/v1/auth/token', [
            'email' => 'api-buyer@example.com',
            'password' => 'wrong',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $response = $this->postJson('/api/v1/auth/token', [
            'email' => 'api-buyer@example.com',
            'password' => 'secret-password',
            'device_name' => 'phone',
        ])->assertCreated()->assertJsonPath('user.email', 'api-buyer@example.com');

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('data.id', $user->getKey());

        $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertOk();
        $this->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_public_catalog_listing_detail_filters_and_pagination(): void
    {
        $widget = $this->makeProduct('Api Widget', 2500);
        $this->makeProduct('Api Gadget', 9000);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/products?q=Widget')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Api Widget');

        $this->getJson('/api/v1/products?max_price_minor=3000')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/products/'.$widget->public_id)
            ->assertOk()
            ->assertJsonPath('data.slug', $widget->slug)
            ->assertJsonPath('data.store.slug', $widget->vendor->slug);

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
        $this->getJson('/api/v1/stores')->assertOk();
        $this->getJson('/api/v1/stores/'.$widget->vendor->slug)
            ->assertOk()->assertJsonPath('data.name', $widget->vendor->name);

        $this->getJson('/api/v1/products?sort=bogus')->assertUnprocessable();
    }

    public function test_cart_checkout_orders_and_cancel_flow(): void
    {
        $product = $this->makeProduct('Checkout Widget', 4000, stock: 5);
        $buyer = User::factory()->buyer()->create();
        $token = $buyer->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/cart')->assertUnauthorized();

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product_id' => $product->public_id,
            'quantity' => 2,
        ])->assertOk()->assertJsonPath('data.items_count', 2)
            ->assertJsonPath('data.totals_by_currency.EGP', 8000);

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product_id' => $product->public_id,
            'quantity' => 99,
        ])->assertUnprocessable()->assertJsonValidationErrors('cart');

        $checkout = $this->withToken($token)->postJson('/api/v1/checkout', [
            'address' => [
                'recipient_name' => 'Api Buyer',
                'phone' => '+201000000000',
                'country_code' => 'EG',
                'state' => 'Alexandria',
                'city' => 'Alexandria',
                'address_line_1' => '12 Corniche Road',
                'save' => true,
            ],
        ])->assertCreated()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.total_minor', 8000)
            ->assertJsonPath('data.0.status', 'pending');

        $orderId = $checkout->json('data.0.id');
        $this->assertSame(3, $product->fresh()->stock_quantity);

        $this->withToken($token)->getJson('/api/v1/orders')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->getJson('/api/v1/orders/'.$orderId)
            ->assertOk()->assertJsonPath('data.items.0.quantity', 2);

        // Another buyer cannot see or cancel this order.
        $other = User::factory()->buyer()->create();
        $otherToken = $other->createToken('test')->plainTextToken;
        $this->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/orders/'.$orderId)->assertNotFound();
        $this->withToken($otherToken)->postJson('/api/v1/orders/'.$orderId.'/cancel')->assertNotFound();

        $this->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/orders/'.$orderId.'/cancel')
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_wishlist_is_owner_scoped_and_idempotent(): void
    {
        $product = $this->makeProduct('Wishlist Widget', 1500);
        $buyer = User::factory()->buyer()->create();
        $token = $buyer->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/wishlist', ['product_id' => $product->public_id])
            ->assertCreated()->assertJsonPath('saved', true);
        $this->withToken($token)->postJson('/api/v1/wishlist', ['product_id' => $product->public_id])
            ->assertCreated();

        $this->withToken($token)->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonCount(1, 'data');

        $other = User::factory()->buyer()->create();
        $this->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken)
            ->getJson('/api/v1/wishlist')->assertOk()->assertJsonCount(0, 'data');

        $this->forgetGuards();
        $this->withToken($token)->deleteJson('/api/v1/wishlist/'.$product->public_id)
            ->assertOk()->assertJsonPath('saved', false);
        $this->withToken($token)->getJson('/api/v1/wishlist')
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_api_respects_accept_language(): void
    {
        $product = $this->makeProduct('Locale Widget', 2500);

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/v1/products/'.$product->public_id)
            ->assertOk();

        $this->assertSame('ar', app()->getLocale());
    }

    /**
     * The test app reuses one container across requests, so the auth
     * guard would keep the previous token's user; real requests start
     * fresh. Forget guards whenever a test switches tokens.
     */
    private function forgetGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function makeProduct(string $name, int $priceMinor, int $stock = 10): Product
    {
        $vendor = Vendor::factory()->create([
            'slug' => 'store-'.fake()->unique()->numberBetween(1000, 999999),
            'status' => VendorStatus::Active,
        ]);

        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'name' => $name,
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
        ]);
    }
}
