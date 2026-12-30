<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Verify your email')]
final class VerifyEmail extends Component
{
    public ?string $status = null;

    public function mount(): ?RedirectResponse
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasVerifiedEmail()) {
            return redirect()->intended($user->homeRoute());
        }

        return null;
    }

    public function resend(): void
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasVerifiedEmail()) {
            $throttleKey = 'verification-resend|'.$user->getKey();

            if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                $this->status = "Please wait {$seconds} seconds before requesting another verification link.";

                return;
            }

            RateLimiter::hit($throttleKey, 60);
            $user->sendEmailVerificationNotification();
            $this->status = 'A new verification link has been sent to your email address.';
        }
    }

    public function render(): View
    {
        return view('livewire.auth.verify-email', [
            'email' => Auth::user()?->email,
        ]);
    }
}
