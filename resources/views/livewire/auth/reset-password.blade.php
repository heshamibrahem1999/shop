<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-7xl items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md card p-6 sm:p-8">
        <div class="mb-8">
            <p class="eyebrow">{{ __('Account recovery') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Choose a new password') }}</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('Use at least 10 characters. You will sign in again with the new password.') }}</p>
        </div>

        <form wire:submit="resetPassword" class="space-y-5">
            <div>
                <label for="email" class="label">{{ __('Email address') }}</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="label">{{ __('New password') }}</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" required autofocus
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">{{ __('Confirm new password') }}</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required
                    class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="flex w-full items-center justify-center rounded-full bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="resetPassword">{{ __('Reset password') }}</span>
                <span wire:loading wire:target="resetPassword">{{ __('Resetting…') }}</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            <a href="{{ route('password.request') }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ __('Request a new reset link') }}</a>
        </p>
    </section>
</div>
