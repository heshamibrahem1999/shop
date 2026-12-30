<?php

namespace Tests\Feature\VendorTeam;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Application\Sellers\VendorTeamService;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Models\VendorTeamInvitation;
use App\Livewire\Auth\Register;
use App\Livewire\Vendor\Team\Index as VendorTeam;
use App\Models\User;
use App\Notifications\VendorTeamInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class VendorTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_invites_existing_user_who_gains_role_scoped_access(): void
    {
        Notification::fake();

        [$owner, $vendor] = $this->makeStore('team-store');
        $teammate = User::factory()->buyer()->create(['email' => 'teammate@example.test']);

        Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->set('invite_email', 'Teammate@Example.Test')
            ->set('invite_role', 'catalog_manager')
            ->call('invite')
            ->assertHasNoErrors()
            ->assertSee('teammate@example.test');

        $membership = $vendor->memberships()->where('user_id', $teammate->getKey())->firstOrFail();
        $this->assertSame(VendorMembershipStatus::Active, $membership->status);
        $this->assertSame('catalog_manager', app(VendorTeamService::class)->memberRole($vendor, $teammate));
        Notification::assertSentTo($teammate, VendorTeamInvitationNotification::class);

        // The invited buyer keeps their account type but can open the
        // workspace screens their role allows, and no others.
        $this->actingAs($teammate)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertOk();
        $this->actingAs($teammate)
            ->get(route('vendor.products.index', ['vendor' => $vendor->public_id]))
            ->assertOk();
        $this->actingAs($teammate)
            ->get(route('vendor.orders.index', ['vendor' => $vendor->public_id]))
            ->assertForbidden();

        // Catalog managers can view the team but not manage it.
        Livewire::actingAs($teammate)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->assertSee('Store team')
            ->set('invite_email', 'another@example.test')
            ->set('invite_role', 'catalog_manager')
            ->call('invite')
            ->assertHasErrors('team');
    }

    public function test_inviting_a_new_email_creates_a_pending_invite_applied_on_signup(): void
    {
        Notification::fake();

        [$owner, $vendor] = $this->makeStore('invite-store');

        Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->set('invite_email', 'newcomer@example.test')
            ->set('invite_role', 'fulfillment_staff')
            ->call('invite')
            ->assertHasNoErrors()
            ->assertSee('Pending invitations')
            ->assertSee('newcomer@example.test');

        $invitation = VendorTeamInvitation::query()->firstOrFail();
        $this->assertTrue($invitation->isPending());
        Notification::assertSentOnDemand(VendorTeamInvitationNotification::class);

        // Registering with the invited email joins the team.
        Livewire::test(Register::class)
            ->set('account_type', 'buyer')
            ->set('name', 'New Comer')
            ->set('email', 'newcomer@example.test')
            ->set('password', 'correct-horse-battery')
            ->set('password_confirmation', 'correct-horse-battery')
            ->call('register')
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'newcomer@example.test')->firstOrFail();
        $membership = $vendor->memberships()->where('user_id', $user->getKey())->firstOrFail();
        $this->assertSame(VendorMembershipStatus::Active, $membership->status);
        $this->assertSame('fulfillment_staff', app(VendorTeamService::class)->memberRole($vendor, $user));
        $this->assertNotNull($invitation->fresh()->accepted_at);

        // Workspace still waits for email verification.
        $this->actingAs($user)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertRedirect(route('verification.notice'));

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user)
            ->get(route('vendor.orders.index', ['vendor' => $vendor->public_id]))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('vendor.products.index', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    public function test_role_change_suspension_and_removal_control_access(): void
    {
        [$owner, $vendor] = $this->makeStore('roles-store');
        $member = User::factory()->seller()->create();
        $this->addMember($vendor, $member, 'catalog_manager');
        $membership = $vendor->memberships()->where('user_id', $member->getKey())->firstOrFail();

        $component = Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('changeRole', $membership->getKey(), 'fulfillment_staff')
            ->assertHasNoErrors();

        $this->assertSame('fulfillment_staff', app(VendorTeamService::class)->memberRole($vendor, $member));
        $this->actingAs($member)
            ->get(route('vendor.orders.index', ['vendor' => $vendor->public_id]))
            ->assertOk();
        $this->actingAs($member)
            ->get(route('vendor.products.index', ['vendor' => $vendor->public_id]))
            ->assertForbidden();

        // Suspension blocks the whole workspace; reactivation restores it.
        $this->actingAs($owner);
        $component->call('suspend', $membership->getKey())->assertHasNoErrors();
        $this->assertSame(VendorMembershipStatus::Suspended, $membership->fresh()->status);
        $this->actingAs($member)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertForbidden();

        $this->actingAs($owner);
        $component->call('reactivate', $membership->getKey())->assertHasNoErrors();
        $this->actingAs($member)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertOk();

        // Removal revokes membership and role, ending access at once.
        $this->actingAs($owner);
        $component->call('remove', $membership->getKey())->assertHasNoErrors();
        $this->assertSame(VendorMembershipStatus::Revoked, $membership->fresh()->status);
        $this->assertNull(app(VendorTeamService::class)->memberRole($vendor, $member));
        $this->actingAs($member)
            ->get(route('vendor.dashboard', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    public function test_owner_protections_and_admin_limits(): void
    {
        [$owner, $vendor] = $this->makeStore('owner-store');
        $ownerMembership = $vendor->memberships()->where('user_id', $owner->getKey())->firstOrFail();

        $admin = User::factory()->seller()->create();
        $this->addMember($vendor, $admin, 'vendor_admin');
        $adminMembership = $vendor->memberships()->where('user_id', $admin->getKey())->firstOrFail();

        // The last owner cannot leave, and nobody manages themselves.
        Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('leave')
            ->assertHasErrors('team')
            ->call('remove', $ownerMembership->getKey())
            ->assertHasErrors('team')
            ->call('changeRole', $ownerMembership->getKey(), 'vendor_admin')
            ->assertHasErrors('team');
        $this->assertSame(VendorMembershipStatus::Active, $ownerMembership->fresh()->status);

        // An admin manages regular members but cannot touch owners or
        // grant the owner role.
        Livewire::actingAs($admin)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('remove', $ownerMembership->getKey())
            ->assertHasErrors('team')
            ->call('changeRole', $ownerMembership->getKey(), 'catalog_manager')
            ->assertHasErrors('team')
            ->set('invite_email', 'wannabe@example.test')
            ->set('invite_role', 'vendor_owner')
            ->call('invite')
            ->assertHasErrors('team');

        // Once a second owner exists, the first owner may leave.
        Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('changeRole', $adminMembership->getKey(), 'vendor_owner')
            ->assertHasNoErrors();
        $this->assertSame('vendor_owner', app(VendorTeamService::class)->memberRole($vendor, $admin));

        Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('leave')
            ->assertRedirect(route('vendor.index'));
        $this->assertSame(VendorMembershipStatus::Revoked, $ownerMembership->fresh()->status);

        // The remaining owner is now protected as the last owner.
        Livewire::actingAs($admin)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->call('leave')
            ->assertHasErrors('team');
    }

    public function test_team_management_is_tenant_isolated(): void
    {
        [$ownerA, $vendorA] = $this->makeStore('store-a');
        [$ownerB, $vendorB] = $this->makeStore('store-b');

        $memberB = User::factory()->seller()->create();
        $this->addMember($vendorB, $memberB, 'catalog_manager');
        $membershipB = $vendorB->memberships()->where('user_id', $memberB->getKey())->firstOrFail();

        // Owner A cannot even open store B's team page.
        $this->actingAs($ownerA)
            ->get(route('vendor.team.index', ['vendor' => $vendorB->public_id]))
            ->assertForbidden();

        // Nor act on B's membership through A's team screen.
        Livewire::actingAs($ownerA)
            ->test(VendorTeam::class, ['vendor' => $vendorA])
            ->call('remove', $membershipB->getKey())
            ->assertNotFound();

        $this->assertSame(VendorMembershipStatus::Active, $membershipB->fresh()->status);
        $this->assertSame('catalog_manager', app(VendorTeamService::class)->memberRole($vendorB, $memberB));
        $this->assertNotNull($ownerB);
    }

    public function test_pending_invitation_can_be_resent_and_cancelled(): void
    {
        Notification::fake();

        [$owner, $vendor] = $this->makeStore('pending-store');

        $component = Livewire::actingAs($owner)
            ->test(VendorTeam::class, ['vendor' => $vendor])
            ->set('invite_email', 'pending@example.test')
            ->set('invite_role', 'inventory_manager')
            ->call('invite')
            ->assertHasNoErrors();

        $invitation = VendorTeamInvitation::query()->firstOrFail();
        $originalHash = $invitation->token_hash;

        // Duplicate pending invites are refused.
        $component->set('invite_email', 'pending@example.test')
            ->set('invite_role', 'inventory_manager')
            ->call('invite')
            ->assertHasErrors('invite_email');

        $component->call('resendInvitation', $invitation->public_id)->assertHasNoErrors();
        $this->assertNotSame($originalHash, $invitation->fresh()->token_hash);

        $component->call('cancelInvitation', $invitation->public_id)->assertHasNoErrors();
        $this->assertDatabaseCount('vendor_team_invitations', 0);
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeStore(string $slug): array
    {
        $owner = User::factory()->seller()->create();

        $vendor = app(CreateVendorAction::class)->execute($owner, new CreateVendorData(
            name: ucfirst(str_replace('-', ' ', $slug)),
            slug: $slug,
            defaultCurrency: 'EGP',
        ));

        $vendor->forceFill(['status' => VendorStatus::Active])->save();

        return [$owner, $vendor->fresh()];
    }

    private function addMember(Vendor $vendor, User $user, string $role): void
    {
        $vendor->memberships()->create([
            'user_id' => $user->getKey(),
            'status' => VendorMembershipStatus::Active,
            'joined_at' => now(),
        ]);

        app(VendorTeamService::class)->assignRole($vendor, $user, $role);
    }
}
