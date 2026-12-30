<?php

namespace App\Livewire\Admin\Reviews;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Reviews\Models\ProductReview;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin reviews')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $visibility = '';

    #[Url]
    public string $search = '';

    public function updatedVisibility(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function hide(string $reviewPublicId): void
    {
        $review = $this->findReview($reviewPublicId);
        $review->forceFill(['is_hidden' => true])->save();

        app(AdminAuditLogger::class)->log('review.hidden', $review, [
            'product' => $review->product?->name,
            'rating' => $review->rating,
        ], $review->title ?: 'Review by '.$review->user?->name);

        session()->flash('status', __('Review hidden. It no longer shows on the product page or counts toward the rating.'));
    }

    public function unhide(string $reviewPublicId): void
    {
        $review = $this->findReview($reviewPublicId);
        $review->forceFill(['is_hidden' => false])->save();

        app(AdminAuditLogger::class)->log('review.unhidden', $review, [
            'product' => $review->product?->name,
            'rating' => $review->rating,
        ], $review->title ?: 'Review by '.$review->user?->name);

        session()->flash('status', __('Review restored to the product page.'));
    }

    public function delete(string $reviewPublicId): void
    {
        $review = $this->findReview($reviewPublicId);
        $reviewLabel = $review->title ?: 'Review by '.$review->user?->name;
        $reviewMeta = [
            'product' => $review->product?->name,
            'rating' => $review->rating,
            'review_id' => $review->getKey(),
        ];
        $review->delete();

        app(AdminAuditLogger::class)->log('review.deleted', null, $reviewMeta, $reviewLabel);

        session()->flash('status', __('Review deleted.'));
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.reviews.index', [
            'reviews' => ProductReview::query()
                ->with(['product.vendor', 'user'])
                ->when($this->visibility === 'visible', fn ($query) => $query->where('is_hidden', false))
                ->when($this->visibility === 'hidden', fn ($query) => $query->where('is_hidden', true))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('body', 'like', '%'.$search.'%')
                        ->orWhereHas('product', fn ($productQuery) => $productQuery
                            ->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%'));
                }))
                ->latest()
                ->paginate(15),
            'visibleCount' => ProductReview::query()->where('is_hidden', false)->count(),
            'hiddenCount' => ProductReview::query()->where('is_hidden', true)->count(),
        ]);
    }

    private function findReview(string $reviewPublicId): ProductReview
    {
        return ProductReview::query()->where('public_id', $reviewPublicId)->firstOrFail();
    }
}
