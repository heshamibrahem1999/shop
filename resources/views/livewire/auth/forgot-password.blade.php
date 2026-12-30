<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-7xl items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-8">
            <p class="text-sm font-semibold text-orange-600">Account recovery</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Forgot your password?</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Enter your email address and we will send you a link to choose a new password.</p>
        </div>

        @if ($status)
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $status }}</div>
        @endif

        <form wire:submit="sendResetLink" class="space-y-5">
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" required autofocus placeholder="you@example.com"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="sendResetLink">Email password reset link</span>
                <span wire:loading wire:target="sendResetLink">Sending…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Remembered it?
            <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:text-orange-700">Back to sign in</a>
        </p>
    </section>
</div>
