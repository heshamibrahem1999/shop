<?php

namespace App\Application\Sellers\Actions;

use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

final class CreateVendorAction
{
    public function __construct(
        private readonly VendorPermissionContext $permissionContext,
    ) {}

    public function execute(User $owner, CreateVendorData $data): Vendor
    {
        return DB::transaction(function () use ($owner, $data): Vendor {
            $vendor = Vendor::query()->create([
                'name' => $data->name,
                'slug' => $data->slug,
                'legal_name' => $data->legalName,
                'email' => $data->email,
                'phone' => $data->phone,
                'status' => VendorStatus::Pending,
                'default_currency' => $data->defaultCurrency,
                'created_by_user_id' => $owner->getKey(),
            ]);

            $vendor->memberships()->create([
                'user_id' => $owner->getKey(),
                'status' => VendorMembershipStatus::Active,
                'joined_at' => now(),
            ]);

            // Role definitions are global; the assignment itself is vendor-scoped.
            $ownerRole = $this->permissionContext->run(
                null,
                $owner,
                fn () => Role::findOrCreate('vendor_owner', 'web'),
            );

            $this->permissionContext->run(
                $vendor->getKey(),
                $owner,
                fn () => $owner->assignRole($ownerRole),
            );

            return $vendor->load(['createdBy', 'memberships.user']);
        });
    }
}
