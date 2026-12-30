<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-7xl items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md card p-6 sm:p-8">
        <div class="mb-8">
            <p class="eyebrow">{{ __('Account recovery') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Forgot your password?') }}</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('Enter your email address and we will send you a link to choose a new password.') }}</p>
        </div>

        @if ($status)
            <div role="status" class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $status }}</div>
        @endif

        <form wire:submit="sendResetLink" class="space-y-5">
            <div>
                <label for="email" class="label">{{ __('Email address') }}</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" required autofocus placeholder="you@example.com"
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="flex w-full items-center justify-center rounded-full bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="sendResetLink">{{ __('Email password reset link') }}</span>
                <span wire:loading wire:target="sendResetLink">{{ __('Sending…') }}</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            {{ __('Remembered it?') }}
            <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ __('Back to sign in') }}</a>
        </p>
    </section>
</div>
