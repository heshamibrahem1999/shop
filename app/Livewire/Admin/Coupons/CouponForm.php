<?php

namespace App\Livewire\Admin\Coupons;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Promotions\Enums\CouponType;
use App\Domain\Promotions\Models\Coupon;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Coupon')]
final class CouponForm extends Component
{
    use AuthorizesAdmin;

    public ?Coupon $coupon = null;

    public string $code = '';

    public string $type = 'percent';

    public ?int $percent_off = 10;

    public ?string $amount = null;

    public string $currency = 'EGP';

    public ?string $min_subtotal = null;

    public ?int $max_uses = null;

    public ?int $per_user_limit = null;

    public ?string $expires_at = null;

    public bool $is_active = true;

    public function mount(?Coupon $coupon = null): void
    {
        if ($coupon !== null && $coupon->exists) {
            $this->coupon = $coupon;
            $this->code = $coupon->code;
            $this->type = $coupon->type->value;
            $this->percent_off = $coupon->percent_off;
            $this->amount = $coupon->amount_minor === null
                ? null
                : $this->minorToDecimal($coupon->amount_minor);
            $this->currency = $coupon->currency;
            $this->min_subtotal = $coupon->min_subtotal_minor === null
                ? null
                : $this->minorToDecimal($coupon->min_subtotal_minor);
            $this->max_uses = $coupon->max_uses;
            $this->per_user_limit = $coupon->per_user_limit;
            $this->expires_at = $coupon->expires_at?->format('Y-m-d\TH:i');
            $this->is_active = $coupon->is_active;
        }
    }

    public function save(): RedirectResponse
    {
        $this->code = Str::upper(trim($this->code));

        $rules = [
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                Rule::unique('coupons', 'code')->ignore($this->coupon?->getKey()),
            ],
            'type' => ['required', Rule::enum(CouponType::class)],
            'currency' => ['required', 'string', Rule::in(['EGP', 'USD', 'SAR'])],
            'min_subtotal' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];

        if ($this->type === CouponType::Percent->value) {
            $rules['percent_off'] = ['required', 'integer', 'min:1', 'max:100'];
        } else {
            $rules['amount'] = ['required', 'numeric', 'gt:0'];
        }

        $validated = $this->validate($rules);

        $attributes = [
            'code' => $validated['code'],
            'type' => $validated['type'],
            'percent_off' => $validated['type'] === CouponType::Percent->value
                ? $validated['percent_off']
                : null,
            'amount_minor' => $validated['type'] === CouponType::Fixed->value
                ? $this->decimalToMinor($validated['amount'], $validated['currency'])
                : null,
            'currency' => $validated['currency'],
            'min_subtotal_minor' => empty($validated['min_subtotal'])
                ? null
                : $this->decimalToMinor($validated['min_subtotal'], $validated['currency']),
            'max_uses' => $validated['max_uses'] ?? null,
            'per_user_limit' => $validated['per_user_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->coupon !== null) {
            $this->coupon->update($attributes);
            app(AdminAuditLogger::class)->log('coupon.updated', $this->coupon, [
                'type' => $attributes['type'],
                'currency' => $attributes['currency'],
                'is_active' => $attributes['is_active'],
            ]);
            $message = 'Coupon updated.';
        } else {
            $coupon = Coupon::query()->create($attributes);
            app(AdminAuditLogger::class)->log('coupon.created', $coupon, [
                'type' => $attributes['type'],
                'currency' => $attributes['currency'],
            ]);
            $message = 'Coupon created.';
        }

        session()->flash('status', $message);

        return redirect()->route('admin.coupons.index');
    }

    public function render(): View
    {
        return view('livewire.admin.coupons.form', [
            'types' => CouponType::cases(),
        ]);
    }

    private function decimalToMinor(string $amount, string $currency): int
    {
        return Money::of($amount, $currency)->getMinorAmount()->toInt();
    }

    private function minorToDecimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
