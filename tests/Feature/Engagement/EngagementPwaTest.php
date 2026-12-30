<?php

namespace Tests\Feature\Engagement;

use App\Application\Ordering\CartService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Application\Storefront\WishlistService;
use App\Domain\Analytics\Models\SearchLog;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Models\Cart;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Storefront\Models\ProductQuestion;
use App\Livewire\Admin\Questions\Index as AdminQuestions;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Storefront\ProductQuestions;
use App\Models\User;
use App\Notifications\AbandonedCartNotification;
use App\Notifications\PriceDropNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EngagementPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_abandoned_cart_reminder_eligibility_and_idempotence(): void
    {
        Notification::fake();
        $product = $this->makeProduct();

        $idle = User::factory()->buyer()->create();
        $this->actingAs($idle);
        app(CartService::class)->add($product, 2);
        $this->ageCart($idle, hours: 25);

        $fresh = User::factory()->buyer()->create();
        $this->actingAs($fresh);
        app(CartService::class)->add($product, 1);
        $this->ageCart($fresh, hours: 2);

        $optedOut = User::factory()->buyer()->create(['cart_reminders_opt_out' => true]);
        $this->actingAs($optedOut);
        app(CartService::class)->add($product, 1);
        $this->ageCart($optedOut, hours: 48);

        $empty = User::factory()->buyer()->create();
        Cart::query()->create(['user_id' => $empty->getKey()]);
        $this->ageCart($empty, hours: 48);

        $this->artisan('shop:send-cart-reminders')->assertSuccessful();

        Notification::assertSentToTimes($idle, AbandonedCartNotification::class, 1);
        Notification::assertNotSentTo($fresh, AbandonedCartNotification::class);
        Notification::assertNotSentTo($optedOut, AbandonedCartNotification::class);
        Notification::assertNotSentTo($empty, AbandonedCartNotification::class);

        // Running again does not re-remind about the same cart state.
        $this->artisan('shop:send-cart-reminders')->assertSuccessful();
        Notification::assertSentToTimes($idle, AbandonedCartNotification::class, 1);

        // Changing the cart and leaving it idle again earns a new one.
        $this->actingAs($idle);
        app(CartService::class)->add($product, 1);
        $this->ageCart($idle, hours: 25);
        $this->artisan('shop:send-cart-reminders')->assertSuccessful();
        Notification::assertSentToTimes($idle, AbandonedCartNotification::class, 2);
    }

    public function test_cart_reminder_opt_out_toggle(): void
    {
        $buyer = User::factory()->buyer()->create();
        $this->actingAs($buyer);

        Livewire::test(NotificationsIndex::class)
            ->assertSee('Cart reminders')
            ->call('toggleCartReminders')
            ->assertSee('are off.');

        $this->assertTrue($buyer->fresh()->cart_reminders_opt_out);
    }

    public function test_product_questions_flow_and_moderation(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->buyer()->create();
        $owner = $product->vendor->createdBy;
        $otherSeller = User::factory()->seller()->create();

        $this->actingAs($buyer);
        Livewire::test(ProductQuestions::class, ['product' => $product])
            ->set('question', 'Does this come with a warranty?')
            ->call('ask')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('product_questions', 1);
        Livewire::test(ProductQuestions::class, ['product' => $product])
            ->assertSee('Does this come with a warranty?')
            ->assertSee('Waiting for the store to answer.');

        $question = ProductQuestion::query()->first();
        $this->assertNotNull($question);

        // Another store's owner cannot answer.
        $this->actingAs($otherSeller);
        Livewire::test(ProductQuestions::class, ['product' => $product])
            ->set('answers.'.$question->getKey(), 'Nope')
            ->call('answer', $question->getKey())
            ->assertForbidden();

        // The store owner answers; it shows publicly.
        $this->actingAs($owner);
        Livewire::test(ProductQuestions::class, ['product' => $product])
            ->set('answers.'.$question->getKey(), 'Yes, one year.')
            ->call('answer', $question->getKey())
            ->assertSee('Yes, one year.');

        $this->assertSame('Yes, one year.', $question->fresh()->answer);

        // Admin hides it; it leaves the product page.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Livewire::test(AdminQuestions::class)
            ->assertSee('Does this come with a warranty?')
            ->call('toggleHidden', $question->getKey());

        $this->assertTrue($question->fresh()->is_hidden);

        $this->actingAs($buyer);
        Livewire::test(ProductQuestions::class, ['product' => $product])
            ->assertDontSee('Does this come with a warranty?');

        // Non-admins cannot reach moderation.
        $this->get(route('admin.questions.index'))->assertForbidden();
    }

    public function test_search_logging_and_analytics(): void
    {
        $product = $this->makeProduct(name: 'Wireless Headphones');
        $buyer = User::factory()->buyer()->create();

        $this->get(route('products.index', ['q' => 'Headphones']))->assertOk();
        $this->actingAs($buyer)
            ->get(route('products.index', ['q' => 'nonexistent-thing']))
            ->assertOk();
        $this->get(route('products.index'))->assertOk();

        $this->assertSame(2, SearchLog::query()->count());
        $this->assertDatabaseHas('search_logs', [
            'term' => 'headphones', 'results_count' => 1, 'user_id' => null,
        ]);
        $this->assertDatabaseHas('search_logs', [
            'term' => 'nonexistent-thing', 'results_count' => 0,
            'user_id' => $buyer->getKey(),
        ]);

        // Analytics is admin-only.
        $this->get(route('admin.search-analytics.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.search-analytics.index'))
            ->assertOk()
            ->assertSee('headphones')
            ->assertSee('nonexistent-thing');
    }

    public function test_pwa_manifest_service_worker_and_offline_page(): void
    {
        $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', '/')
            ->assertJsonPath('icons.0.sizes', '192x192')
            ->assertJsonPath('icons.2.purpose', 'maskable');

        $worker = $this->get(route('pwa.service-worker'))->assertOk();
        $worker->assertSee('/offline', false);
        $this->assertStringContainsString(
            'application/javascript',
            $worker->headers->get('Content-Type'),
        );

        $this->get(route('pwa.offline'))
            ->assertOk()
            ->assertSee('You are offline');

        // Pages advertise the manifest and keep security headers.
        $home = $this->get('/')->assertOk();
        $home->assertSee('rel="manifest"', false);
        $home->assertSee('apple-touch-icon', false);
        $csp = $home->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("worker-src 'self'", $csp);
        $this->assertStringContainsString("manifest-src 'self'", $csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
    }

    public function test_wishlist_price_drop_alerts_once_per_drop(): void
    {
        Notification::fake();
        $product = $this->makeProduct(priceMinor: 10000);
        $buyer = User::factory()->buyer()->create();

        app(WishlistService::class)->toggle($buyer, $product);
        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $buyer->getKey(),
            'price_at_add_minor' => 10000,
        ]);

        // No change, no alert. A rise, no alert.
        $product->forceFill(['description' => 'Updated'])->save();
        $product->forceFill(['price_minor' => 11000])->save();
        Notification::assertNotSentTo($buyer, PriceDropNotification::class);

        // A drop below the saved price alerts once.
        $product->forceFill(['price_minor' => 9000])->save();
        Notification::assertSentToTimes($buyer, PriceDropNotification::class, 1);
        $this->assertDatabaseHas('wishlist_items', ['price_at_add_minor' => 9000]);

        // Saving again at the same price does not re-alert; a
        // further drop does.
        $product->forceFill(['description' => 'Again'])->save();
        Notification::assertSentToTimes($buyer, PriceDropNotification::class, 1);
        $product->forceFill(['price_minor' => 8000])->save();
        Notification::assertSentToTimes($buyer, PriceDropNotification::class, 2);

        // A flash deal starting also counts as a drop.
        $product->forceFill([
            'deal_price_minor' => 6000,
            'deal_starts_at' => now()->subMinute(),
            'deal_ends_at' => now()->addDay(),
        ])->save();
        Notification::assertSentToTimes($buyer, PriceDropNotification::class, 3);
    }

    private function ageCart(User $user, int $hours): void
    {
        $cart = Cart::query()->where('user_id', $user->getKey())->firstOrFail();

        // Direct table update so Eloquent does not re-touch
        // updated_at; a reminder sent before the last change ages too.
        \Illuminate\Support\Facades\DB::table('carts')
            ->where('id', $cart->getKey())
            ->update([
                'updated_at' => now()->subHours($hours),
                'reminder_sent_at' => $cart->reminder_sent_at === null
                    ? null
                    : now()->subHours($hours + 1),
            ]);
    }

    private function makeProduct(?string $name = null, int $priceMinor = 5000): Product
    {
        $owner = User::factory()->seller()->create();
        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(
                name: 'Store '.fake()->unique()->numberBetween(1000, 999999),
                slug: 'store-'.fake()->unique()->numberBetween(1000, 999999),
                defaultCurrency: 'EGP',
            ),
        );
        $vendor->update(['status' => VendorStatus::Active]);

        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'name' => $name ?? 'Product '.fake()->unique()->numberBetween(1000, 999999),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => 20,
        ])->fresh(['vendor', 'category']);
    }
}
