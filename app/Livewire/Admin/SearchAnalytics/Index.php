<?php

namespace App\Livewire\Admin\SearchAnalytics;

use App\Domain\Analytics\Models\SearchLog;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * What shoppers searched for, and what they searched for in vain.
 */
#[Layout('layouts.app')]
#[Title('Search analytics')]
final class Index extends Component
{
    use AuthorizesAdmin;

    public function render(): View
    {
        $topSearches = SearchLog::query()
            ->selectRaw('term, COUNT(*) as searches, AVG(results_count) as avg_results, MAX(created_at) as last_searched_at')
            ->groupBy('term')
            ->orderByDesc('searches')
            ->limit(20)
            ->get();

        $zeroResultSearches = SearchLog::query()
            ->selectRaw('term, COUNT(*) as searches, MAX(created_at) as last_searched_at')
            ->where('results_count', 0)
            ->groupBy('term')
            ->orderByDesc('searches')
            ->limit(20)
            ->get();

        return view('livewire.admin.search-analytics.index', [
            'topSearches' => $topSearches,
            'zeroResultSearches' => $zeroResultSearches,
            'totalSearches' => SearchLog::query()->count(),
            'zeroResultCount' => SearchLog::query()->where('results_count', 0)->count(),
        ]);
    }
}
