<?php

namespace App\Livewire\Vendor\Reviews;

use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Store reviews')]
final class Index extends Component
{
    use WithPagination;

    public Vendor $vendor;

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('view', $vendor);

        $this->vendor = $vendor;
    }

    public function render(): View
    {
        Gate::authorize('view', $this->vendor);

        $visible = $this->vendor->reviews()->where('product_reviews.is_hidden', false);

        return view('livewire.vendor.reviews.index', [
            'vendor' => $this->vendor,
            'reviews' => $this->vendor->reviews()
                ->with(['product', 'user'])
                ->latest('product_reviews.created_at')
                ->paginate(15),
            'averageRating' => ($average = (clone $visible)->avg('product_reviews.rating')) === null
                ? null
                : round((float) $average, 1),
            'reviewsCount' => (clone $visible)->count(),
        ]);
    }
}
