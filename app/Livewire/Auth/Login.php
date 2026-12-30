<?php

namespace App\Livewire\Auth;

use App\Application\Ordering\CartService;
use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sign in')]
final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public string $account_type = 'buyer';

    public function mount(Request $request): void
    {
        if ($request->query('type') === AccountType::Seller->value) {
            $this->account_type = AccountType::Seller->value;
        }
    }

    public function chooseAccountType(string $type): void
    {
        if (AccountType::tryFrom($type) !== null) {
            $this->account_type = $type;
        }
    }

    public function isSeller(): bool
    {
        return $this->account_type === AccountType::Seller->value;
    }

    public function authenticate(): RedirectResponse
    {
        $validated = $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $throttleKey = Str::transliterate(
            Str::lower($validated['email']).'|'.(string) request()->ip(),
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many sign-in attempts. Try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::guard('web')->attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $signedInUser = Auth::user();

        if ($signedInUser instanceof User) {
            app(CartService::class)->mergeGuestCartInto($signedInUser);
        }

        session()->regenerate();

        $user = Auth::user();

        return redirect()->intended($user instanceof User ? $user->homeRoute() : route('home'));
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }
}
