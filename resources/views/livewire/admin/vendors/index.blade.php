<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Vendors') }}</h1>
    @include('livewire.admin.partials.nav')

    @error('vendor')
        <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                'bg-slate-950 text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== '',
            ])>{{ __('All') }}</button>
            @foreach ($statuses as $vendorStatus)
                <button type="button" wire:click="$set('status', '{{ $vendorStatus->value }}')" @class([
                    'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $status === $vendorStatus->value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== $vendorStatus->value,
                ])>{{ $vendorStatus->label() }} ({{ $counts[$vendorStatus->value] ?? 0 }})</button>
            @endforeach
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search name, slug or email') }}"
            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:ms-auto sm:max-w-xs">
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($vendors as $vendor)
                <li wire:key="admin-vendor-{{ $vendor->getKey() }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-950">{{ $vendor->name }}</span>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $vendor->status->value === 'active',
                                'bg-amber-50 text-amber-700' => $vendor->status->value === 'pending',
                                'bg-red-50 text-red-700' => in_array($vendor->status->value, ['suspended', 'rejected'], true),
                            ])>{{ $vendor->status->label() }}</span>
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            shop/{{ $vendor->slug }}@if ($vendor->email) · {{ $vendor->email }}@endif
                            @if ($vendor->createdBy) · owner {{ $vendor->createdBy->name }} ({{ $vendor->createdBy->email }})@endif
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $vendor->products_count }} {{ __(Str::plural('product', $vendor->products_count)) }} ·
                            {{ $vendor->orders_count }} {{ __(Str::plural('order', $vendor->orders_count)) }} ·
                            {{ $vendor->memberships_count }} {{ __(Str::plural('member', $vendor->memberships_count)) }} ·
                            joined {{ $vendor->created_at->translatedFormat('M j, Y') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($vendor->status->value === 'pending')
                            <button type="button" wire:click="approve('{{ $vendor->public_id }}')" wire:confirm="{{ __('Approve :name? Its products can then be published.', ['name' => $vendor->name]) }}"
                                class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Approve') }}</button>
                            <button type="button" wire:click="reject('{{ $vendor->public_id }}')" wire:confirm="{{ __('Reject :name? The store will not be able to sell.', ['name' => $vendor->name]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Reject') }}</button>
                        @elseif ($vendor->status->value === 'active')
                            <button type="button" wire:click="suspend('{{ $vendor->public_id }}')" wire:confirm="{{ __('Suspend :name? Its products will disappear from the storefront.', ['name' => $vendor->name]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Suspend') }}</button>
                        @elseif ($vendor->status->value === 'suspended')
                            <button type="button" wire:click="reactivate('{{ $vendor->public_id }}')" wire:confirm="{{ __('Reactivate :name?', ['name' => $vendor->name]) }}"
                                class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Reactivate') }}</button>
                            <button type="button" wire:click="reject('{{ $vendor->public_id }}')" wire:confirm="{{ __('Reject :name permanently?', ['name' => $vendor->name]) }}"
                                class="rounded-2xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">{{ __('Reject') }}</button>
                        @elseif ($vendor->status->value === 'rejected')
                            <button type="button" wire:click="reactivate('{{ $vendor->public_id }}')" wire:confirm="{{ __('Reactivate :name after all?', ['name' => $vendor->name]) }}"
                                class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Reactivate') }}</button>
                        @endif
                        <a href="{{ route('admin.products.index', ['vendor' => $vendor->public_id]) }}"
                            class="rounded-2xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('Products') }}</a>
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No vendors match this filter.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $vendors->links() }}</div>
</div>
