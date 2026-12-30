<?php

namespace App\Livewire\Checkout;

use App\Application\GiftCards\GiftCardService;
use App\Application\Loyalty\LoyaltyService;
use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Application\Promotions\CouponService;
use App\Application\Shipping\ShippingService;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Exceptions\EmptyCartException;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Checkout')]
final class Checkout extends Component
{
    public ?int $address_id = null;

    public bool $use_new_address = false;

    public string $recipient_name = '';

    public string $phone = '';

    public string $country_code = 'EG';

    public ?string $state = null;

    public string $city = '';

    public ?string $postal_code = null;

    public string $address_line_1 = '';

    public ?string $address_line_2 = null;

    public bool $save_address = true;

    public string $payment_method = 'cash_on_delivery';

    public ?string $notes = null;

    public string $coupon_code = '';

    public ?string $applied_coupon_code = null;

    public int $loyalty_points = 0;

    public string $gift_card_code = '';

    public ?string $applied_gift_card_code = null;

    public function mount(): ?RedirectResponse
    {
        $user = $this->user();

        if (app(CartService::class)->isEmpty()) {
            session()->flash('status', __('Your cart is empty. Add something first.'));

            return redirect()->route('cart.index');
        }

        $default = $user->addresses()
            ->orderByDesc('is_default_shipping')
            ->orderBy('id')
            ->first();

        if ($default !== null) {
            $this->address_id = $default->getKey();
        } else {
            $this->use_new_address = true;
            $this->recipient_name = $user->name;
        }

        return null;
    }

    public function updatedAddressId(): void
    {
        $this->use_new_address = false;
    }

    public function updatedCouponCode(): void
    {
        if ($this->applied_coupon_code !== null
            && app(CouponService::class)->normalizeCode($this->coupon_code) !== $this->applied_coupon_code) {
            $this->applied_coupon_code = null;
        }
    }

    public function applyCoupon(): void
    {
        $this->resetValidation('coupon_code');

        // Slow down guessing coupon codes.
        $throttleKey = 'coupon-apply|'.$this->user()->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Too many coupon attempts. Wait a minute and try again.',
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $coupon = app(CouponService::class)->findUsable($this->coupon_code, $this->user());
            $this->previewDiscount($coupon->code);
        } catch (ValidationException $exception) {
            $this->applied_coupon_code = null;
            throw $exception;
        }

        $this->applied_coupon_code = $coupon->code;
        $this->coupon_code = $coupon->code;
    }

    public function updatedGiftCardCode(): void
    {
        if ($this->applied_gift_card_code !== null
            && app(GiftCardService::class)->normalizeCode($this->gift_card_code) !== $this->applied_gift_card_code) {
            $this->applied_gift_card_code = null;
        }
    }

    public function applyGiftCard(): void
    {
        $this->resetValidation('gift_card_code');

        $throttleKey = 'gift-card-apply|'.$this->user()->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            throw ValidationException::withMessages([
                'gift_card_code' => __('Too many gift card attempts. Wait a minute and try again.'),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $card = app(GiftCardService::class)->findUsable($this->gift_card_code);
        } catch (ValidationException $exception) {
            $this->applied_gift_card_code = null;
            throw $exception;
        }

        $this->applied_gift_card_code = $card->code;
        $this->gift_card_code = $card->code;
    }

    public function removeGiftCard(): void
    {
        $this->gift_card_code = '';
        $this->applied_gift_card_code = null;
        $this->resetValidation('gift_card_code');
    }

    public function removeCoupon(): void
    {
        $this->coupon_code = '';
        $this->applied_coupon_code = null;
        $this->resetValidation('coupon_code');
    }

    public function placeOrder(): ?RedirectResponse
    {
        $user = $this->user();

        $rules = [
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'loyalty_points' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];

        if ($this->use_new_address) {
            $rules += [
                'recipient_name' => ['required', 'string', 'max:150'],
                'phone' => ['required', 'string', 'max:32'],
                'country_code' => ['required', 'string', 'size:2'],
                'state' => ['nullable', 'string', 'max:120'],
                'city' => ['required', 'string', 'max:120'],
                'postal_code' => ['nullable', 'string', 'max:24'],
                'address_line_1' => ['required', 'string', 'max:255'],
                'address_line_2' => ['nullable', 'string', 'max:255'],
            ];
        } else {
            $rules['address_id'] = [
                'required',
                'integer',
                Rule::exists('addresses', 'id')->where('user_id', $user->getKey()),
            ];
        }

        $validated = $this->validate($rules);

        if ($this->use_new_address) {
            $address = new Address([
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'country_code' => strtoupper($validated['country_code']),
                'state' => $validated['state'] ?? null,
                'city' => $validated['city'],
                'postal_code' => $validated['postal_code'] ?? null,
                'address_line_1' => $validated['address_line_1'],
                'address_line_2' => $validated['address_line_2'] ?? null,
            ]);
            $address->user_id = $user->getKey();

            if ($this->save_address) {
                $address->is_default_shipping = ! $user->addresses()->exists();
                $address->is_default_billing = $address->is_default_shipping;
                $address->save();
            }
        } else {
            $address = $user->addresses()->findOrFail($validated['address_id']);
        }

        try {
            $orders = app(PlaceOrderAction::class)->execute(
                $user,
                $address,
                PaymentMethod::from($validated['payment_method']),
                $validated['notes'] ?? null,
                $this->applied_coupon_code ?? (trim($this->coupon_code) !== '' ? $this->coupon_code : null),
                max(0, $this->loyalty_points),
                $this->applied_gift_card_code ?? (trim($this->gift_card_code) !== '' ? $this->gift_card_code : null),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError(
                    in_array($field, ['coupon_code', 'gift_card_code', 'loyalty_points'], true)
                        ? $field
                        : 'checkout',
                    $messages[0],
                );
            }

            return null;
        } catch (EmptyCartException|InsufficientStockException $exception) {
            $this->addError('checkout', $exception->getMessage());

            return null;
        }

        session()->flash('status', $orders->count() === 1
            ? 'Thank you. Your order '.$orders->first()->reference().' has been placed.'
            : 'Thank you. Your items were split into '.$orders->count().' orders, one per store.');

        return $orders->count() === 1
            ? redirect()->route('orders.show', ['order' => $orders->first()->public_id])
            : redirect()->route('orders.index');
    }

    public function render(): View
    {
        $cart = app(CartService::class);

        $couponPreview = null;
        $couponPreviewError = null;

        if ($this->applied_coupon_code !== null) {
            try {
                $couponPreview = $this->previewDiscount($this->applied_coupon_code);
            } catch (ValidationException $exception) {
                $couponPreviewError = $exception->errors()['coupon_code'][0] ?? 'That coupon cannot be used with this cart.';
            }
        }

        $loyalty = app(LoyaltyService::class);
        $subtotalMinor = (int) array_sum($cart->totalsByCurrency());
        $usablePoints = 0;

        if ($this->loyalty_points > 0 && $loyalty->balance($this->user()) > 0) {
            $usablePoints = $loyalty->usablePoints($this->user(), $this->loyalty_points, $subtotalMinor);
        }

        $totalsByCurrency = $cart->totalsByCurrency();
        $shippingPreview = $this->previewShipping($couponPreview);
        $loyaltyDiscountMinor = $loyalty->discountForPoints($usablePoints);

        // Share the points discount across currencies the same way
        // order placement shares it across stores.
        $loyaltyByCurrency = [];

        foreach ($totalsByCurrency as $currency => $minor) {
            $loyaltyByCurrency[$currency] = $subtotalMinor > 0
                ? intdiv($loyaltyDiscountMinor * $minor, $subtotalMinor)
                : 0;
        }

        if ($loyaltyByCurrency !== []) {
            $loyaltyByCurrency[array_key_first($loyaltyByCurrency)]
                += $loyaltyDiscountMinor - array_sum($loyaltyByCurrency);
        }

        $giftCardPreview = null;

        if ($this->applied_gift_card_code !== null) {
            try {
                $card = app(GiftCardService::class)->findUsable($this->applied_gift_card_code);
                $payableMinor = ($totalsByCurrency[$card->currency] ?? 0)
                    - ($couponPreview !== null && $couponPreview['currency'] === $card->currency
                        ? $couponPreview['discount_minor']
                        : 0)
                    - ($loyaltyByCurrency[$card->currency] ?? 0)
                    + collect($shippingPreview)->where('currency', $card->currency)->sum('fee_minor');

                $giftCardPreview = [
                    'code' => $card->code,
                    'currency' => $card->currency,
                    'balance_minor' => $card->balance_minor,
                    'amount_minor' => min($card->balance_minor, max(0, $payableMinor)),
                ];
            } catch (ValidationException) {
                $giftCardPreview = null;
            }
        }

        return view('livewire.checkout.checkout', [
            'lines' => $cart->lines(),
            'totalsByCurrency' => $totalsByCurrency,
            'shippingPreview' => $shippingPreview,
            'couponPreview' => $couponPreview,
            'couponPreviewError' => $couponPreviewError,
            'loyaltyBalance' => $loyalty->balance($this->user()),
            'loyaltyUsablePoints' => $usablePoints,
            'loyaltyDiscountMinor' => $loyaltyDiscountMinor,
            'loyaltyByCurrency' => $loyaltyByCurrency,
            'loyaltyMaxPercent' => (int) config('shop.loyalty.max_redeem_percent', 20),
            'giftCardPreview' => $giftCardPreview,
            'addresses' => $this->user()->addresses()
                ->orderByDesc('is_default_shipping')
                ->orderBy('id')
                ->get(),
        ]);
    }

    /**
     * Discount the applied coupon would give this cart, grouped the
     * same way orders will be split at placement.
     *
     * @return array{code: string, currency: string, discount_minor: int}
     */
    private function previewDiscount(string $code): array
    {
        $coupons = app(CouponService::class);
        $coupon = $coupons->findUsable($code, $this->user());

        $eligibleSubtotals = app(CartService::class)->lines()
            ->filter(fn ($line): bool => $line->product->currency === $coupon->currency)
            ->groupBy(fn ($line): string => $line->product->vendor_id.'|'.$line->product->currency)
            ->map(fn ($vendorLines): int => (int) $vendorLines->sum(
                fn ($line): int => $line->lineTotalMinor(),
            ))
            ->all();

        $allocation = $coupons->allocate($coupon, $eligibleSubtotals);

        return [
            'code' => $coupon->code,
            'currency' => $coupon->currency,
            'discount_minor' => (int) array_sum($allocation),
        ];
    }

    /**
     * Delivery fee per store for the address currently chosen, priced
     * the same way order placement will price it. The coupon discount
     * is shared across eligible stores first, since the free-over
     * threshold looks at the discounted goods total.
     *
     * @param  array{code: string, currency: string, discount_minor: int}|null  $couponPreview
     * @return array<int, array{vendor_name: string, currency: string, fee_minor: int, zone_name: string|null}>
     */
    private function previewShipping(?array $couponPreview): array
    {
        if ($this->use_new_address) {
            $state = $this->state;
            $city = $this->city;
        } else {
            $address = $this->address_id !== null
                ? $this->user()->addresses()->find($this->address_id)
                : null;
            $state = $address?->state;
            $city = $address?->city;
        }

        $groups = app(CartService::class)->lines()
            ->groupBy(fn ($line): string => $line->product->vendor_id.'|'.$line->product->currency);

        $discountByGroup = [];

        if ($couponPreview !== null && $this->applied_coupon_code !== null) {
            try {
                $coupons = app(CouponService::class);
                $coupon = $coupons->findUsable($this->applied_coupon_code, $this->user());
                $eligibleSubtotals = $groups
                    ->filter(fn ($vendorLines): bool => $vendorLines->first()->product->currency === $coupon->currency)
                    ->map(fn ($vendorLines): int => (int) $vendorLines->sum(
                        fn ($line): int => $line->lineTotalMinor(),
                    ))
                    ->all();
                $discountByGroup = $coupons->allocate($coupon, $eligibleSubtotals);
            } catch (ValidationException) {
                $discountByGroup = [];
            }
        }

        $shipping = app(ShippingService::class);
        $preview = [];

        foreach ($groups as $groupKey => $vendorLines) {
            $first = $vendorLines->first();
            $subtotalMinor = (int) $vendorLines->sum(fn ($line): int => $line->lineTotalMinor());
            $discountMinor = (int) ($discountByGroup[$groupKey] ?? 0);

            $quote = $shipping->quote(
                $first->product->vendor_id,
                $first->product->currency,
                $state,
                $city,
                $subtotalMinor - $discountMinor,
            );

            $preview[] = [
                'vendor_name' => $first->product->vendor->name,
                'currency' => $first->product->currency,
                'fee_minor' => $quote['fee_minor'],
                'zone_name' => $quote['zone']?->name,
            ];
        }

        return $preview;
    }

    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
