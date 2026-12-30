<?php

namespace App\Livewire\Admin\Payouts;

use App\Application\Admin\AdminAuditLogger;
use App\Application\Payouts\PayoutService;
use App\Domain\Payouts\Models\PayoutRequest;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Review store payout requests and set each store's commission.
 */
#[Layout('layouts.app')]
#[Title('Admin payouts')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $status = '';

    public ?int $commission_vendor_id = null;

    public string $commission_percent = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(string $publicId): void
    {
        $request = $this->findRequest($publicId);
        app(PayoutService::class)->approve($request, auth()->user());
        app(AdminAuditLogger::class)->log('payout.approved', $request->vendor, [
            'amount_minor' => $request->amount_minor,
            'currency' => $request->currency,
        ]);
        session()->flash('status', __('Payout approved.'));
    }

    public function reject(string $publicId): void
    {
        $request = $this->findRequest($publicId);
        app(PayoutService::class)->reject($request, auth()->user());
        app(AdminAuditLogger::class)->log('payout.rejected', $request->vendor, [
            'amount_minor' => $request->amount_minor,
            'currency' => $request->currency,
        ]);
        session()->flash('status', __('Payout rejected; the amount is available to the store again.'));
    }

    public function markPaid(string $publicId): void
    {
        $request = $this->findRequest($publicId);
        app(PayoutService::class)->markPaid($request, auth()->user());
        app(AdminAuditLogger::class)->log('payout.paid', $request->vendor, [
            'amount_minor' => $request->amount_minor,
            'currency' => $request->currency,
        ]);
        session()->flash('status', __('Payout marked as paid.'));
    }

    public function saveCommission(): void
    {
        $validated = $this->validate([
            'commission_vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $vendor = Vendor::query()->findOrFail($validated['commission_vendor_id']);
        $vendor->forceFill([
            'commission_percent' => round((float) $validated['commission_percent'], 2),
        ])->save();

        app(AdminAuditLogger::class)->log('vendor.commission_updated', $vendor, [
            'commission_percent' => (string) $vendor->commission_percent,
        ]);
        session()->flash('status', __('Commission for :name is now :percent%.', [
            'name' => $vendor->name,
            'percent' => $validated['commission_percent'],
        ]));
    }

    public function render(): View
    {
        return view('livewire.admin.payouts.index', [
            'requests' => PayoutRequest::query()
                ->with(['vendor', 'requestedBy'])
                ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
                ->latest()
                ->paginate(20),
            'vendors' => Vendor::query()->orderBy('name')->get(),
            'pendingCount' => PayoutRequest::query()->where('status', 'pending')->count(),
        ]);
    }

    private function findRequest(string $publicId): PayoutRequest
    {
        return PayoutRequest::query()
            ->with('vendor')
            ->where('public_id', $publicId)
            ->firstOrFail();
    }
}
