<?php

namespace App\Livewire\Vendor;

use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('My stores')]
final class Index extends Component
{
    /**
     * @return EloquentCollection<int, Vendor>
     */
    #[Computed]
    public function vendors(): EloquentCollection
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        $activeStatus = VendorMembershipStatus::Active->value;

        return Vendor::query()
            ->whereHas('memberships', function (Builder $query) use ($user, $activeStatus): void {
                $query
                    ->where('user_id', $user->getKey())
                    ->where('status', $activeStatus);
            })
            ->withCount([
                'memberships as active_members_count' => fn (Builder $query) => $query
                    ->where('status', $activeStatus),
            ])
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.vendor.index');
    }
}
