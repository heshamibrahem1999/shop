<?php

namespace App\Domain\Sellers\Policies;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;

final class VendorPolicy
{
    public function __construct(
        private readonly VendorPermissionContext $permissionContext,
    ) {}

    public function view(User $user, Vendor $vendor): bool
    {
        return $this->isActiveMember($user, $vendor);
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $this->hasAnyVendorRole($user, $vendor, ['vendor_owner', 'vendor_admin']);
    }

    public function manageMembers(User $user, Vendor $vendor): bool
    {
        return $this->hasAnyVendorRole($user, $vendor, ['vendor_owner', 'vendor_admin']);
    }

    public function manageCatalog(User $user, Vendor $vendor): bool
    {
        return $this->hasAnyVendorRole(
            $user,
            $vendor,
            ['vendor_owner', 'vendor_admin', 'catalog_manager'],
        );
    }

    public function manageInventory(User $user, Vendor $vendor): bool
    {
        return $this->hasAnyVendorRole(
            $user,
            $vendor,
            ['vendor_owner', 'vendor_admin', 'inventory_manager'],
        );
    }

    public function manageOrders(User $user, Vendor $vendor): bool
    {
        return $this->hasAnyVendorRole(
            $user,
            $vendor,
            ['vendor_owner', 'vendor_admin', 'fulfillment_staff'],
        );
    }

    private function hasAnyVendorRole(User $user, Vendor $vendor, array $roles): bool
    {
        if (! $this->isActiveMember($user, $vendor)) {
            return false;
        }

        return $this->permissionContext->run(
            $vendor->getKey(),
            $user,
            fn (): bool => $user->hasAnyRole($roles),
        );
    }

    private function isActiveMember(User $user, Vendor $vendor): bool
    {
        return $vendor->memberships()
            ->where('user_id', $user->getKey())
            ->where('status', VendorMembershipStatus::Active->value)
            ->exists();
    }
}
