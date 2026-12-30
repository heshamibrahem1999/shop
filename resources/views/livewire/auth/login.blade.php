<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-5xl items-center justify-center px-4 py-10 sm:px-6">
    <section class="grid w-full overflow-hidden card lg:grid-cols-[0.9fr_1.1fr]">
        <aside @class([
            'hidden flex-col justify-between p-10 text-white lg:flex',
            'bg-gradient-to-br from-brand-900 via-brand-700 to-teal-600' => ! $this->isSeller(),
            'bg-gradient-to-br from-slate-950 via-slate-900 to-brand-900' => $this->isSeller(),
        ])>
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-white/70">
                    {{ $this->isSeller() ? 'Seller workspace' : 'Welcome back' }}
                </p>
                <h2 class="mt-4 text-4xl font-bold leading-tight tracking-tight">
                    {{ $this->isSeller() ? 'Your store, your orders, your team.' : 'Pick up right where you left off.' }}
                </h2>
                <p class="mt-5 text-sm leading-6 text-white/85">
                    {{ $this->isSeller()
                        ? 'Sign in to manage your catalog, follow incoming orders and keep your store running.'
                        : 'Sign in to check out faster and follow your orders from our stores.' }}
                </p>
            </div>
            <p class="mt-10 text-xs text-white/60">
                {{ $this->isSeller() ? 'New to selling?' : 'Want to open a store?' }}
                <a href="{{ route('register', ['type' => $this->isSeller() ? 'seller' : 'buyer']) }}" class="font-semibold text-white underline underline-offset-4">{{ __('Create an account') }}</a>
            </p>
        </aside>

        <div class="p-6 sm:p-10">
            <div class="mb-7">
                <p @class([
                    'text-sm font-semibold',
                    'text-brand-700' => ! $this->isSeller(),
                    'text-slate-500' => $this->isSeller(),
                ])>{{ $this->isSeller() ? 'Seller sign in' : 'Buyer sign in' }}</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Sign in to Shop') }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    {{ $this->isSeller() ? 'Access your seller workspace.' : 'Access your orders and checkout.' }}
                </p>
            </div>

            <div class="mb-7 grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1" role="group" aria-label="{{ __('Account type') }}">
                <button type="button" wire:click="chooseAccountType('buyer')" aria-pressed="{{ $this->isSeller() ? 'false' : 'true' }}"
                    @class([
                        'rounded-2xl px-4 py-2.5 text-sm font-semibold transition',
                        'bg-white text-slate-950 shadow-sm' => ! $this->isSeller(),
                        'text-slate-500 hover:text-slate-900' => $this->isSeller(),
                    ])>{{ __('Buyer') }}</button>
                <button type="button" wire:click="chooseAccountType('seller')" aria-pressed="{{ $this->isSeller() ? 'true' : 'false' }}"
                    @class([
                        'rounded-2xl px-4 py-2.5 text-sm font-semibold transition',
                        'bg-slate-950 text-white shadow-sm' => $this->isSeller(),
                        'text-slate-500 hover:text-slate-900' => ! $this->isSeller(),
                    ])>{{ __('Seller') }}</button>
            </div>

            <form wire:submit="authenticate" class="space-y-5">
                <div>
                    <label for="email" class="label">{{ __('Email address') }}</label>
                    <input id="email" type="email" wire:model="email" autocomplete="email" required autofocus placeholder="you@example.com"
                        class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-slate-700">{{ __('Password') }}</label>
                        <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">{{ __('Forgot password?') }}</a>
                    </div>
                    <input id="password" type="password" wire:model="password" autocomplete="current-password" required placeholder="{{ __('Enter your password') }}"
                        class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-100">
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                    {{ __('Remember me') }}
                </label>

                <button type="submit" wire:loading.attr="disabled"
                    @class([
                        'flex w-full items-center justify-center rounded-full px-4 py-3 text-sm font-semibold text-white transition disabled:cursor-wait disabled:opacity-60',
                        'bg-brand-700 hover:bg-brand-800' => ! $this->isSeller(),
                        'bg-slate-950 hover:bg-slate-800' => $this->isSeller(),
                    ])>
                    <span wire:loading.remove wire:target="authenticate">{{ $this->isSeller() ? 'Sign in to seller workspace' : 'Sign in' }}</span>
                    <span wire:loading wire:target="authenticate">{{ __('Signing in…') }}</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                {{ __('Don\'t have an account?') }}
                <a href="{{ route('register', $this->isSeller() ? ['type' => 'seller'] : []) }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ __('Create one') }}</a>
            </p>
        </div>
    </section>
</div>
