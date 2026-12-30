<?php

namespace Tests\Feature\Ordering;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Auth\Login;
use App\Livewire\Checkout\Checkout;
use App\Livewire\Orders\Show as BuyerOrderShow;
use App\Livewire\Storefront\AddToCart;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Vendor\Orders\Show as VendorOrderShow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CartCheckoutOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_update_and_remove_cart_items_in_session(): void
    {
        $product = $this->makeProduct(stock: 5);

        Livewire::test(AddToCart::class, ['product' => $product])
            ->set('quantity', 2)
            ->call('add')
            ->assertRedirect(route('cart.index'));

        $this->assertSame(2, app(CartService::class)->count());
        $this->assertDatabaseCount('carts', 0);

        Livewire::test(CartPage::class)
            ->assertSee($product->name)
            ->call('increment', $product->getKey())
            ->assertSee('3')
            ->call('decrement', $product->getKey())
            ->call('remove', $product->getKey())
            ->assertSee('Your cart is empty');

        $this->assertSame(0, app(CartService::class)->count());
    }

    public function test_cart_rejects_quantities_above_stock_and_unavailable_products(): void
    {
        $product = $this->makeProduct(stock: 2);
        $draft = $this->makeProduct(stock: 10, status: ProductStatus::Draft);

        Livewire::test(AddToCart::class, ['product' => $product])
            ->set('quantity', 3)
            ->call('add')
            ->assertHasErrors('cart');

        $this->assertSame(0, app(CartService::class)->count());

        Livewire::test(AddToCart::class, ['product' => $draft])
            ->call('add')
            ->assertHasErrors('cart');
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $buyer = User::factory()->buyer()->create([
            'email' => 'merge@example.test',
            'password' => Hash::make('correct-horse-battery'),
        ]);
        $first = $this->makeProduct(stock: 10);
        $second = $this->makeProduct(stock: 10);

        // Existing account cart holds one of the first product.
        $this->actingAs($buyer);
        app(CartService::class)->add($first, 1);
        auth()->logout();

        // As a guest the same shopper adds two more, plus another product.
        app(CartService::class)->add($first, 2);
        app(CartService::class)->add($second, 4);

        Livewire::test(Login::class)
            ->set('email', 'merge@example.test')
            ->set('password', 'correct-horse-battery')
            ->call('authenticate');

        $lines = app(CartService::class)->lines()->keyBy(fn ($line) => $line->product->getKey());

        $this->assertSame(3, $lines[$first->getKey()]->quantity);
        $this->assertSame(4, $lines[$second->getKey()]->quantity);
        $this->assertSame([], session()->get('cart.items', []));
    }

    public function test_checkout_splits_orders_per_vendor_and_decrements_stock(): void
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);

        $vendorA = $this->makeVendor('vendor-a');
        $vendorB = $this->makeVendor('vendor-b');
        $productA = $this->makeProduct(stock: 10, vendor: $vendorA, priceMinor: 1500);
        $productA2 = $this->makeProduct(stock: 10, vendor: $vendorA, priceMinor: 500);
        $productB = $this->makeProduct(stock: 3, vendor: $vendorB, priceMinor: 2000);

        $this->actingAs($buyer);
        $cart = app(CartService::class);
        $cart->add($productA, 2);
        $cart->add($productA2, 1);
        $cart->add($productB, 3);

        Livewire::test(Checkout::class)
            ->set('address_id', $address->getKey())
            ->set('payment_method', 'cash_on_delivery')
            ->call('placeOrder')
            ->assertRedirect(route('orders.index'));

        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(0, app(CartService::class)->count());

        $orderA = Order::query()->where('vendor_id', $vendorA->getKey())->firstOrFail();
        $orderB = Order::query()->where('vendor_id', $vendorB->getKey())->firstOrFail();

        $this->assertSame(3500, $orderA->total_minor);
        $this->assertSame(6000, $orderB->total_minor);
        $this->assertSame(OrderStatus::Pending, $orderA->status);
        $this->assertSame('cash_on_delivery', $orderA->payment_method->value);
        $this->assertSame($address->recipient_name, $orderA->recipient_name);
        $this->assertCount(2, $orderA->items);

        $item = $orderA->items->firstWhere('product_id', $productA->getKey());
        $this->assertSame($productA->name, $item->product_name);
        $this->assertSame(1500, $item->unit_price_minor);
        $this->assertSame(3000, $item->line_total_minor);

        $this->assertSame(8, $productA->fresh()->stock_quantity);
        $this->assertSame(9, $productA2->fresh()->stock_quantity);
        $this->assertSame(0, $productB->fresh()->stock_quantity);
    }

    public function test_checkout_with_new_address_saves_it_and_snapshots_it(): void
    {
        $buyer = User::factory()->buyer()->create();
        $product = $this->makeProduct(stock: 5);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 1);

        Livewire::test(Checkout::class)
            ->assertSet('use_new_address', true)
            ->set('recipient_name', 'Mona Buyer')
            ->set('phone', '+201111111111')
            ->set('address_line_1', '5 Nile Street')
            ->set('city', 'Cairo')
            ->set('country_code', 'eg')
            ->call('placeOrder');

        $this->assertDatabaseHas('addresses', [
            'user_id' => $buyer->getKey(),
            'recipient_name' => 'Mona Buyer',
            'city' => 'Cairo',
            'country_code' => 'EG',
            'is_default_shipping' => true,
        ]);

        $order = Order::query()->firstOrFail();
        $this->assertSame('Mona Buyer', $order->recipient_name);
        $this->assertSame('5 Nile Street', $order->address_line_1);

        // Editing the saved address later must not rewrite the order.
        $buyer->addresses()->firstOrFail()->update(['address_line_1' => '99 Changed Road']);
        $this->assertSame('5 Nile Street', $order->fresh()->address_line_1);
    }

    public function test_checkout_cannot_use_another_users_address(): void
    {
        $buyer = User::factory()->buyer()->create();
        $strangerAddress = Address::factory()->create();
        $product = $this->makeProduct(stock: 5);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 1);

        Livewire::test(Checkout::class)
            ->set('use_new_address', false)
            ->set('address_id', $strangerAddress->getKey())
            ->call('placeOrder')
            ->assertHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_oversell_is_prevented_and_rolls_back_everything(): void
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $scarce = $this->makeProduct(stock: 1);
        $plenty = $this->makeProduct(stock: 10);

        $this->actingAs($buyer);
        $cart = app(CartService::class);
        $cart->add($scarce, 1);
        $cart->add($plenty, 2);

        // Someone else buys the last unit before this checkout runs.
        $scarce->update(['stock_quantity' => 0]);

        try {
            app(PlaceOrderAction::class)->execute($buyer, $address);
            $this->fail('Expected checkout to fail on insufficient stock.');
        } catch (InsufficientStockException $exception) {
            $this->assertStringContainsString($scarce->name, $exception->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $plenty->fresh()->stock_quantity);
        $this->assertSame(3, app(CartService::class)->count());
    }

    public function test_buyer_can_cancel_pending_order_and_stock_is_restocked(): void
    {
        [$buyer, $order, $product] = $this->placeSingleOrder(stock: 4, quantity: 3);

        $this->assertSame(1, $product->fresh()->stock_quantity);

        $this->actingAs($buyer);

        Livewire::test(BuyerOrderShow::class, ['order' => $order])
            ->call('cancelOrder');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_buyer_cannot_cancel_a_shipped_order(): void
    {
        [$buyer, $order, $product] = $this->placeSingleOrder(stock: 4, quantity: 2);

        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Confirmed);
        app(UpdateOrderStatusAction::class)->execute($order->fresh(), OrderStatus::Shipped);

        $this->actingAs($buyer);

        Livewire::test(BuyerOrderShow::class, ['order' => $order->fresh()])
            ->call('cancelOrder')
            ->assertHasErrors('status');

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    public function test_order_status_transitions_follow_the_allowed_path(): void
    {
        [, $order] = $this->placeSingleOrder(stock: 5, quantity: 1);
        $action = app(UpdateOrderStatusAction::class);

        // Cannot skip straight to shipped or delivered.
        foreach ([OrderStatus::Shipped, OrderStatus::Delivered] as $illegal) {
            try {
                $action->execute($order->fresh(), $illegal);
                $this->fail("Expected {$illegal->value} to be rejected from pending.");
            } catch (ValidationException) {
                $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
            }
        }

        $order = $action->execute($order->fresh(), OrderStatus::Confirmed);
        $this->assertNotNull($order->confirmed_at);

        $order = $action->execute($order, OrderStatus::Shipped);
        $this->assertNotNull($order->shipped_at);

        $order = $action->execute($order, OrderStatus::Delivered);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame('paid', $order->payment_status);

        // Delivered is final.
        try {
            $action->execute($order, OrderStatus::Cancelled);
            $this->fail('Expected delivered order to reject cancellation.');
        } catch (ValidationException) {
            $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        }
    }

    public function test_buyer_only_sees_own_orders(): void
    {
        [$buyer, $order] = $this->placeSingleOrder(stock: 5, quantity: 1);
        $otherBuyer = User::factory()->buyer()->create();

        $this->actingAs($otherBuyer)
            ->get(route('orders.show', ['order' => $order->public_id]))
            ->assertNotFound();

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee($order->reference());

        $this->actingAs($buyer)
            ->get(route('orders.show', ['order' => $order->public_id]))
            ->assertOk()
            ->assertSee($order->reference());
    }

    public function test_vendor_only_sees_and_manages_own_orders(): void
    {
        [, $order] = $this->placeSingleOrder(stock: 5, quantity: 1);
        $vendor = $order->vendor;
        $owner = User::query()->findOrFail($vendor->created_by_user_id);

        $otherVendor = $this->makeVendor('other-store');
        $otherOwner = User::query()->findOrFail($otherVendor->created_by_user_id);

        $this->actingAs($otherOwner)
            ->get(route('vendor.orders.index', ['vendor' => $otherVendor->public_id]))
            ->assertOk()
            ->assertDontSee($order->reference());

        // Another vendor's workspace cannot open this order, and this
        // vendor's workspace is closed to the other owner entirely.
        $this->get(route('vendor.orders.show', [
            'vendor' => $otherVendor->public_id,
            'order' => $order->public_id,
        ]))->assertNotFound();

        $this->get(route('vendor.orders.show', [
            'vendor' => $vendor->public_id,
            'order' => $order->public_id,
        ]))->assertForbidden();

        $this->actingAs($owner)
            ->get(route('vendor.orders.index', ['vendor' => $vendor->public_id]))
            ->assertOk()
            ->assertSee($order->reference());

        Livewire::test(VendorOrderShow::class, ['vendor' => $vendor, 'order' => $order])
            ->call('updateStatus', OrderStatus::Confirmed->value);

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_guest_is_sent_to_login_for_checkout_and_orders(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('cart.index'))->assertOk();
    }

    /**
     * @return array{User, Order, Product}
     */
    private function placeSingleOrder(int $stock, int $quantity): array
    {
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $product = $this->makeProduct(stock: $stock);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, $quantity);

        $orders = app(PlaceOrderAction::class)->execute($buyer, $address);

        return [$buyer, $orders->first(), $product];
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
        int $stock,
        ?Vendor $vendor = null,
        int $priceMinor = 1000,
        ProductStatus $status = ProductStatus::Active,
    ): Product {
        return Product::factory()->create([
            'vendor_id' => ($vendor ?? $this->makeVendor('store-'.fake()->unique()->numberBetween(1000, 999999)))->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
            'status' => $status,
        ]);
    }
}
