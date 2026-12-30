<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Payouts') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_0.6fr]">
        <section class="card p-6" aria-labelledby="payout-requests-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="payout-requests-title" class="text-lg font-semibold text-slate-950">
                    {{ __('Payout requests') }}
                    @if ($pendingCount > 0)
                        <span class="badge badge-deal ms-2">{{ __(':count waiting', ['count' => $pendingCount]) }}</span>
                    @endif
                </h2>
                <select wire:model.live="status" class="input w-full max-w-52" aria-label="{{ __('Status') }}">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="pending">{{ __('Pending') }}</option>
                    <option value="approved">{{ __('Approved') }}</option>
                    <option value="paid">{{ __('Paid') }}</option>
                    <option value="rejected">{{ __('Rejected') }}</option>
                </select>
            </div>

            <ul class="mt-5 divide-y divide-slate-100">
                @forelse ($requests as $request)
                    <li wire:key="admin-payout-{{ $request->getKey() }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $request->vendor->name }} · {{ $request->formattedAmount() }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ __('Requested by :name on :date', ['name' => $request->requestedBy?->name ?? '—', 'date' => $request->created_at->translatedFormat('M j, Y')]) }}
                                · {{ __(ucfirst($request->status)) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($request->status === 'pending')
                                <button type="button" wire:click="approve('{{ $request->public_id }}')" class="btn btn-primary min-h-9 px-4 py-1.5">{{ __('Approve') }}</button>
                                <button type="button" wire:click="reject('{{ $request->public_id }}')" wire:confirm="{{ __('Reject this payout request?') }}" class="btn btn-secondary min-h-9 px-4 py-1.5">{{ __('Reject') }}</button>
                            @elseif ($request->status === 'approved')
                                <button type="button" wire:click="markPaid('{{ $request->public_id }}')" wire:confirm="{{ __('Mark this payout as sent? The store balance will drop by this amount.') }}" class="btn btn-accent min-h-9 px-4 py-1.5">{{ __('Mark paid') }}</button>
                                <button type="button" wire:click="reject('{{ $request->public_id }}')" wire:confirm="{{ __('Reject this payout request?') }}" class="btn btn-secondary min-h-9 px-4 py-1.5">{{ __('Reject') }}</button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">{{ __('No payout requests.') }}</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $requests->links() }}</div>
        </section>

        <section class="card h-fit p-6" aria-labelledby="commission-title">
            <h2 id="commission-title" class="text-lg font-semibold text-slate-950">{{ __('Store commission') }}</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">
                {{ __('The percentage taken from a store\'s delivered orders. Changes apply to orders delivered from now on.') }}
            </p>
            <form wire:submit="saveCommission" class="mt-4 space-y-4">
                <div>
                    <label class="label" for="commission-vendor">{{ __('Store') }}</label>
                    <select id="commission-vendor" wire:model="commission_vendor_id" class="input">
                        <option value="">{{ __('Choose a store') }}</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->getKey() }}">{{ $vendor->name }} ({{ rtrim(rtrim(number_format((float) $vendor->commission_percent, 2, '.', ''), '0'), '.') }}%)</option>
                        @endforeach
                    </select>
                    @error('commission_vendor_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="commission-percent">{{ __('Commission %') }}</label>
                    <input id="commission-percent" type="number" step="0.01" min="0" max="100" wire:model="commission_percent" class="input">
                    @error('commission_percent') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary w-full">{{ __('Save commission') }}</button>
            </form>
        </section>
    </div>
</div>
