<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="eyebrow">{{ __('Administration') }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Search analytics') }}</h1>
    @include('livewire.admin.partials.nav')

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Searches recorded') }}</p>
            <p class="stat-card__value">{{ number_format($totalSearches) }}</p>
        </section>
        <section class="stat-card">
            <p class="stat-card__label">{{ __('Searches with no results') }}</p>
            <p class="stat-card__value">{{ number_format($zeroResultCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Products shoppers wanted but could not find.') }}</p>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6" aria-labelledby="top-searches-title">
            <h2 id="top-searches-title" class="text-lg font-semibold text-slate-950">{{ __('Top searches') }}</h2>
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead><tr><th>{{ __('Term') }}</th><th>{{ __('Searches') }}</th><th>{{ __('Avg. results') }}</th></tr></thead>
                    <tbody>
                        @forelse ($topSearches as $row)
                            <tr wire:key="top-{{ $row->term }}">
                                <td class="font-medium text-slate-900">{{ $row->term }}</td>
                                <td>{{ number_format($row->searches) }}</td>
                                <td>{{ number_format((float) $row->avg_results, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-slate-500">{{ __('No searches recorded yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card p-6" aria-labelledby="zero-searches-title">
            <h2 id="zero-searches-title" class="text-lg font-semibold text-slate-950">{{ __('Zero-result searches') }}</h2>
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead><tr><th>{{ __('Term') }}</th><th>{{ __('Searches') }}</th><th>{{ __('Last searched') }}</th></tr></thead>
                    <tbody>
                        @forelse ($zeroResultSearches as $row)
                            <tr wire:key="zero-{{ $row->term }}">
                                <td class="font-medium text-slate-900">{{ $row->term }}</td>
                                <td>{{ number_format($row->searches) }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($row->last_searched_at)->translatedFormat('M j, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-slate-500">{{ __('Every search found something. Nice.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
