<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Gift cards') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-6 lg:grid-cols-[0.7fr_1.3fr]">
        <section class="card h-fit p-6" aria-labelledby="create-card-title">
            <h2 id="create-card-title" class="text-lg font-semibold text-slate-950">{{ __('Create a gift card') }}</h2>
            <form wire:submit="create" class="mt-4 space-y-4">
                <div>
                    <label class="label" for="gift-code">{{ __('Code') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                    <input id="gift-code" type="text" wire:model="code" placeholder="{{ __('Leave empty to generate one') }}" class="input uppercase">
                    @error('code') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="gift-currency">{{ __('Currency') }}</label>
                    <select id="gift-currency" wire:model="currency" class="input">
                        @foreach (['EGP', 'USD', 'SAR', 'AED'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('currency') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="gift-amount">{{ __('Amount') }}</label>
                    <input id="gift-amount" type="number" step="0.01" min="0" wire:model="amount" class="input">
                    @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="gift-expiry">{{ __('Expires') }} <span class="font-normal text-slate-400">{{ __('(optional)') }}</span></label>
                    <input id="gift-expiry" type="date" wire:model="expires_at" class="input">
                    @error('expires_at') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary w-full">{{ __('Create gift card') }}</button>
            </form>
        </section>

        <section class="card p-6" aria-labelledby="cards-title">
            <h2 id="cards-title" class="text-lg font-semibold text-slate-950">{{ __('Cards') }}</h2>
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Balance') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Expires') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cards as $card)
                            <tr wire:key="gift-card-{{ $card->getKey() }}">
                                <td class="font-mono font-semibold text-slate-900">{{ $card->code }}</td>
                                <td>
                                    {{ $card->formattedBalance() }}
                                    <span class="block text-xs text-slate-500">{{ __('of :amount · :count uses', ['amount' => $card->formattedInitialBalance(), 'count' => $card->transactions_count]) }}</span>
                                </td>
                                <td>
                                    @if (! $card->is_active)
                                        <span class="badge bg-slate-100 text-slate-600">{{ __('Inactive') }}</span>
                                    @elseif ($card->expires_at && $card->expires_at->isPast())
                                        <span class="badge bg-red-50 text-red-700">{{ __('Expired') }}</span>
                                    @elseif ($card->balance_minor === 0)
                                        <span class="badge bg-amber-50 text-amber-800">{{ __('Spent') }}</span>
                                    @else
                                        <span class="badge bg-emerald-50 text-emerald-700">{{ __('Active') }}</span>
                                    @endif
                                </td>
                                <td>{{ $card->expires_at?->translatedFormat('M j, Y') ?? '—' }}</td>
                                <td>
                                    <button type="button" wire:click="toggleActive('{{ $card->public_id }}')" class="text-sm font-semibold text-brand-800 transition hover:text-brand-900">
                                        {{ $card->is_active ? __('Deactivate') : __('Activate') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-slate-500">{{ __('No gift cards yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $cards->links() }}</div>
        </section>
    </div>
</div>
