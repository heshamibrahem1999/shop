<?php

namespace App\Support\Tenancy;

use App\Models\User;
use Closure;
use Spatie\Permission\PermissionRegistrar;

/**
 * Runs permission checks or assignments in a vendor team context and always
 * restores the previous context. Relation caches are cleared on both sides
 * because Spatie roles and permissions are team-dependent.
 */
final class VendorPermissionContext
{
    public function run(int|string|null $vendorId, User $user, Closure $callback): mixed
    {
        $registrar = app(PermissionRegistrar::class);
        $previousVendorId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($vendorId);
            $this->clearPermissionRelations($user);

            return $callback();
        } finally {
            $registrar->setPermissionsTeamId($previousVendorId);
            $this->clearPermissionRelations($user);
        }
    }

    private function clearPermissionRelations(User $user): void
    {
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');
    }
}
