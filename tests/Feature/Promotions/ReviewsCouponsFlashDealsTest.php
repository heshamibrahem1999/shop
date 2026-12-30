<?php

namespace Tests\Feature\Promotions;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Promotions\Models\CouponUsage;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Coupons\CouponForm;
use App\Livewire\Admin\Coupons\Index as AdminCoupons;
use App\Livewire\Admin\Reviews\Index as AdminReviews;
use App\Livewire\Checkout\Checkout;
use App\Livewire\Storefront\ProductReviews;
use App\Livewire\Vendor\Products\ProductForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ReviewsCouponsFlashDealsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_buyers_with_a_delivered_order_can_review_and_it_stays_one_per_buyer(): void
    {
        $vendor = $this->makeVendor('review-store');
        $product = $this->makeProduct($vendor, priceMinor: 10000, currency: 'EGP');

        $stranger = User::factory()->buyer()->create();
        Livewire::actingAs($stranger)
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 5)
            ->set('body', 'Never bought it but love it.')
            ->call('submit')
            ->assertHasErrors('review');
        $this->assertDatabaseCount('product_reviews', 0);

        $waiting = User::factory()->buyer()->create();
        $this->makeOrder($waiting, $vendor, $product, OrderStatus::Shipped);
        Livewire::actingAs($waiting)
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 4)
            ->set('body', 'Still in transit.')
            ->call('submit')
            ->assertHasErrors('review');
        $this->assertDatabaseCount('product_reviews', 0);

        $buyer = User::factory()->buyer()->create();
        $this->makeOrder($buyer, $vendor, $product, OrderStatus::Delivered);

        Livewire::actingAs($buyer)
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 5)
            ->set('title', 'Excellent')
            ->set('body', 'Arrived fast and works perfectly.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('product_reviews', 1);

        // Submitting again edits the same review instead of duplicating.
        Livewire::actingAs($buyer)
            ->test(ProductReviews::class, ['product' => $product])
            ->assertSet('rating', 5)
            ->set('rating', 3)
            ->set('body', 'Good, but the battery could be better.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('product_reviews', 1);
        $review = ProductReview::query()->firstOrFail();
        $this->assertSame(3, $review->rating);
        $this->assertSame('Good, but the battery could be better.', $review->body);
    }

    public function test_rating_aggregation_ignores_hidden_reviews_and_shows_on_pages(): void
    {
        $vendor = $this->makeVendor('rated-store');
        $product = $this->makeProduct($vendor, priceMinor: 10000, currency: 'EGP', name: 'Rated Gadget');

        ProductReview::factory()->create(['product_id' => $product->getKey(), 'rating' => 5, 'body' => 'Superb quality.']);
        ProductReview::factory()->create(['product_id' => $product->getKey(), 'rating' => 3, 'body' => 'Decent enough.']);
        ProductReview::factory()->hidden()->create(['product_id' => $product->getKey(), 'rating' => 1, 'body' => 'Abusive spam text.']);

        $this->assertSame(4.0, $product->fresh()->averageRating());
        $this->assertSame(2, $product->fresh()->reviewsCount());

        $this->get(route('products.show', ['vendorSlug' => $vendor->slug, 'productSlug' => $product->slug]))
            ->assertOk()
            ->assertSee('Customer reviews')
            ->assertSee('Superb quality.')
            ->assertDontSee('Abusive spam text.')
            ->assertSee('4.0');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('★ 4.0 (2)');
    }

    public function test_vendor_sees_own_reviews_and_admin_can_hide_and_delete(): void
    {
        $owner = User::factory()->seller()->create();
        $vendor = $this->makeVendor('moderated-store', $owner);
        $product = $this->makeProduct($vendor, priceMinor: 10000, currency: 'EGP');
        $review = ProductReview::factory()->create([
            'product_id' => $product->getKey(),
            'rating' => 1,
            'body' => 'Rude and abusive wording.',
        ]);

        $this->actingAs($owner)
            ->get(route('vendor.reviews.index', ['vendor' => $vendor->public_id]))
            ->assertOk()
            ->assertSee('Rude and abusive wording.');

        $admin = User::factory()->admin()->create();
        $component = Livewire::actingAs($admin)
            ->test(AdminReviews::class)
            ->call('hide', $review->public_id);
        $this->assertTrue($review->fresh()->is_hidden);
        $this->assertNull($product->fresh()->averageRating());

        $component->call('unhide', $review->public_id);
        $this->assertFalse($review->fresh()->is_hidden);

        $component->call('delete', $review->public_id);
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_percent_coupon_discount_is_allocated_across_split_vendor_orders(): void
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $vendorA = $this->makeVendor('coupon-a');
        $vendorB = $this->makeVendor('coupon-b');
        $productA = $this->makeProduct($vendorA, priceMinor: 30000, currency: 'EGP');
        $productB = $this->makeProduct($vendorB, priceMinor: 10001, currency: 'EGP');

        Coupon::factory()->create([
            'code' => 'SAVE10',
            'type' => CouponType::Percent,
            'percent_off' => 10,
            'currency' => 'EGP',
        ]);

        $this->actingAs($buyer);
        app(CartService::class)->add($productA, 1);
        app(CartService::class)->add($productB, 1);

        Livewire::test(Checkout::class)
            ->set('address_id', $address->getKey())
            ->set('coupon_code', 'save10')
            ->call('applyCoupon')
            ->assertSet('applied_coupon_code', 'SAVE10')
            ->assertSee('SAVE10 applied')
            ->call('placeOrder')
            ->assertRedirect(route('orders.index'));

        // 10% of 40001 = 4000, shared 3000 / 1000 by subtotal.
        $orderA = Order::query()->where('vendor_id', $vendorA->getKey())->firstOrFail();
        $orderB = Order::query()->where('vendor_id', $vendorB->getKey())->firstOrFail();
        $this->assertSame(3000, $orderA->discount_minor);
        $this->assertSame(27000, $orderA->total_minor);
        $this->assertSame('SAVE10', $orderA->coupon_code);
        $this->assertSame(1000, $orderB->discount_minor);
        $this->assertSame(9001, $orderB->total_minor);

        $usage = CouponUsage::query()->firstOrFail();
        $this->assertSame(4000, $usage->discount_minor);
        $this->assertSame($buyer->getKey(), $usage->user_id);
    }

    public function test_fixed_coupon_min_subtotal_expiry_and_limits_are_enforced(): void
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $vendor = $this->makeVendor('fixed-store');
        $product = $this->makeProduct($vendor, priceMinor: 12000, currency: 'EGP');

        $place = function (string $code) use ($buyer, $address, $product): void {
            $this->actingAs($buyer);
            app(CartService::class)->clear();
            app(CartService::class)->add($product, 1);
            app(PlaceOrderAction::class)->execute($buyer, $address, couponCode: $code);
        };

        Coupon::factory()->fixed(5000)->create([
            'code' => 'FLAT50',
            'currency' => 'EGP',
            'min_subtotal_minor' => 20000,
        ]);
        try {
            $place('FLAT50');
            $this->fail('Minimum subtotal should reject the coupon.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock_quantity);

        Coupon::factory()->expired()->create(['code' => 'OLD10', 'currency' => 'EGP']);
        try {
            $place('OLD10');
            $this->fail('Expired coupon should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('expired', $exception->errors()['coupon_code'][0]);
        }

        Coupon::factory()->inactive()->create(['code' => 'OFF10', 'currency' => 'EGP']);
        try {
            $place('OFF10');
            $this->fail('Inactive coupon should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('no longer active', $exception->errors()['coupon_code'][0]);
        }

        // Wrong currency: the cart has no USD order group.
        Coupon::factory()->create(['code' => 'DOLLAR10', 'currency' => 'USD']);
        try {
            $place('DOLLAR10');
            $this->fail('Wrong-currency coupon should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('USD', $exception->errors()['coupon_code'][0]);
        }

        Coupon::factory()->fixed(2000)->create([
            'code' => 'ONCE20',
            'currency' => 'EGP',
            'max_uses' => 1,
            'per_user_limit' => 1,
        ]);
        $place('ONCE20');
        $order = Order::query()->firstOrFail();
        $this->assertSame(2000, $order->discount_minor);
        $this->assertSame(10000, $order->total_minor);

        try {
            $place('ONCE20');
            $this->fail('Second use should hit the usage limit.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }
        $this->assertDatabaseCount('coupon_usages', 1);
    }

    public function test_admin_can_manage_coupons(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CouponForm::class)
            ->set('code', 'welcome15')
            ->set('type', 'percent')
            ->set('percent_off', 15)
            ->set('currency', 'USD')
            ->set('per_user_limit', 2)
            ->call('save')
            ->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->where('code', 'WELCOME15')->firstOrFail();
        $this->assertSame(15, $coupon->percent_off);

        Livewire::actingAs($admin)
            ->test(AdminCoupons::class)
            ->assertSee('WELCOME15')
            ->call('toggleActive', $coupon->public_id);
        $this->assertFalse($coupon->fresh()->is_active);

        // A used coupon cannot be deleted; an unused one can.
        CouponUsage::query()->create([
            'coupon_id' => $coupon->getKey(),
            'user_id' => $admin->getKey(),
            'discount_minor' => 100,
            'currency' => 'USD',
        ]);
        Livewire::actingAs($admin)
            ->test(AdminCoupons::class)
            ->call('delete', $coupon->public_id)
            ->assertHasErrors('coupon');

        $unused = Coupon::factory()->create(['code' => 'UNUSED5']);
        Livewire::actingAs($admin)
            ->test(AdminCoupons::class)
            ->call('delete', $unused->public_id);
        $this->assertDatabaseMissing('coupons', ['code' => 'UNUSED5']);
    }

    public function test_flash_deal_price_applies_everywhere_while_active_and_reverts_after_expiry(): void
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $vendor = $this->makeVendor('flash-store');
        $product = $this->makeProduct($vendor, priceMinor: 10000, currency: 'EGP', name: 'Flash Gadget');
        $product->forceFill([
            'deal_price_minor' => 6000,
            'deal_starts_at' => now()->subHour(),
            'deal_ends_at' => now()->addHours(5),
        ])->save();

        $this->assertTrue($product->fresh()->isFlashDealActive());
        $this->assertSame(6000, $product->fresh()->effectivePriceMinor());
        $this->assertSame(40, $product->fresh()->discountPercentage());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Flash Gadget')
            ->assertSee('Ends in');

        $this->get(route('products.index', ['deals' => 1]))
            ->assertOk()
            ->assertSee('Flash Gadget');

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 2);
        $this->assertSame(['EGP' => 12000], app(CartService::class)->totalsByCurrency());

        $orders = app(PlaceOrderAction::class)->execute($buyer, $address);
        $this->assertSame(12000, $orders->first()->total_minor);
        $this->assertSame(6000, $orders->first()->items->first()->unit_price_minor);

        // Once the window closes the regular price returns everywhere,
        // with no job or manual cleanup involved.
        $product->forceFill([
            'deal_starts_at' => now()->subDays(2),
            'deal_ends_at' => now()->subHour(),
        ])->save();

        $this->assertFalse($product->fresh()->isFlashDealActive());
        $this->assertSame(10000, $product->fresh()->effectivePriceMinor());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('No flash deals are running right now');

        app(CartService::class)->add($product, 1);
        $this->assertSame(['EGP' => 10000], app(CartService::class)->totalsByCurrency());

        // A deal that has not started yet does not discount either.
        $product->forceFill([
            'deal_starts_at' => now()->addHour(),
            'deal_ends_at' => now()->addDay(),
        ])->save();
        $this->assertSame(10000, $product->fresh()->effectivePriceMinor());
    }

    public function test_vendor_can_schedule_a_flash_deal_from_the_product_form(): void
    {
        $owner = User::factory()->seller()->create();
        $vendor = $this->makeVendor('deal-form-store', $owner);
        $category = Category::factory()->create();

        Livewire::actingAs($owner)
            ->test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Deal Product')
            ->set('slug', 'deal-product')
            ->set('category_id', $category->getKey())
            ->set('price', '100.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 5)
            ->set('status', 'active')
            ->set('deal_price', '120.00')
            ->set('deal_starts_at', now()->format('Y-m-d\TH:i'))
            ->set('deal_ends_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasErrors('deal_price');

        Livewire::actingAs($owner)
            ->test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Deal Product')
            ->set('slug', 'deal-product')
            ->set('category_id', $category->getKey())
            ->set('price', '100.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 5)
            ->set('status', 'active')
            ->set('deal_price', '70.00')
            ->set('deal_starts_at', now()->subHour()->format('Y-m-d\TH:i'))
            ->set('deal_ends_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('slug', 'deal-product')->firstOrFail();
        $this->assertSame(7000, $product->deal_price_minor);
        $this->assertTrue($product->isFlashDealActive());
        $this->assertSame(7000, $product->effectivePriceMinor());
    }

    private function makeVendor(string $slug, ?User $owner = null): Vendor
    {
        $vendor = Vendor::factory()->create([
            'slug' => $slug,
            'status' => VendorStatus::Active,
            'default_currency' => 'EGP',
            'created_by_user_id' => $owner?->getKey(),
        ]);

        if ($owner !== null) {
            $vendor->memberships()->create([
                'user_id' => $owner->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($vendor->getKey());
            $owner->assignRole(Role::findOrCreate('vendor_owner', 'web'));
            $registrar->setPermissionsTeamId(null);
        }

        return $vendor;
    }

    private function makeProduct(
        Vendor $vendor,
        int $priceMinor,
        string $currency,
        string $name = 'Test Product',
    ): Product {
        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.uniqid(),
            'price_minor' => $priceMinor,
            'currency' => $currency,
            'stock_quantity' => 10,
            'status' => ProductStatus::Active,
        ]);
    }

    private function makeOrder(User $buyer, Vendor $vendor, Product $product, OrderStatus $status): Order
    {
        $order = Order::factory()->create([
            'user_id' => $buyer->getKey(),
            'vendor_id' => $vendor->getKey(),
            'status' => $status,
            'currency' => $product->currency,
            'subtotal_minor' => $product->price_minor,
            'total_minor' => $product->price_minor,
        ]);

        $order->items()->create([
            'product_id' => $product->getKey(),
            'product_name' => $product->name,
            'unit_price_minor' => $product->price_minor,
            'quantity' => 1,
            'line_total_minor' => $product->price_minor,
        ]);

        return $order;
    }
}
