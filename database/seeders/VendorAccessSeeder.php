<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class VendorAccessSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousVendorId = $registrar->getPermissionsTeamId();

        try {
            // Role definitions are global. Role assignments are scoped to a vendor.
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();

            $permissionNames = [
                'vendor.dashboard.view',
                'vendor.profile.update',
                'vendor.members.view',
                'vendor.members.manage',
                'vendor.catalog.view',
                'vendor.catalog.manage',
                'vendor.inventory.view',
                'vendor.inventory.manage',
                'vendor.orders.view',
                'vendor.orders.manage',
            ];

            $permissions = collect($permissionNames)->mapWithKeys(
                fn (string $name): array => [
                    $name => Permission::findOrCreate($name, 'web'),
                ],
            );

            $rolePermissions = [
                'vendor_owner' => $permissionNames,
                'vendor_admin' => $permissionNames,
                'catalog_manager' => [
                    'vendor.dashboard.view',
                    'vendor.catalog.view',
                    'vendor.catalog.manage',
                ],
                'inventory_manager' => [
                    'vendor.dashboard.view',
                    'vendor.inventory.view',
                    'vendor.inventory.manage',
                ],
                'fulfillment_staff' => [
                    'vendor.dashboard.view',
                    'vendor.orders.view',
                    'vendor.orders.manage',
                ],
            ];

            foreach ($rolePermissions as $roleName => $assignedPermissions) {
                $role = Role::findOrCreate($roleName, 'web');
                $role->syncPermissions($permissions->only($assignedPermissions)->values());
            }
        } finally {
            $registrar->setPermissionsTeamId($previousVendorId);
            $registrar->forgetCachedPermissions();
        }
    }
}
