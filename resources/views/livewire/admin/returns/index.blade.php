<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Returns') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                'bg-slate-950 text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== '',
            ])>All ({{ (int) $counts->sum() }})</button>
            @foreach ($statuses as $returnStatus)
                <button type="button" wire:click="$set('status', '{{ $returnStatus->value }}')" @class([
                    'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                    'bg-slate-950 text-white' => $status === $returnStatus->value,
                    'border border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $status !== $returnStatus->value,
                ])>{{ $returnStatus->label() }} ({{ (int) ($counts[$returnStatus->value] ?? 0) }})</button>
            @endforeach
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search buyer, store or reason') }}"
            class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:ring-4 focus:ring-brand-100 sm:ms-auto sm:max-w-xs">
    </div>

    <section class="mt-6 overflow-hidden card">
        <ul class="divide-y divide-slate-100">
            @forelse ($returns as $return)
                <li wire:key="admin-return-{{ $return->public_id }}" class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-950">
                                Return {{ $return->reference() }}
                                <span class="font-normal text-slate-500">{{ __('· order') }}
                                    <a href="{{ route('admin.orders.show', ['order' => $return->order->public_id]) }}" class="font-semibold text-brand-700 transition hover:text-brand-800">{{ $return->order->reference() }}</a>
                                </span>
                            </p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $return->user->name }} ({{ $return->user->email }}) · {{ $return->vendor->name }} · {{ $return->created_at->translatedFormat('M j, Y') }}
                            </p>
                        </div>
                        <div class="text-end">
                            <span class="badge badge-brand">{{ $return->status->label() }}</span>
                            <p class="mt-1 text-sm font-bold text-slate-950">{{ $return->formattedRefundAmount() }} · {{ $return->refundStatusLabel() }}</p>
                        </div>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        {{ $return->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->join(', ') }}
                    </p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">Reason: {{ $return->reason }}</p>
                    @if ($return->vendor_note)
                        <p class="mt-1 text-sm leading-6 text-slate-500">Store note: {{ $return->vendor_note }}</p>
                    @endif
                    @if ($return->refund_note)
                        <p class="mt-1 text-sm leading-6 text-slate-500">Refund note: {{ $return->refund_note }}</p>
                    @endif
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">{{ __('No returns match this filter.') }}</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-6">{{ $returns->links() }}</div>
</div>
