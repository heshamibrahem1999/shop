<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-7xl items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
            <svg viewBox="0 0 24 24" fill="none" class="h-7 w-7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Verify your email') }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            {{ __('We sent a verification link to') }} <span class="font-semibold text-slate-900">{{ $email }}</span>.
            Open it to confirm this address belongs to you.
            @if (auth()->user()?->isSeller())
                Your seller workspace opens as soon as your email is verified.
            @endif
        </p>

        @if ($status)
            <div role="status" class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-start text-sm text-emerald-800">{{ $status }}</div>
        @endif

        <button type="button" wire:click="resend" wire:loading.attr="disabled"
            class="mt-7 flex w-full items-center justify-center rounded-full bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-800 disabled:cursor-wait disabled:opacity-60">
            <span wire:loading.remove wire:target="resend">{{ __('Resend verification email') }}</span>
            <span wire:loading wire:target="resend">{{ __('Sending…') }}</span>
        </button>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="text-sm font-semibold text-slate-500 transition hover:text-slate-900">{{ __('Sign out') }}</button>
        </form>
    </section>
</div>
