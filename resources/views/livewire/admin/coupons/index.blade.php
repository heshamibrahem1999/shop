<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Coupons') }}</h1>
        <a href="{{ route('admin.coupons.create') }}" class="rounded-full bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">{{ __('Add coupon') }}</a>
    </div>
    @include('livewire.admin.partials.nav')

    @error('coupon')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search coupon codes') }}"
        class="mt-8 w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:max-w-xs">

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($coupons as $coupon)
                <li wire:key="admin-coupon-{{ $coupon->getKey() }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-mono font-bold text-slate-950">{{ $coupon->code }}</span>
                            <span class="text-sm font-semibold text-brand-700">{{ $coupon->describe() }}</span>
                            @if (! $coupon->is_active)
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ __('Inactive') }}</span>
                            @elseif ($coupon->isExpired())
                                <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">{{ __('Expired') }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ __('Active') }}</span>
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $coupon->currency }} orders
                            @if ($coupon->min_subtotal_minor) · min subtotal {{ \App\Support\Money\MoneyFormatter::formatMinor($coupon->min_subtotal_minor, $coupon->currency) }}@endif
                            · used {{ $coupon->usages_count }}{{ $coupon->max_uses ? ' of '.$coupon->max_uses : '' }} {{ __(Str::plural('time', $coupon->usages_count)) }}
                            @if ($coupon->per_user_limit) · max {{ $coupon->per_user_limit }} per buyer @endif
                            @if ($coupon->expires_at) · expires {{ $coupon->expires_at->translatedFormat('M j, Y, g:i a') }}@endif
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.coupons.edit', ['coupon' => $coupon->public_id]) }}"
                            class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Edit') }}</a>
                        <button type="button" wire:click="toggleActive('{{ $coupon->public_id }}')"
                            class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ $coupon->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                        <button type="button" wire:click="delete('{{ $coupon->public_id }}')" wire:confirm="{{ __('Delete coupon :code?', ['code' => $coupon->code]) }}"
                            class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Delete') }}</button>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No coupons yet. Create one for buyers to use at checkout.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $coupons->links() }}</div>
</div>
