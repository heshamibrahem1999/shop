<?php

namespace App\Livewire\Admin\Coupons;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Promotions\Models\Coupon;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin coupons')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function toggleActive(string $couponPublicId): void
    {
        $coupon = Coupon::query()->where('public_id', $couponPublicId)->firstOrFail();
        $coupon->forceFill(['is_active' => ! $coupon->is_active])->save();

        app(AdminAuditLogger::class)->log(
            $coupon->is_active ? 'coupon.activated' : 'coupon.deactivated',
            $coupon,
        );

        session()->flash('status', $coupon->is_active
            ? "Coupon {$coupon->code} is active again."
            : "Coupon {$coupon->code} has been deactivated.");
    }

    public function delete(string $couponPublicId): void
    {
        $coupon = Coupon::query()
            ->withCount('usages')
            ->where('public_id', $couponPublicId)
            ->firstOrFail();

        if ($coupon->usages_count > 0) {
            throw ValidationException::withMessages([
                'coupon' => "{$coupon->code} has already been used {$coupon->usages_count} time(s). Deactivate it instead of deleting so order history stays intact.",
            ]);
        }

        $couponCode = $coupon->code;
        $couponId = $coupon->getKey();
        $coupon->delete();

        app(AdminAuditLogger::class)->log('coupon.deleted', null, [
            'coupon_id' => $couponId,
        ], $couponCode);

        session()->flash('status', "Coupon {$coupon->code} deleted.");
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.coupons.index', [
            'coupons' => Coupon::query()
                ->withCount('usages')
                ->when($search !== '', fn ($query) => $query->where('code', 'like', '%'.$search.'%'))
                ->latest()
                ->paginate(15),
        ]);
    }
}
