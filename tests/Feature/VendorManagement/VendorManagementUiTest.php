<?php

namespace Tests\Feature\VendorManagement;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Vendor\Create as CreateVendor;
use App\Livewire\Vendor\Index as VendorIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class VendorManagementUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_vendor_workspace(): void
    {
        $this->get(route('vendor.index'))
            ->assertRedirect(route('login'));

        $this->get(route('vendor.create'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_register_and_is_signed_in(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'New Shopper')
            ->set('email', 'shopper@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->call('register')
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'name' => 'New Shopper',
            'email' => 'shopper@example.test',
            'account_type' => 'buyer',
        ]);
    }

    public function test_user_can_sign_in_with_valid_credentials(): void
    {
        $user = User::factory()->seller()->create([
            'email' => 'seller@example.test',
            'password' => Hash::make('correct-horse-battery'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'seller@example.test')
            ->set('password', 'correct-horse-battery')
            ->call('authenticate')
            ->assertRedirect(route('vendor.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_authenticate_user(): void
    {
        User::factory()->create([
            'email' => 'seller@example.test',
            'password' => Hash::make('correct-horse-battery'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'seller@example.test')
            ->set('password', 'incorrect-password')
            ->call('authenticate')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_create_a_store_from_livewire_form(): void
    {
        $user = User::factory()->seller()->create();

        $this->actingAs($user);

        $component = Livewire::test(CreateVendor::class)
            ->set('name', 'North Star Store')
            ->set('slug', 'north-star-store')
            ->set('email', 'contact@northstar.example')
            ->set('default_currency', 'EGP')
            ->call('create');

        $vendor = Vendor::query()->where('slug', 'north-star-store')->firstOrFail();

        $component->assertRedirect(route('vendor.dashboard', ['vendor' => $vendor->public_id]));

        $this->assertDatabaseHas('vendor_memberships', [
            'vendor_id' => $vendor->getKey(),
            'user_id' => $user->getKey(),
            'status' => VendorMembershipStatus::Active->value,
        ]);

        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->getKey(),
            'status' => 'pending',
        ]);
    }

    public function test_store_slug_must_be_unique(): void
    {
        $owner = User::factory()->seller()->create();
        $this->createVendor($owner, 'Existing Store', 'existing-store');

        $this->actingAs(User::factory()->seller()->create());

        Livewire::test(CreateVendor::class)
            ->set('name', 'Another Store')
            ->set('slug', 'existing-store')
            ->call('create')
            ->assertHasErrors(['slug' => 'unique']);

        $this->assertDatabaseCount('vendors', 1);
    }

    public function test_vendor_index_only_lists_stores_where_user_has_active_membership(): void
    {
        $owner = User::factory()->seller()->create();
        $otherOwner = User::factory()->seller()->create();

        $this->createVendor($owner, 'My Store', 'my-store');
        $this->createVendor($otherOwner, 'Private Store', 'private-store');

        $this->actingAs($owner);

        Livewire::test(VendorIndex::class)
            ->assertSee('My Store')
            ->assertDontSee('Private Store');
    }

    public function test_vendor_owner_can_open_own_dashboard_but_not_another_vendors_dashboard(): void
    {
        $owner = User::factory()->seller()->create();
        $otherOwner = User::factory()->seller()->create();

        $ownVendor = $this->createVendor($owner, 'Owner Store', 'owner-store');
        $otherVendor = $this->createVendor($otherOwner, 'Other Store', 'other-store');

        $this->actingAs($owner)
            ->get(route('vendor.dashboard', ['vendor' => $ownVendor->public_id]))
            ->assertOk()
            ->assertSee('Owner Store');

        $this->get(route('vendor.dashboard', ['vendor' => $otherVendor->public_id]))
            ->assertForbidden();
    }

    public function test_suspended_membership_cannot_open_vendor_dashboard(): void
    {
        $owner = User::factory()->seller()->create();
        $vendor = $this->createVendor($owner, 'Suspended Access Store', 'suspended-access-store');

        $vendor->memberships()->where('user_id', $owner->getKey())->update([
            'status' => VendorMembershipStatus::Suspended->value,
        ]);

        $this->actingAs($owner)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    public function test_user_can_sign_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function createVendor(User $owner, string $name, string $slug): Vendor
    {
        return app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(
                name: $name,
                slug: $slug,
                defaultCurrency: 'EGP',
            ),
        );
    }
}
