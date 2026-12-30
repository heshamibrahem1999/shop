<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('admin.coupons.index') }}" class="text-sm font-medium text-slate-500 transition hover:text-slate-900">← Coupons</a>

    <div class="mt-6">
        <p class="text-sm font-semibold text-orange-600">Administration</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ $coupon ? 'Edit coupon' : 'Add coupon' }}</h1>
        <p class="mt-2 text-sm text-slate-500">A coupon discounts orders priced in its currency. When a cart splits across stores, the discount is shared in proportion to each store's subtotal.</p>
    </div>

    <form wire:submit="save" class="mt-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="code" class="mb-1.5 block text-sm font-medium text-slate-700">Code</label>
                <input id="code" type="text" wire:model="code" maxlength="64" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 font-mono text-sm uppercase outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="WELCOME10">
                @error('code') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="type" class="mb-1.5 block text-sm font-medium text-slate-700">Discount type</label>
                <select id="type" wire:model.live="type"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    @foreach ($types as $couponType)
                        <option value="{{ $couponType->value }}">{{ $couponType->label() }}</option>
                    @endforeach
                </select>
                @error('type') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            @if ($type === 'percent')
                <div>
                    <label for="percent_off" class="mb-1.5 block text-sm font-medium text-slate-700">Percent off</label>
                    <input id="percent_off" type="number" min="1" max="100" wire:model="percent_off" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                        placeholder="10">
                    @error('percent_off') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @else
                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">Amount off</label>
                    <input id="amount" type="number" step="0.01" min="0" wire:model="amount" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                        placeholder="50.00">
                    @error('amount') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="currency" class="mb-1.5 block text-sm font-medium text-slate-700">Currency</label>
                <select id="currency" wire:model="currency"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                    <option value="EGP">EGP — Egyptian Pound</option>
                    <option value="USD">USD — US Dollar</option>
                    <option value="SAR">SAR — Saudi Riyal</option>
                    <option value="AED">AED — UAE Dirham</option>
                </select>
                @error('currency') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="min_subtotal" class="mb-1.5 block text-sm font-medium text-slate-700">Minimum subtotal <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="min_subtotal" type="number" step="0.01" min="0" wire:model="min_subtotal"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="200.00">
                @error('min_subtotal') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="expires_at" class="mb-1.5 block text-sm font-medium text-slate-700">Expires at <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="expires_at" type="datetime-local" wire:model="expires_at"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100">
                @error('expires_at') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="max_uses" class="mb-1.5 block text-sm font-medium text-slate-700">Maximum uses <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="max_uses" type="number" min="1" wire:model="max_uses"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="100">
                @error('max_uses') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="per_user_limit" class="mb-1.5 block text-sm font-medium text-slate-700">Uses per buyer <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="per_user_limit" type="number" min="1" wire:model="per_user_limit"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-4 focus:ring-orange-100"
                    placeholder="1">
                @error('per_user_limit') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-end pb-1">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                    Active
                </label>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</a>
            <button type="submit" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $coupon ? 'Save changes' : 'Create coupon' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
