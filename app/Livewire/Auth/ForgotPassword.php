<?php

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Reset your password')]
final class ForgotPassword extends Component
{
    public string $email = '';

    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        // Limit reset emails per address and IP so the form cannot be
        // used to flood an inbox. The message stays generic either way.
        $throttleKey = 'password-reset-link|'.$this->email.'|'.request()->ip();

        if (! RateLimiter::tooManyAttempts($throttleKey, 5)) {
            RateLimiter::hit($throttleKey, 600);
            Password::sendResetLink(['email' => $this->email]);
        }

        // Always show the same message so the form cannot be used to
        // discover which email addresses have accounts.
        $this->status = 'If an account exists for that email address, we have sent a password reset link.';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
