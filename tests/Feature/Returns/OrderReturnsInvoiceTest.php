<?php

namespace Tests\Feature\Returns;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Returns\OrderReturnService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Returns\Enums\ReturnStatus;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Returns\Index as AdminReturns;
use App\Livewire\Orders\Show as BuyerOrderShow;
use App\Livewire\Vendor\Orders\Show as VendorOrderShow;
use App\Models\User;
use Database\Seeders\VendorAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReturnsInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_requests_a_return_only_on_a_delivered_own_order(): void
    {
        [$buyer, $order, $product] = $this->placeOrder(quantity: 3);
        $item = $order->items->firstOrFail();

        // Not delivered yet.
        try {
            app(OrderReturnService::class)->request($buyer, $order, 'Changed my mind', [$item->getKey() => 1]);
            $this->fail('A pending order accepted a return request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('return', $exception->errors());
        }

        $this->deliver($order);

        // Someone else's order.
        $stranger = User::factory()->buyer()->create();
        try {
            app(OrderReturnService::class)->request($stranger, $order->fresh(), 'Not mine', [$item->getKey() => 1]);
            $this->fail('A stranger requested a return.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('return', $exception->errors());
        }

        // More than was delivered.
        try {
            app(OrderReturnService::class)->request($buyer, $order->fresh(), 'Too many', [$item->getKey() => 4]);
            $this->fail('An over-quantity return was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('return', $exception->errors());
        }

        // The real request, through the buyer order page.
        $this->actingAs($buyer);
        Livewire::test(BuyerOrderShow::class, ['order' => $order])
            ->set('return_reason', 'Wrong size')
            ->set('return_quantities', [$item->getKey() => 2])
            ->call('requestReturn')
            ->assertHasNoErrors()
            ->assertSee('Requested');

        $return = OrderReturn::query()->firstOrFail();
        $this->assertSame(ReturnStatus::Requested, $return->status);
        $this->assertSame(2 * $item->unit_price_minor, $return->refund_amount_minor);
        $this->assertSame('pending', $return->refund_status);

        // Only one more can still be returned.
        $this->assertSame(
            [$item->getKey() => 1],
            app(OrderReturnService::class)->returnableQuantities($order->fresh(['items', 'returns.items'])),
        );
    }

    public function test_vendor_approves_receives_restocks_and_records_the_cash_refund(): void
    {
        [$buyer, $order, $product, $vendor, $owner] = $this->placeOrder(quantity: 2, stock: 5);
        $this->deliver($order);
        $this->assertSame(3, $product->fresh()->stock_quantity);

        $item = $order->items->firstOrFail();
        $return = app(OrderReturnService::class)->request($buyer, $order->fresh(), 'Damaged box', [$item->getKey() => 2]);

        $this->actingAs($owner);
        $component = Livewire::test(VendorOrderShow::class, ['vendor' => $vendor, 'order' => $order])
            ->assertSee('Damaged box')
            ->set('return_note', 'Send it back with the courier')
            ->call('approveReturn', $return->public_id)
            ->assertHasNoErrors();

        $this->assertSame(ReturnStatus::Approved, $return->fresh()->status);
        $this->assertSame('Send it back with the courier', $return->fresh()->vendor_note);

        // Refund cannot be marked before the parcel is back.
        try {
            app(OrderReturnService::class)->markRefunded($return->fresh(), 'Cash');
            $this->fail('Refund was marked before receipt.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('return', $exception->errors());
        }

        $component->call('markReturnReceived', $return->public_id)->assertHasNoErrors();

        $this->assertSame(ReturnStatus::Received, $return->fresh()->status);
        $this->assertSame('pending', $return->fresh()->refund_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);

        // Receiving twice does not restock twice.
        try {
            app(OrderReturnService::class)->markReceived($return->fresh());
            $this->fail('A received return was received again.');
        } catch (ValidationException) {
            $this->assertSame(5, $product->fresh()->stock_quantity);
        }

        // The manual refund needs a note.
        $component->set('refund_note', '')->call('markReturnRefunded', $return->public_id)
            ->assertHasErrors('refund_note');

        $component->set('refund_note', 'Cash handed back to the buyer')
            ->call('markReturnRefunded', $return->public_id)
            ->assertHasNoErrors();

        $return->refresh();
        $this->assertSame(ReturnStatus::Refunded, $return->status);
        $this->assertSame('paid', $return->refund_status);
        $this->assertSame('Cash handed back to the buyer', $return->refund_note);
        $this->assertNotNull($return->refunded_at);

        // The buyer was told along the way.
        $this->assertGreaterThanOrEqual(3, $buyer->notifications()->count());
    }

    public function test_rejected_return_frees_quantities_and_owes_no_refund(): void
    {
        [$buyer, $order] = $this->placeOrder(quantity: 1);
        $this->deliver($order);
        $item = $order->items->firstOrFail();

        $return = app(OrderReturnService::class)->request($buyer, $order->fresh(), 'Changed my mind', [$item->getKey() => 1]);
        app(OrderReturnService::class)->reject($return, 'Used items cannot be returned');

        $return->refresh();
        $this->assertSame(ReturnStatus::Rejected, $return->status);
        $this->assertSame('not_due', $return->refund_status);

        $this->assertSame(
            [$item->getKey() => 1],
            app(OrderReturnService::class)->returnableQuantities($order->fresh(['items', 'returns.items'])),
        );
    }

    public function test_admin_sees_returns_oversight_and_others_do_not(): void
    {
        [$buyer, $order] = $this->placeOrder(quantity: 1);
        $this->deliver($order);
        $item = $order->items->firstOrFail();
        app(OrderReturnService::class)->request($buyer, $order->fresh(), 'Arrived broken', [$item->getKey() => 1]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Livewire::test(AdminReturns::class)
            ->assertSee('Arrived broken')
            ->assertSee($buyer->name)
            ->set('status', 'requested')
            ->assertSee('Arrived broken')
            ->set('status', 'refunded')
            ->assertDontSee('Arrived broken');

        $this->get(route('admin.returns.index'))->assertOk();

        $this->actingAs($buyer);
        $this->get(route('admin.returns.index'))->assertForbidden();
    }

    public function test_invoice_is_printable_for_buyer_vendor_and_admin_only(): void
    {
        [$buyer, $order, $product, $vendor, $owner] = $this->placeOrder(quantity: 1);
        $admin = User::factory()->admin()->create();
        $stranger = User::factory()->buyer()->create();
        $url = route('orders.invoice', ['order' => $order->public_id]);

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($buyer)->get($url)
            ->assertOk()
            ->assertSee('Invoice '.$order->reference())
            ->assertSee($product->name)
            ->assertSee('Print invoice')
            ->assertSee('@media print', false);

        $this->actingAs($owner)->get($url)->assertOk()->assertSee($order->recipient_name);
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($stranger)->get($url)->assertNotFound();
    }

    /**
     * @return array{User, Order, Product, Vendor, User}
     */
    private function placeOrder(int $quantity, int $stock = 10): array
    {
        $this->seed(VendorAccessSeeder::class);
        $owner = User::factory()->seller()->create();
        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(name: 'Return Store', slug: 'return-store-'.fake()->unique()->numberBetween(1000, 999999), defaultCurrency: 'EGP'),
        );
        $vendor->update(['status' => VendorStatus::Active]);

        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => 4000,
            'currency' => 'EGP',
            'stock_quantity' => $stock,
        ]);

        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, $quantity);
        $order = app(PlaceOrderAction::class)->execute($buyer, $address)->first();

        return [$buyer, $order->fresh(['items', 'vendor']), $product, $vendor->fresh(), $owner];
    }

    private function deliver(Order $order): void
    {
        $action = app(UpdateOrderStatusAction::class);
        $action->execute($order, OrderStatus::Confirmed);
        $action->execute($order->fresh(), OrderStatus::Shipped);
        $action->execute($order->fresh(), OrderStatus::Delivered);
    }
}
