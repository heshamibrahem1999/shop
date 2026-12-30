<?php

namespace App\Livewire\Checkout;

use App\Application\Ordering\CartService;
use App\Application\Ordering\PlaceOrderAction;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Ordering\Exceptions\EmptyCartException;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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

    public function mount(): ?RedirectResponse
    {
        $user = $this->user();

        if (app(CartService::class)->isEmpty()) {
            session()->flash('status', 'Your cart is empty. Add something first.');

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

    public function placeOrder(): ?RedirectResponse
    {
        $user = $this->user();

        $rules = [
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            );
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

        return view('livewire.checkout.checkout', [
            'lines' => $cart->lines(),
            'totalsByCurrency' => $cart->totalsByCurrency(),
            'addresses' => $this->user()->addresses()
                ->orderByDesc('is_default_shipping')
                ->orderBy('id')
                ->get(),
        ]);
    }

    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
