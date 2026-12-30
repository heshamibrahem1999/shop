<?php

namespace Tests\Feature\Notifications;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Support\Tenancy\VendorPermissionContext;
use Database\Seeders\VendorAccessSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_order_notifies_only_team_members_with_orders_roles(): void
    {
        Notification::fake();
        $this->seed(VendorAccessSeeder::class);

        [$vendor, $owner] = $this->makeVendorWithOwner('notify-store');
        $fulfillment = $this->addMember($vendor, 'fulfillment_staff');
        $catalog = $this->addMember($vendor, 'catalog_manager');
        $suspended = $this->addMember($vendor, 'fulfillment_staff', VendorMembershipStatus::Suspended);

        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $product = $this->makeProduct($vendor);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 1);
        app(PlaceOrderAction::class)->execute($buyer, $address);

        Notification::assertSentTo($owner, NewOrderNotification::class);
        Notification::assertSentTo($fulfillment, NewOrderNotification::class);
        Notification::assertNotSentTo($catalog, NewOrderNotification::class);
        Notification::assertNotSentTo($suspended, NewOrderNotification::class);
        Notification::assertNotSentTo($buyer, NewOrderNotification::class);
    }

    public function test_status_changes_notify_the_buyer_by_database_and_mail(): void
    {
        [$vendor] = $this->makeVendorWithOwner('status-store');
        $buyer = User::factory()->buyer()->create();
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $product = $this->makeProduct($vendor);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 1);
        $order = app(PlaceOrderAction::class)->execute($buyer, $address)->first();

        $this->assertSame(0, $buyer->notifications()->count());

        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Confirmed);

        $notification = $buyer->notifications()->firstOrFail();
        $this->assertSame(OrderStatusChangedNotification::class, $notification->type);
        $this->assertSame('confirmed', $notification->data['status']);
        $this->assertNull($notification->read_at);

        // The notification is queue-ready and uses both channels.
        $instance = OrderStatusChangedNotification::forOrder($order->fresh(['vendor']));
        $this->assertInstanceOf(ShouldQueue::class, $instance);
        $this->assertSame(['database', 'mail'], $instance->via($buyer));
        $this->assertStringContainsString($order->reference(), $instance->toMail($buyer)->subject);
    }

    public function test_notification_list_marks_read_and_stays_private(): void
    {
        $buyer = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();

        [$vendor] = $this->makeVendorWithOwner('list-store');
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);
        $product = $this->makeProduct($vendor);

        $this->actingAs($buyer);
        app(CartService::class)->add($product, 1);
        $order = app(PlaceOrderAction::class)->execute($buyer, $address)->first();
        app(UpdateOrderStatusAction::class)->execute($order, OrderStatus::Confirmed);
        app(UpdateOrderStatusAction::class)->execute($order->fresh(), OrderStatus::Shipped);

        $this->assertSame(2, $buyer->unreadNotifications()->count());

        // Another account cannot see or clear these.
        $this->actingAs($other);
        Livewire::test(NotificationsIndex::class)
            ->assertSee('No notifications yet')
            ->call('markAllRead');
        $this->assertSame(2, $buyer->fresh()->unreadNotifications()->count());

        $this->actingAs($buyer);
        $first = $buyer->unreadNotifications()->firstOrFail();

        Livewire::test(NotificationsIndex::class)
            ->assertSee($order->reference())
            ->call('markRead', $first->id);
        $this->assertSame(1, $buyer->fresh()->unreadNotifications()->count());

        Livewire::test(NotificationsIndex::class)->call('markAllRead');
        $this->assertSame(0, $buyer->fresh()->unreadNotifications()->count());

        $this->get(route('notifications.index'))->assertOk()->assertSee('Notifications');
    }

    /**
     * @return array{Vendor, User}
     */
    private function makeVendorWithOwner(string $slug): array
    {
        $this->seed(VendorAccessSeeder::class);
        $owner = User::factory()->seller()->create();

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(name: ucfirst(str_replace('-', ' ', $slug)), slug: $slug, defaultCurrency: 'EGP'),
        );
        $vendor->update(['status' => VendorStatus::Active]);

        return [$vendor->fresh(), $owner];
    }

    private function addMember(
        Vendor $vendor,
        string $role,
        VendorMembershipStatus $status = VendorMembershipStatus::Active,
    ): User {
        $member = User::factory()->seller()->create();

        $vendor->memberships()->create([
            'user_id' => $member->getKey(),
            'status' => $status,
            'joined_at' => now(),
        ]);

        app(VendorPermissionContext::class)->run($vendor->getKey(), $member, function () use ($member, $role): void {
            $member->assignRole(Role::findOrCreate($role, 'web'));
        });

        return $member;
    }

    private function makeProduct(Vendor $vendor): Product
    {
        return Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => 2500,
            'currency' => 'EGP',
            'stock_quantity' => 10,
        ]);
    }
}
