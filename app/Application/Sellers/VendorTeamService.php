<?php

namespace App\Application\Sellers;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Models\VendorMembership;
use App\Domain\Sellers\Models\VendorTeamInvitation;
use App\Domain\Sellers\Policies\VendorPolicy;
use App\Models\User;
use App\Notifications\VendorTeamInvitationNotification;
use App\Support\Tenancy\VendorPermissionContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Store team management on top of vendor memberships and the
 * team-scoped roles from VendorAccessSeeder.
 *
 * Rules enforced here, whatever the screen sends:
 * - only owners and admins manage the team (VendorPolicy::manageMembers);
 * - only an owner can grant, change or remove the owner role;
 * - the last active owner can never be demoted, suspended, removed
 *   or leave, so a store is never left ownerless;
 * - nobody manages their own membership except by leaving;
 * - removal revokes the membership and strips the vendor-scoped role,
 *   so access ends immediately (re-inviting reactivates the row);
 * - suspension keeps the role but blocks every vendor screen through
 *   the active-membership check in VendorPolicy.
 */
final class VendorTeamService
{
    /**
     * @var array<string, string>
     */
    public const ROLES = [
        'vendor_owner' => 'Owner',
        'vendor_admin' => 'Admin',
        'catalog_manager' => 'Catalog manager',
        'inventory_manager' => 'Inventory manager',
        'fulfillment_staff' => 'Fulfillment staff (orders)',
    ];

    public function __construct(
        private readonly VendorPermissionContext $permissionContext,
        private readonly VendorPolicy $vendorPolicy,
    ) {}

    public static function roleLabel(?string $role): string
    {
        return self::ROLES[$role] ?? 'Member';
    }

    public function memberRole(Vendor $vendor, User $user): ?string
    {
        return $this->permissionContext->run(
            $vendor->getKey(),
            $user,
            fn (): ?string => $user->getRoleNames()
                ->first(fn (string $name): bool => array_key_exists($name, self::ROLES)),
        );
    }

    public function isOwner(Vendor $vendor, User $user): bool
    {
        return $this->memberRole($vendor, $user) === 'vendor_owner'
            && $this->membership($vendor, $user)?->status === VendorMembershipStatus::Active;
    }

    public function canManageTeam(Vendor $vendor, User $user): bool
    {
        return $this->vendorPolicy->manageMembers($user, $vendor);
    }

    /**
     * Invite by email. An existing account joins immediately with the
     * chosen role; a new email gets a pending invitation (emailed
     * registration link) that is applied when they sign up with that
     * address. Returns a message describing what happened.
     */
    public function invite(Vendor $vendor, User $actor, string $email, string $role): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertRoleAssignable($vendor, $actor, $role);

        $email = Str::lower(trim($email));

        if ($email === Str::lower($actor->email)) {
            throw ValidationException::withMessages([
                'invite_email' => 'You are already on this team.',
            ]);
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            $membership = $this->membership($vendor, $existing);

            if ($membership !== null && $membership->status !== VendorMembershipStatus::Revoked) {
                throw ValidationException::withMessages([
                    'invite_email' => "{$existing->name} is already on this team.",
                ]);
            }

            DB::transaction(function () use ($vendor, $actor, $existing, $role, $membership): void {
                if ($membership !== null) {
                    $membership->forceFill([
                        'status' => VendorMembershipStatus::Active,
                        'invited_by_user_id' => $actor->getKey(),
                        'joined_at' => now(),
                    ])->save();
                } else {
                    $vendor->memberships()->create([
                        'user_id' => $existing->getKey(),
                        'status' => VendorMembershipStatus::Active,
                        'invited_by_user_id' => $actor->getKey(),
                        'joined_at' => now(),
                    ]);
                }

                $this->assignRole($vendor, $existing, $role);
            });

            $existing->notify(new VendorTeamInvitationNotification(
                $vendor->name,
                self::roleLabel($role),
                route('vendor.dashboard', ['vendor' => $vendor->public_id]),
                needsAccount: false,
            ));

            return "{$existing->name} has been added to the team as ".self::roleLabel($role).'.';
        }

        $pending = VendorTeamInvitation::query()
            ->where('vendor_id', $vendor->getKey())
            ->where('email', $email)
            ->pending()
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'invite_email' => 'An invitation for that email is already pending. Resend it from the list below.',
            ]);
        }

        $token = Str::random(48);

        VendorTeamInvitation::query()->create([
            'vendor_id' => $vendor->getKey(),
            'email' => $email,
            'role' => $role,
            'token_hash' => hash('sha256', $token),
            'invited_by_user_id' => $actor->getKey(),
            'expires_at' => now()->addDays(14),
        ]);

        Notification::route('mail', $email)->notify(new VendorTeamInvitationNotification(
            $vendor->name,
            self::roleLabel($role),
            route('register', ['invite' => $token]),
            needsAccount: true,
        ));

        return "Invitation sent to {$email}. They will join as ".self::roleLabel($role).' when they create their account.';
    }

    public function resendInvitation(Vendor $vendor, User $actor, VendorTeamInvitation $invitation): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertInvitationBelongs($vendor, $invitation);

        $token = Str::random(48);

        $invitation->forceFill([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(14),
            'accepted_at' => null,
        ])->save();

        Notification::route('mail', $invitation->email)->notify(new VendorTeamInvitationNotification(
            $vendor->name,
            self::roleLabel($invitation->role),
            route('register', ['invite' => $token]),
            needsAccount: true,
        ));

        return "Invitation resent to {$invitation->email}.";
    }

    public function cancelInvitation(Vendor $vendor, User $actor, VendorTeamInvitation $invitation): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertInvitationBelongs($vendor, $invitation);

        $invitation->delete();

        return "Invitation for {$invitation->email} cancelled.";
    }

    /**
     * Apply every pending invitation addressed to this account. Called
     * right after registration; the workspace itself still requires a
     * verified email, so an unverified signup cannot use the access.
     */
    public function applyPendingInvitations(User $user): void
    {
        $invitations = VendorTeamInvitation::query()
            ->with('vendor')
            ->where('email', Str::lower($user->email))
            ->pending()
            ->get();

        foreach ($invitations as $invitation) {
            DB::transaction(function () use ($invitation, $user): void {
                $membership = $this->membership($invitation->vendor, $user);

                if ($membership === null) {
                    $invitation->vendor->memberships()->create([
                        'user_id' => $user->getKey(),
                        'status' => VendorMembershipStatus::Active,
                        'invited_by_user_id' => $invitation->invited_by_user_id,
                        'joined_at' => now(),
                    ]);
                } elseif ($membership->status === VendorMembershipStatus::Revoked) {
                    $membership->forceFill([
                        'status' => VendorMembershipStatus::Active,
                        'invited_by_user_id' => $invitation->invited_by_user_id,
                        'joined_at' => now(),
                    ])->save();
                }

                $this->assignRole($invitation->vendor, $user, $invitation->role);
                $invitation->forceFill(['accepted_at' => now()])->save();
            });
        }
    }

    public function changeRole(Vendor $vendor, User $actor, VendorMembership $membership, string $role): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertMembershipBelongs($vendor, $membership);
        $this->assertRoleAssignable($vendor, $actor, $role);
        $this->assertNotSelf($actor, $membership, 'change your own role');

        $target = $membership->user;
        $currentRole = $this->memberRole($vendor, $target);

        if ($currentRole === 'vendor_owner' && $role !== 'vendor_owner') {
            $this->assertActorIsOwner($vendor, $actor);
            $this->assertNotLastOwner($vendor, $membership, 'demoted');
        }

        $this->assignRole($vendor, $target, $role);

        return "{$target->name} is now ".self::roleLabel($role).'.';
    }

    public function suspend(Vendor $vendor, User $actor, VendorMembership $membership): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertMembershipBelongs($vendor, $membership);
        $this->assertNotSelf($actor, $membership, 'suspend yourself');
        $this->assertOwnerTargetAllowed($vendor, $actor, $membership);
        $this->assertNotLastOwner($vendor, $membership, 'suspended');

        $membership->forceFill(['status' => VendorMembershipStatus::Suspended])->save();

        return "{$membership->user->name} has been suspended and cannot open the store workspace.";
    }

    public function reactivate(Vendor $vendor, User $actor, VendorMembership $membership): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertMembershipBelongs($vendor, $membership);

        $membership->forceFill(['status' => VendorMembershipStatus::Active])->save();

        return "{$membership->user->name} is active on the team again.";
    }

    public function remove(Vendor $vendor, User $actor, VendorMembership $membership): string
    {
        $this->assertCanManage($vendor, $actor);
        $this->assertMembershipBelongs($vendor, $membership);
        $this->assertNotSelf($actor, $membership, 'remove yourself; use Leave team instead');
        $this->assertOwnerTargetAllowed($vendor, $actor, $membership);
        $this->assertNotLastOwner($vendor, $membership, 'removed');

        $this->revokeMembership($vendor, $membership);

        return "{$membership->user->name} has been removed from the team.";
    }

    public function leave(Vendor $vendor, User $actor): string
    {
        $membership = $this->membership($vendor, $actor);

        if ($membership === null || $membership->status === VendorMembershipStatus::Revoked) {
            throw ValidationException::withMessages([
                'team' => 'You are not on this team.',
            ]);
        }

        $this->assertNotLastOwner($vendor, $membership, 'leave');

        $this->revokeMembership($vendor, $membership);

        return "You have left the {$vendor->name} team.";
    }

    public function membership(Vendor $vendor, User $user): ?VendorMembership
    {
        return $vendor->memberships()
            ->where('user_id', $user->getKey())
            ->first();
    }

    public function assignRole(Vendor $vendor, User $user, string $role): void
    {
        $roleModel = $this->permissionContext->run(
            null,
            $user,
            fn () => Role::findOrCreate($role, 'web'),
        );

        $this->permissionContext->run(
            $vendor->getKey(),
            $user,
            fn () => $user->syncRoles([$roleModel]),
        );
    }

    private function revokeMembership(Vendor $vendor, VendorMembership $membership): void
    {
        DB::transaction(function () use ($vendor, $membership): void {
            $membership->forceFill(['status' => VendorMembershipStatus::Revoked])->save();

            $this->permissionContext->run(
                $vendor->getKey(),
                $membership->user,
                fn () => $membership->user->syncRoles([]),
            );
        });
    }

    private function assertCanManage(Vendor $vendor, User $actor): void
    {
        if (! $this->canManageTeam($vendor, $actor)) {
            throw ValidationException::withMessages([
                'team' => 'Only store owners and admins can manage the team.',
            ]);
        }
    }

    private function assertRoleAssignable(Vendor $vendor, User $actor, string $role): void
    {
        if (! array_key_exists($role, self::ROLES)) {
            throw ValidationException::withMessages([
                'team' => 'Choose a valid team role.',
            ]);
        }

        if ($role === 'vendor_owner') {
            $this->assertActorIsOwner($vendor, $actor);
        }
    }

    private function assertActorIsOwner(Vendor $vendor, User $actor): void
    {
        if (! $this->isOwner($vendor, $actor)) {
            throw ValidationException::withMessages([
                'team' => 'Only a store owner can manage owner access.',
            ]);
        }
    }

    private function assertOwnerTargetAllowed(Vendor $vendor, User $actor, VendorMembership $membership): void
    {
        if ($this->memberRole($vendor, $membership->user) === 'vendor_owner') {
            $this->assertActorIsOwner($vendor, $actor);
        }
    }

    private function assertNotSelf(User $actor, VendorMembership $membership, string $action): void
    {
        if ($membership->user_id === $actor->getKey()) {
            throw ValidationException::withMessages([
                'team' => "You cannot {$action}.",
            ]);
        }
    }

    private function assertNotLastOwner(Vendor $vendor, VendorMembership $membership, string $verb): void
    {
        if ($membership->status !== VendorMembershipStatus::Active) {
            return;
        }

        if ($this->memberRole($vendor, $membership->user) !== 'vendor_owner') {
            return;
        }

        if ($this->activeOwnerCount($vendor) <= 1) {
            throw ValidationException::withMessages([
                'team' => "The last owner cannot be {$verb}. Make someone else an owner first.",
            ]);
        }
    }

    private function activeOwnerCount(Vendor $vendor): int
    {
        return (int) DB::table('vendor_memberships')
            ->join('model_has_roles', function ($join) use ($vendor): void {
                $join->on('model_has_roles.model_id', '=', 'vendor_memberships.user_id')
                    ->where('model_has_roles.model_type', User::class)
                    ->where('model_has_roles.vendor_id', $vendor->getKey());
            })
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('vendor_memberships.vendor_id', $vendor->getKey())
            ->where('vendor_memberships.status', VendorMembershipStatus::Active->value)
            ->where('roles.name', 'vendor_owner')
            ->distinct()
            ->count('vendor_memberships.user_id');
    }

    private function assertMembershipBelongs(Vendor $vendor, VendorMembership $membership): void
    {
        if ($membership->vendor_id !== $vendor->getKey()) {
            throw ValidationException::withMessages([
                'team' => 'That member belongs to a different store.',
            ]);
        }
    }

    private function assertInvitationBelongs(Vendor $vendor, VendorTeamInvitation $invitation): void
    {
        if ($invitation->vendor_id !== $vendor->getKey()) {
            throw ValidationException::withMessages([
                'team' => 'That invitation belongs to a different store.',
            ]);
        }
    }
}
