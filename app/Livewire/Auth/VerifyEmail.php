<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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
