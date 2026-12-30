<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-7xl items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-8">
            <p class="text-sm font-semibold text-orange-600">Account recovery</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Choose a new password</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Use at least 10 characters. You will sign in again with the new password.</p>
        </div>

        <form wire:submit="resetPassword" class="space-y-5">
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">New password</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirm new password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="resetPassword">Reset password</span>
                <span wire:loading wire:target="resetPassword">Resetting…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            <a href="{{ route('password.request') }}" class="font-semibold text-orange-600 hover:text-orange-700">Request a new reset link</a>
        </p>
    </section>
</div>
