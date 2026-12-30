<?php

namespace App\Livewire\Admin\Vendors;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin vendors')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function approve(string $vendorPublicId): void
    {
        $this->applyTransition($vendorPublicId, VendorStatus::Active, [VendorStatus::Pending], 'approved');
    }

    public function reactivate(string $vendorPublicId): void
    {
        $this->applyTransition(
            $vendorPublicId,
            VendorStatus::Active,
            [VendorStatus::Suspended, VendorStatus::Rejected],
            'reactivated',
        );
    }

    public function suspend(string $vendorPublicId): void
    {
        $this->applyTransition(
            $vendorPublicId,
            VendorStatus::Suspended,
            [VendorStatus::Active, VendorStatus::Pending],
            'suspended',
        );
    }

    public function reject(string $vendorPublicId): void
    {
        $this->applyTransition(
            $vendorPublicId,
            VendorStatus::Rejected,
            [VendorStatus::Pending, VendorStatus::Suspended],
            'rejected',
        );
    }

    public function render(): View
    {
        $status = VendorStatus::tryFrom($this->status);
        $search = trim($this->search);

        return view('livewire.admin.vendors.index', [
            'vendors' => Vendor::query()
                ->with('createdBy')
                ->withCount(['products', 'orders', 'memberships'])
                ->when($status !== null, fn ($query) => $query->where('status', $status->value))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                }))
                ->latest()
                ->paginate(15),
            'statuses' => VendorStatus::cases(),
            'counts' => Vendor::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }

    /**
     * @param  array<int, VendorStatus>  $from
     */
    private function applyTransition(string $vendorPublicId, VendorStatus $to, array $from, string $verb): void
    {
        $vendor = Vendor::query()->where('public_id', $vendorPublicId)->firstOrFail();

        if (! in_array($vendor->status, $from, true)) {
            throw ValidationException::withMessages([
                'vendor' => "{$vendor->name} is {$vendor->status->label()} and cannot be {$verb} from that state.",
            ]);
        }

        $fromStatus = $vendor->status->value;
        $vendor->forceFill(['status' => $to])->save();

        app(AdminAuditLogger::class)->log('vendor.'.$verb, $vendor, [
            'from_status' => $fromStatus,
            'to_status' => $to->value,
        ]);

        session()->flash('status', "{$vendor->name} has been {$verb}.");
    }
}
