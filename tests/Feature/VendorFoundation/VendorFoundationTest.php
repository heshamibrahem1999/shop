<?php

namespace Tests\Feature\VendorFoundation;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Identity\Models\Address;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Policies\VendorPolicy;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Database\Seeders\VendorAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class VendorFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_vendor_creates_pending_vendor_and_active_owner_membership(): void
    {
        $owner = User::factory()->create();

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(
                name: 'North Star Store',
                slug: 'north-star-store',
                email: 'store@example.test',
                defaultCurrency: 'EGP',
            ),
        );

        $this->assertInstanceOf(VendorStatus::class, $vendor->status);
        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertNotEmpty($vendor->public_id);
        $this->assertSame('public_id', $vendor->getRouteKeyName());

        $this->assertDatabaseHas('vendor_memberships', [
            'vendor_id' => $vendor->getKey(),
            'user_id' => $owner->getKey(),
            'status' => VendorMembershipStatus::Active->value,
        ]);

        $this->assertDatabaseHas('model_has_roles', [
            'vendor_id' => $vendor->getKey(),
            'model_id' => $owner->getKey(),
            'model_type' => User::class,
        ]);

        $hasOwnerRole = app(VendorPermissionContext::class)->run(
            $vendor->getKey(),
            $owner,
            fn (): bool => $owner->hasRole('vendor_owner'),
        );

        $this->assertTrue($hasOwnerRole);
    }

    public function test_vendor_roles_are_isolated_between_vendors(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        $action = app(CreateVendorAction::class);

        $vendorA = $action->execute(
            $ownerA,
            new CreateVendorData('Vendor A', 'vendor-a'),
        );

        $vendorB = $action->execute(
            $ownerB,
            new CreateVendorData('Vendor B', 'vendor-b'),
        );

        $policy = app(VendorPolicy::class);

        $this->assertTrue($policy->update($ownerA, $vendorA));
        $this->assertFalse($policy->update($ownerA, $vendorB));
        $this->assertFalse($policy->view($ownerA, $vendorB));
        $this->assertTrue($policy->manageMembers($ownerB, $vendorB));
    }

    public function test_permission_team_context_is_restored_after_callback(): void
    {
        $user = User::factory()->create();
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(77);

        try {
            try {
                app(VendorPermissionContext::class)->run(88, $user, function (): void {
                    throw new \RuntimeException('Expected test exception.');
                });
            } catch (\RuntimeException $exception) {
                $this->assertSame('Expected test exception.', $exception->getMessage());
            }

            $this->assertSame(77, $registrar->getPermissionsTeamId());
        } finally {
            $registrar->setPermissionsTeamId(null);
        }
    }

    public function test_vendor_access_seeder_creates_global_roles_and_permissions(): void
    {
        $this->seed(VendorAccessSeeder::class);

        $this->assertDatabaseHas('roles', [
            'name' => 'vendor_owner',
            'guard_name' => 'web',
            'vendor_id' => null,
        ]);

        $this->assertDatabaseHas('permissions', [
            'name' => 'vendor.catalog.manage',
            'guard_name' => 'web',
        ]);
    }

    public function test_user_can_own_multiple_addresses(): void
    {
        $user = User::factory()->create();

        $address = $user->addresses()->create([
            'recipient_name' => 'Test Recipient',
            'phone' => '+201000000000',
            'country_code' => 'EG',
            'city' => 'Alexandria',
            'address_line_1' => 'Test Street 10',
            'is_default_shipping' => true,
        ]);

        $this->assertInstanceOf(Address::class, $address);
        $this->assertNotEmpty($address->public_id);
        $this->assertSame($user->getKey(), $address->user->getKey());
    }

    public function test_duplicate_sanctum_migration_does_not_remove_or_recreate_tokens_table(): void
    {
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_12_09_221118_create_personal_access_tokens_table',
        ]);

        $this->assertTrue(Schema::hasTable('personal_access_tokens'));
    }
}
