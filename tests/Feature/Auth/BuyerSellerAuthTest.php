<?php

namespace Tests\Feature\Auth;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Identity\Enums\AccountType;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class BuyerSellerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_sign_up_and_gets_a_verification_email(): void
    {
        Notification::fake();

        Livewire::test(Register::class)
            ->set('account_type', 'buyer')
            ->set('name', 'Mona Buyer')
            ->set('email', 'mona@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->call('register')
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'mona@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(AccountType::Buyer, $user->account_type);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseCount('vendors', 0);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_seller_signup_creates_a_pending_store_with_owner_membership(): void
    {
        Notification::fake();

        $component = Livewire::test(Register::class)
            ->set('account_type', 'seller')
            ->set('name', 'Omar Seller')
            ->set('email', 'omar@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->set('store_name', 'Omar Electronics')
            ->set('store_slug', 'omar-electronics')
            ->set('store_phone', '+201000000000')
            ->call('register');

        $user = User::query()->where('email', 'omar@example.test')->firstOrFail();
        $vendor = Vendor::query()->where('slug', 'omar-electronics')->firstOrFail();

        $component->assertRedirect(route('vendor.dashboard', ['vendor' => $vendor->public_id]));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(AccountType::Seller, $user->account_type);
        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertSame($user->getKey(), $vendor->created_by_user_id);

        $this->assertDatabaseHas('vendor_memberships', [
            'vendor_id' => $vendor->getKey(),
            'user_id' => $user->getKey(),
            'status' => VendorMembershipStatus::Active->value,
        ]);

        $hasOwnerRole = app(VendorPermissionContext::class)->run(
            $vendor->getKey(),
            $user,
            fn (): bool => $user->hasRole('vendor_owner'),
        );

        $this->assertTrue($hasOwnerRole);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_seller_signup_requires_store_details_and_a_unique_slug(): void
    {
        $existingOwner = User::factory()->seller()->create();
        app(CreateVendorAction::class)->execute(
            $existingOwner,
            new CreateVendorData(name: 'Taken Store', slug: 'taken-store', defaultCurrency: 'EGP'),
        );

        Livewire::test(Register::class)
            ->set('account_type', 'seller')
            ->set('name', 'Late Seller')
            ->set('email', 'late@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->call('register')
            ->assertHasErrors(['store_name', 'store_slug']);

        Livewire::test(Register::class)
            ->set('account_type', 'seller')
            ->set('name', 'Late Seller')
            ->set('email', 'late@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->set('store_name', 'Taken Store')
            ->set('store_slug', 'taken-store')
            ->call('register')
            ->assertHasErrors(['store_slug' => 'unique']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'late@example.test']);
    }

    public function test_buyer_cannot_enter_the_vendor_area(): void
    {
        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();
        $vendor = app(CreateVendorAction::class)->execute(
            $seller,
            new CreateVendorData(name: 'Seller Store', slug: 'seller-store', defaultCurrency: 'EGP'),
        );

        $this->actingAs($buyer)
            ->get(route('vendor.index'))
            ->assertForbidden();

        $this->get(route('vendor.create'))->assertForbidden();

        $this->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertForbidden();

        $this->get(route('vendor.products.index', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    public function test_unverified_seller_is_sent_to_verify_email_first(): void
    {
        $seller = User::factory()->seller()->unverified()->create();

        $this->actingAs($seller)
            ->get(route('vendor.index'))
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email');
    }

    public function test_email_verification_link_verifies_the_account(): void
    {
        $seller = User::factory()->seller()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $seller->getKey(),
            'hash' => sha1($seller->email),
        ]);

        $this->actingAs($seller)
            ->get($url)
            ->assertRedirect(route('vendor.index'));

        $this->assertNotNull($seller->fresh()->email_verified_at);

        $this->get(route('vendor.index'))->assertOk();
    }

    public function test_email_verification_rejects_a_wrong_hash(): void
    {
        $buyer = User::factory()->buyer()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $buyer->getKey(),
            'hash' => sha1('someone-else@example.test'),
        ]);

        $this->actingAs($buyer)->get($url)->assertForbidden();

        $this->assertNull($buyer->fresh()->email_verified_at);
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();

        $buyer = User::factory()->buyer()->unverified()->create();

        $this->actingAs($buyer)
            ->post(route('verification.send'))
            ->assertRedirect();

        Notification::assertSentTo($buyer, VerifyEmail::class);
    }

    public function test_password_can_be_reset_with_the_emailed_link(): void
    {
        Notification::fake();

        $buyer = User::factory()->buyer()->create([
            'email' => 'reset@example.test',
            'password' => Hash::make('old-password-123'),
        ]);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'reset@example.test')
            ->call('sendResetLink')
            ->assertSet('status', 'If an account exists for that email address, we have sent a password reset link.');

        $token = null;
        Notification::assertSentTo(
            $buyer,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->assertNotNull($token);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'reset@example.test')
            ->set('password', 'new-password-456')
            ->set('password_confirmation', 'new-password-456')
            ->call('resetPassword')
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-456', $buyer->fresh()->password));

        Livewire::test(Login::class)
            ->set('email', 'reset@example.test')
            ->set('password', 'new-password-456')
            ->call('authenticate')
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($buyer);
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        Livewire::test(ForgotPassword::class)
            ->set('email', 'nobody@example.test')
            ->call('sendResetLink')
            ->assertSet('status', 'If an account exists for that email address, we have sent a password reset link.')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_password_reset_rejects_an_invalid_token(): void
    {
        $buyer = User::factory()->buyer()->create([
            'email' => 'token@example.test',
            'password' => Hash::make('old-password-123'),
        ]);

        Password::createToken($buyer);

        Livewire::test(ResetPassword::class, ['token' => 'not-the-real-token'])
            ->set('email', 'token@example.test')
            ->set('password', 'new-password-456')
            ->set('password_confirmation', 'new-password-456')
            ->call('resetPassword')
            ->assertHasErrors('email');

        $this->assertTrue(Hash::check('old-password-123', $buyer->fresh()->password));
    }

    public function test_buyer_and_seller_land_in_different_places_after_sign_in(): void
    {
        $buyer = User::factory()->buyer()->create([
            'email' => 'buyer-login@example.test',
            'password' => Hash::make('correct-horse-battery'),
        ]);
        $seller = User::factory()->seller()->create([
            'email' => 'seller-login@example.test',
            'password' => Hash::make('correct-horse-battery'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'buyer-login@example.test')
            ->set('password', 'correct-horse-battery')
            ->call('authenticate')
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($buyer);

        auth()->logout();

        Livewire::test(Login::class)
            ->set('email', 'seller-login@example.test')
            ->set('password', 'correct-horse-battery')
            ->call('authenticate')
            ->assertRedirect(route('vendor.index'));

        $this->assertAuthenticatedAs($seller);
    }
}
