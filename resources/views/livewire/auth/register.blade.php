<div class="mx-auto flex min-h-[calc(100vh-145px)] max-w-6xl items-center justify-center px-4 py-10 sm:px-6">
    <section class="grid w-full overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm lg:grid-cols-[0.9fr_1.1fr]">
        <aside @class([
            'hidden flex-col justify-between p-10 text-white lg:flex',
            'bg-gradient-to-br from-orange-500 to-amber-500' => ! $this->isSeller(),
            'bg-gradient-to-br from-slate-950 to-slate-800' => $this->isSeller(),
        ])>
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-white/70">
                    {{ $this->isSeller() ? 'Sell on Shop' : 'Shop with Shop' }}
                </p>
                <h2 class="mt-4 text-4xl font-bold leading-tight tracking-tight">
                    {{ $this->isSeller() ? 'Open your store and reach buyers everywhere.' : 'Everything you love, all in one place.' }}
                </h2>
                <ul class="mt-8 space-y-4 text-sm leading-6 text-white/85">
                    @if ($this->isSeller())
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Your own storefront, catalog and team workspace</li>
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Orders from buyers across the marketplace</li>
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Stores are reviewed before they start selling publicly</li>
                    @else
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Browse products from trusted local stores</li>
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Track every order from checkout to delivery</li>
                        <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-bold">✓</span> Pay cash on delivery, no card needed</li>
                    @endif
                </ul>
            </div>
            <p class="mt-10 text-xs text-white/60">One email address per account. You can verify it right after signing up.</p>
        </aside>

        <div class="p-6 sm:p-10">
            <div class="mb-7">
                <p @class([
                    'text-sm font-semibold',
                    'text-orange-600' => ! $this->isSeller(),
                    'text-slate-500' => $this->isSeller(),
                ])>{{ $this->isSeller() ? 'Seller account' : 'Buyer account' }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">
                    {{ $this->isSeller() ? 'Create your seller account' : 'Create your account' }}
                </h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    {{ $this->isSeller() ? 'Tell us about you and your store. Your store starts pending review.' : 'Shop, check out and follow your orders.' }}
                </p>
            </div>

            <div class="mb-7 grid grid-cols-2 gap-3" role="group" aria-label="Account type">
                <button type="button" wire:click="chooseAccountType('buyer')" aria-pressed="{{ $this->isSeller() ? 'false' : 'true' }}"
                    @class([
                        'rounded-2xl border-2 p-4 text-left transition',
                        'border-orange-500 bg-orange-50' => ! $this->isSeller(),
                        'border-slate-200 bg-white hover:border-slate-300' => $this->isSeller(),
                    ])>
                    <span class="block text-sm font-bold text-slate-950">I want to buy</span>
                    <span class="mt-1 block text-xs leading-5 text-slate-500">Shopping, checkout and orders</span>
                </button>
                <button type="button" wire:click="chooseAccountType('seller')" aria-pressed="{{ $this->isSeller() ? 'true' : 'false' }}"
                    @class([
                        'rounded-2xl border-2 p-4 text-left transition',
                        'border-slate-950 bg-slate-50' => $this->isSeller(),
                        'border-slate-200 bg-white hover:border-slate-300' => ! $this->isSeller(),
                    ])>
                    <span class="block text-sm font-bold text-slate-950">I want to sell</span>
                    <span class="mt-1 block text-xs leading-5 text-slate-500">Open a store on the marketplace</span>
                </button>
            </div>
            @error('account_type') <p class="mb-4 text-sm text-red-600">{{ $message }}</p> @enderror

            <form wire:submit="register" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Full name</label>
                        <input id="name" type="text" wire:model="name" autocomplete="name" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" type="email" wire:model="email" autocomplete="email" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($this->isSeller())
                    <fieldset class="space-y-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <legend class="px-1 text-sm font-bold text-slate-900">Your store</legend>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="store_name" class="mb-1.5 block text-sm font-medium text-slate-700">Store name</label>
                                <input id="store_name" type="text" wire:model.live.debounce.300ms="store_name" required placeholder="Cairo Living"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-slate-950 focus:ring-4 focus:ring-slate-200">
                                @error('store_name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="store_slug" class="mb-1.5 block text-sm font-medium text-slate-700">Store address</label>
                                <div class="flex items-center rounded-xl border border-slate-300 bg-white px-3.5 focus-within:border-slate-950 focus-within:ring-4 focus-within:ring-slate-200">
                                    <span class="text-sm text-slate-400">shop/</span>
                                    <input id="store_slug" type="text" wire:model="store_slug" required placeholder="cairo-living"
                                        class="w-full border-0 px-1 py-3 text-sm outline-none focus:ring-0">
                                </div>
                                @error('store_slug') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label for="store_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Store phone <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="store_phone" type="tel" wire:model="store_phone" autocomplete="tel"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-slate-950 focus:ring-4 focus:ring-slate-200">
                            @error('store_phone') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                        <input id="password" type="password" wire:model="password" autocomplete="new-password" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                        @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-slate-500">Use at least 10 characters.</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirm password</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled"
                    @class([
                        'flex w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold text-white transition disabled:cursor-wait disabled:opacity-60',
                        'bg-orange-500 hover:bg-orange-600' => ! $this->isSeller(),
                        'bg-slate-950 hover:bg-slate-800' => $this->isSeller(),
                    ])>
                    <span wire:loading.remove wire:target="register">{{ $this->isSeller() ? 'Create seller account and store' : 'Create buyer account' }}</span>
                    <span wire:loading wire:target="register">Creating account…</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Already registered?
                <a href="{{ route('login', $this->isSeller() ? ['type' => 'seller'] : []) }}" class="font-semibold text-orange-600 hover:text-orange-700">Sign in</a>
            </p>
        </div>
    </section>
</div>
