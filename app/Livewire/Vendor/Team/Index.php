<?php

namespace App\Livewire\Vendor\Team;

use App\Application\Sellers\VendorTeamService;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Models\VendorMembership;
use App\Domain\Sellers\Models\VendorTeamInvitation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Store team')]
final class Index extends Component
{
    public Vendor $vendor;

    public string $invite_email = '';

    public string $invite_role = 'catalog_manager';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('view', $vendor);

        $this->vendor = $vendor;
    }

    public function invite(): void
    {
        $this->resetValidation();

        $validated = $this->validate([
            'invite_email' => ['required', 'email', 'max:254'],
            'invite_role' => ['required', 'string'],
        ]);

        // Invitations send email; cap them per store and actor.
        $throttleKey = 'team-invite|'.$this->vendor->getKey().'|'.$this->actor()->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
            throw ValidationException::withMessages([
                'invite_email' => 'Too many invitations sent. Try again later.',
            ]);
        }

        RateLimiter::hit($throttleKey, 3600);

        $message = app(VendorTeamService::class)->invite(
            $this->vendor,
            $this->actor(),
            $validated['invite_email'],
            $validated['invite_role'],
        );

        $this->invite_email = '';
        session()->flash('status', $message);
    }

    public function changeRole(int $membershipId, string $role): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->changeRole(
            $this->vendor,
            $this->actor(),
            $this->membership($membershipId),
            $role,
        );

        session()->flash('status', $message);
    }

    public function suspend(int $membershipId): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->suspend(
            $this->vendor,
            $this->actor(),
            $this->membership($membershipId),
        );

        session()->flash('status', $message);
    }

    public function reactivate(int $membershipId): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->reactivate(
            $this->vendor,
            $this->actor(),
            $this->membership($membershipId),
        );

        session()->flash('status', $message);
    }

    public function remove(int $membershipId): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->remove(
            $this->vendor,
            $this->actor(),
            $this->membership($membershipId),
        );

        session()->flash('status', $message);
    }

    public function resendInvitation(string $invitationPublicId): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->resendInvitation(
            $this->vendor,
            $this->actor(),
            $this->invitation($invitationPublicId),
        );

        session()->flash('status', $message);
    }

    public function cancelInvitation(string $invitationPublicId): void
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->cancelInvitation(
            $this->vendor,
            $this->actor(),
            $this->invitation($invitationPublicId),
        );

        session()->flash('status', $message);
    }

    public function leave(): RedirectResponse
    {
        $this->resetValidation();

        $message = app(VendorTeamService::class)->leave($this->vendor, $this->actor());

        session()->flash('status', $message);

        return redirect()->route('vendor.index');
    }

    public function render(): View
    {
        Gate::authorize('view', $this->vendor);

        $team = app(VendorTeamService::class);
        $actor = $this->actor();

        $memberships = $this->vendor->memberships()
            ->with('user')
            ->whereIn('status', [
                VendorMembershipStatus::Active->value,
                VendorMembershipStatus::Suspended->value,
                VendorMembershipStatus::Invited->value,
            ])
            ->orderBy('created_at')
            ->get();

        $roles = $memberships->mapWithKeys(
            fn (VendorMembership $membership): array => [
                $membership->getKey() => $team->memberRole($this->vendor, $membership->user),
            ],
        );

        return view('livewire.vendor.team.index', [
            'vendor' => $this->vendor,
            'memberships' => $memberships,
            'roles' => $roles,
            'roleOptions' => VendorTeamService::ROLES,
            'invitations' => VendorTeamInvitation::query()
                ->where('vendor_id', $this->vendor->getKey())
                ->pending()
                ->latest()
                ->get(),
            'actor' => $actor,
            'canManage' => $team->canManageTeam($this->vendor, $actor),
            'actorIsOwner' => $team->isOwner($this->vendor, $actor),
        ]);
    }

    private function actor(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function membership(int $membershipId): VendorMembership
    {
        return $this->vendor->memberships()
            ->with('user')
            ->whereKey($membershipId)
            ->firstOrFail();
    }

    private function invitation(string $invitationPublicId): VendorTeamInvitation
    {
        return VendorTeamInvitation::query()
            ->where('vendor_id', $this->vendor->getKey())
            ->where('public_id', $invitationPublicId)
            ->firstOrFail();
    }
}
