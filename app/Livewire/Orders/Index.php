<?php

namespace App\Livewire\Orders;

use App\Application\Storefront\RecentlyViewedService;
use App\Application\Storefront\RecommendationService;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('My orders')]
final class Index extends Component
{
    use WithPagination;

    public function render(): View
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return view('livewire.orders.index', [
            'orders' => $user->orders()
                ->with(['vendor', 'items'])
                ->latest()
                ->paginate(10),
            'recentlyViewedProducts' => app(RecentlyViewedService::class)->products(),
            'recommendedProducts' => app(RecommendationService::class)->forShopper(),
        ]);
    }
}
