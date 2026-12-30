<?php

namespace Tests\Feature\Payouts;

use App\Application\Loyalty\LoyaltyService;
use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Application\Payouts\PayoutService;
use App\Application\Returns\OrderReturnService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\GiftCards\Models\GiftCard;
use App\Domain\Identity\Models\Address;
use App\Domain\Loyalty\Models\LoyaltyPointEntry;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Payouts\Models\PayoutRequest;
use App\Domain\Payouts\Models\VendorLedgerEntry;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\GiftCards\Index as AdminGiftCards;
use App\Livewire\Admin\Payouts\Index as AdminPayouts;
use App\Livewire\Vendor\Payouts\Index as VendorPayouts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class PayoutsLoyaltyGiftCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivered_order_credits_earnings_minus_commission(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 12.5);
        $order = $this->placeAndDeliver($vendor, priceMinor: 10000, quantity: 2);

        $payouts = app(PayoutService::class);
        // Base 20000, commission 12.5% = 2500.
        $this->assertSame(17500, $payouts->balance($vendor, 'EGP'));
        $this->assertDatabaseHas('vendor_ledger_entries', [
            'vendor_id' => $vendor->getKey(), 'type' => 'earning', 'amount_minor' => 20000,
        ]);
        $this->assertDatabaseHas('vendor_ledger_entries', [
            'vendor_id' => $vendor->getKey(), 'type' => 'commission', 'amount_minor' => -2500,
        ]);

        // Recording twice does not double-credit.
        $payouts->recordDelivered($order);
        $this->assertSame(17500, $payouts->balance($vendor, 'EGP'));

        // Ledger entries are immutable.
        $entry = VendorLedgerEntry::query()->first();
        $this->expectException(LogicException::class);
        $entry->forceFill(['amount_minor' => 1])->save();
    }

    public function test_coupon_reduces_earnings_but_loyalty_and_gift_card_do_not(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $buyer = User::factory()->buyer()->create();
        $this->givePoints($buyer, 500);
        Coupon::factory()->create([
            'code' => 'SAVE10', 'type' => 'percent', 'percent_off' => 10,
            'currency' => 'EGP', 'is_active' => true,
        ]);
        GiftCard::query()->create([
            'code' => 'GIFT1', 'currency' => 'EGP',
            'initial_balance_minor' => 3000, 'balance_minor' => 3000, 'is_active' => true,
        ]);

        $order = $this->placeOrder($vendor, $buyer, priceMinor: 10000, quantity: 1,
            couponCode: 'SAVE10', loyaltyPoints: 100, giftCardCode: 'GIFT1');

        // Subtotal 10000 - coupon 1000 - points 1000 (100 x 10) - gift 3000.
        $this->assertSame(1000, $order->discount_minor);
        $this->assertSame(1000, $order->loyalty_discount_minor);
        $this->assertSame(3000, $order->gift_card_discount_minor);
        $this->assertSame(5000, $order->total_minor);

        $this->deliver($order);

        // Earnings base is subtotal minus coupon only: 9000 - 10%.
        $this->assertSame(8100, app(PayoutService::class)->balance($vendor, 'EGP'));
    }

    public function test_payout_request_flow_and_available_balance(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $this->placeAndDeliver($vendor, priceMinor: 10000, quantity: 1);
        $owner = $vendor->createdBy;
        $admin = User::factory()->admin()->create();
        $payouts = app(PayoutService::class);

        $this->assertSame(9000, $payouts->availableBalance($vendor, 'EGP'));

        // More than available is refused.
        try {
            $payouts->requestPayout($vendor, $owner, 'EGP', 9001);
            $this->fail('Over-balance payout should fail.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $request = $payouts->requestPayout($vendor, $owner, 'EGP', 4000);
        $this->assertSame(5000, $payouts->availableBalance($vendor, 'EGP'));
        $this->assertSame(9000, $payouts->balance($vendor, 'EGP'));

        // Cannot mark paid before approval.
        try {
            $payouts->markPaid($request, $admin);
            $this->fail('Paying a pending request should fail.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $payouts->approve($request, $admin);
        $payouts->markPaid($request, $admin);

        $this->assertSame('paid', $request->fresh()->status);
        $this->assertSame(5000, $payouts->balance($vendor, 'EGP'));
        $this->assertDatabaseHas('vendor_ledger_entries', [
            'type' => 'payout', 'amount_minor' => -4000,
            'payout_request_id' => $request->getKey(),
        ]);

        // Rejection frees the reserved amount.
        $second = $payouts->requestPayout($vendor, $owner, 'EGP', 5000);
        $this->assertSame(0, $payouts->availableBalance($vendor, 'EGP'));
        $payouts->reject($second, $admin);
        $this->assertSame(5000, $payouts->availableBalance($vendor, 'EGP'));
    }

    public function test_payout_pages_are_isolated_and_admin_sets_commission(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $this->placeAndDeliver($vendor, priceMinor: 10000, quantity: 1);
        $outsider = User::factory()->seller()->create();

        $this->actingAs($outsider);
        Livewire::test(VendorPayouts::class, ['vendor' => $vendor])->assertForbidden();
        $this->get(route('admin.payouts.index'))->assertForbidden();
        $this->get(route('admin.gift-cards.index'))->assertForbidden();

        $this->actingAs($vendor->createdBy);
        Livewire::test(VendorPayouts::class, ['vendor' => $vendor])
            ->assertSee('EGP 90')
            ->set('amount', '50')
            ->call('requestPayout');
        $this->assertDatabaseHas('payout_requests', [
            'vendor_id' => $vendor->getKey(), 'amount_minor' => 5000, 'status' => 'pending',
        ]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $request = PayoutRequest::query()->first();
        Livewire::test(AdminPayouts::class)
            ->call('approve', $request->public_id)
            ->call('markPaid', $request->public_id)
            ->set('commission_vendor_id', $vendor->getKey())
            ->set('commission_percent', '15')
            ->call('saveCommission');

        $this->assertSame('paid', $request->fresh()->status);
        $this->assertSame('15.00', (string) $vendor->fresh()->commission_percent);
    }

    public function test_refunded_return_reverses_earnings_and_commission(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $buyer = User::factory()->buyer()->create();
        $order = $this->placeOrder($vendor, $buyer, priceMinor: 10000, quantity: 2);
        $this->deliver($order);
        $payouts = app(PayoutService::class);
        $this->assertSame(18000, $payouts->balance($vendor, 'EGP'));

        $returns = app(OrderReturnService::class);
        $return = $returns->request($buyer, $order->fresh('items'), 'Changed mind', [
            $order->items->first()->getKey() => 1,
        ]);
        $returns->approve($return);
        $returns->markReceived($return);
        $returns->markRefunded($return, 'Cash handed back');

        // One item refunded: -10000 earnings, +1000 commission back.
        $this->assertSame(9000, $payouts->balance($vendor, 'EGP'));
    }

    public function test_loyalty_points_earn_redeem_cap_and_expire(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $buyer = User::factory()->buyer()->create();
        $loyalty = app(LoyaltyService::class);

        $order = $this->placeOrder($vendor, $buyer, priceMinor: 12345, quantity: 1);
        $this->deliver($order);

        // 1 point per whole currency unit of the 123.45 total.
        $this->assertSame(123, $loyalty->balance($buyer));

        // Redeem: asking for 1000 points on a 100.00 subtotal caps at
        // 20% = 20.00 = 200 points, and by the 123 balance.
        $this->givePoints($buyer, 1000);
        $second = $this->placeOrder($vendor, $buyer, priceMinor: 10000, quantity: 1, loyaltyPoints: 1000);
        $this->assertSame(200, $second->loyalty_points);
        $this->assertSame(2000, $second->loyalty_discount_minor);
        $this->assertSame(8000, $second->total_minor);
        $this->assertSame(923, $loyalty->balance($buyer));

        // Cancelling returns the points.
        app(UpdateOrderStatusAction::class)->execute($second, OrderStatus::Cancelled);
        $this->assertSame(1123, $loyalty->balance($buyer));

        // Expired points do not count.
        LoyaltyPointEntry::query()->create([
            'user_id' => $buyer->getKey(), 'type' => 'earn', 'points' => 50,
            'expires_at' => now()->subDay(),
        ]);
        $this->assertSame(1123, $loyalty->balance($buyer));

        // Spending with no balance is refused.
        $broke = User::factory()->buyer()->create();
        $this->expectException(ValidationException::class);
        $loyalty->usablePoints($broke, 10, 10000);
    }

    public function test_gift_card_partial_spend_insufficient_and_expired(): void
    {
        $vendor = $this->makeVendor(commissionPercent: 10);
        $buyer = User::factory()->buyer()->create();
        $card = GiftCard::query()->create([
            'code' => 'PARTIAL', 'currency' => 'EGP',
            'initial_balance_minor' => 2500, 'balance_minor' => 2500, 'is_active' => true,
        ]);

        $order = $this->placeOrder($vendor, $buyer, priceMinor: 10000, quantity: 1, giftCardCode: 'partial');
        $this->assertSame(2500, $order->gift_card_discount_minor);
        $this->assertSame(7500, $order->total_minor);
        $this->assertSame(0, $card->fresh()->balance_minor);
        $this->assertDatabaseHas('gift_card_transactions', [
            'gift_card_id' => $card->getKey(), 'type' => 'redeem',
            'amount_minor' => -2500, 'balance_after_minor' => 0,
        ]);

        // Empty card cannot be spent again.
        try {
            $this->placeOrder($vendor, $buyer, priceMinor: 1000, quantity: 1, giftCardCode: 'PARTIAL');
            $this->fail('Empty gift card should fail.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Expired and unknown cards are refused, cart untouched.
        GiftCard::query()->create([
            'code' => 'OLD', 'currency' => 'EGP',
            'initial_balance_minor' => 5000, 'balance_minor' => 5000,
            'is_active' => true, 'expires_at' => now()->subDay(),
        ]);
        foreach (['OLD', 'NOPE'] as $code) {
            try {
                $this->placeOrder($vendor, $buyer, priceMinor: 1000, quantity: 1, giftCardCode: $code);
                $this->fail("Gift card {$code} should fail.");
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        // Cancelling refunds the card.
        GiftCard::query()->whereKey($card->getKey())->update(['balance_minor' => 2500]);
        $second = $this->placeOrder($vendor, $buyer, priceMinor: 4000, quantity: 1, giftCardCode: 'PARTIAL');
        $this->assertSame(0, $card->fresh()->balance_minor);
        app(UpdateOrderStatusAction::class)->execute($second, OrderStatus::Cancelled);
        $this->assertSame(2500, $card->fresh()->balance_minor);
        $this->assertDatabaseHas('gift_card_transactions', [
            'gift_card_id' => $card->getKey(), 'type' => 'refund', 'amount_minor' => 2500,
        ]);
    }

    public function test_admin_creates_gift_cards_and_buyer_sees_points_page(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(AdminGiftCards::class)
            ->set('code', 'welcome50')
            ->set('amount', '50')
            ->call('create')
            ->assertSee('WELCOME50');

        $this->assertDatabaseHas('gift_cards', [
            'code' => 'WELCOME50', 'balance_minor' => 5000, 'currency' => 'EGP',
        ]);

        $buyer = User::factory()->buyer()->create();
        $this->givePoints($buyer, 42);
        $this->actingAs($buyer)
            ->get(route('loyalty.index'))
            ->assertOk()
            ->assertSee('42');
    }

    private function givePoints(User $user, int $points): void
    {
        LoyaltyPointEntry::query()->create([
            'user_id' => $user->getKey(), 'type' => 'adjust', 'points' => $points,
        ]);
    }

    private function makeVendor(float $commissionPercent): Vendor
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
        $vendor->forceFill([
            'status' => VendorStatus::Active,
            'commission_percent' => $commissionPercent,
        ])->save();

        return $vendor->fresh();
    }

    private function placeOrder(
        Vendor $vendor,
        User $buyer,
        int $priceMinor,
        int $quantity,
        ?string $couponCode = null,
        int $loyaltyPoints = 0,
        ?string $giftCardCode = null,
    ): Order {
        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => Category::factory()->create()->getKey(),
            'price_minor' => $priceMinor,
            'currency' => 'EGP',
            'stock_quantity' => 50,
        ]);
        $address = Address::factory()->create(['user_id' => $buyer->getKey()]);

        $this->actingAs($buyer);
        app(CartService::class)->clear();
        app(CartService::class)->add($product, $quantity);

        return app(PlaceOrderAction::class)->execute(
            $buyer,
            $address,
            couponCode: $couponCode,
            loyaltyPoints: $loyaltyPoints,
            giftCardCode: $giftCardCode,
        )->first();
    }

    private function placeAndDeliver(Vendor $vendor, int $priceMinor, int $quantity): Order
    {
        $buyer = User::factory()->buyer()->create();
        $order = $this->placeOrder($vendor, $buyer, $priceMinor, $quantity);
        $this->deliver($order);

        return $order->fresh();
    }

    private function deliver(Order $order): void
    {
        $action = app(UpdateOrderStatusAction::class);
        $action->execute($order, OrderStatus::Confirmed);
        $action->execute($order, OrderStatus::Shipped);
        $action->execute($order, OrderStatus::Delivered);
    }
}
