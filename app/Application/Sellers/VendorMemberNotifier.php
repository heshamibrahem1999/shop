<?php

namespace App\Application\Sellers;

use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Sends a notification to the active team members of a store who hold
 * one of the given vendor roles (for example the orders roles for a
 * new order, or the inventory roles for a low-stock alert).
 */
final class VendorMemberNotifier
{
    public function __construct(
        private readonly VendorPermissionContext $permissionContext,
    ) {}

    /**
     * @param  array<int, string>  $roles
     * @return Collection<int, User>
     */
    public function membersWithRoles(Vendor $vendor, array $roles): Collection
    {
        return $vendor->activeMembers()
            ->get()
            ->filter(fn (User $member): bool => $this->permissionContext->run(
                $vendor->getKey(),
                $member,
                fn (): bool => $member->hasAnyRole($roles),
            ))
            ->values();
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function notify(Vendor $vendor, array $roles, Notification $notification): void
    {
        foreach ($this->membersWithRoles($vendor, $roles) as $member) {
            $member->notify(clone $notification);
        }
    }
}
