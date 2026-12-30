<?php

namespace App\Livewire\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Reviews\Models\ProductReview;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Reviews for one product. Only a buyer whose order containing the
 * product has been delivered may write one, and each buyer keeps a
 * single review per product that they can edit.
 */
final class ProductReviews extends Component
{
    public Product $product;

    public int $rating = 5;

    public ?string $title = null;

    public string $body = '';

    public bool $hasReview = false;

    public function mount(Product $product): void
    {
        $this->product = $product;

        $own = $this->ownReview();

        if ($own !== null) {
            $this->hasReview = true;
            $this->rating = $own->rating;
            $this->title = $own->title;
            $this->body = $own->body;
        }
    }

    public function submit(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'review' => 'Sign in to write a review.',
            ]);
        }

        $validated = $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:3', 'max:3000'],
        ]);

        $deliveredOrder = $this->deliveredOrderFor($user);

        if ($deliveredOrder === null) {
            throw ValidationException::withMessages([
                'review' => 'Only buyers who received this product can review it.',
            ]);
        }

        $review = ProductReview::query()->updateOrCreate(
            [
                'product_id' => $this->product->getKey(),
                'user_id' => $user->getKey(),
            ],
            [
                'order_id' => $deliveredOrder->getKey(),
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?: null,
                'body' => $validated['body'],
            ],
        );

        $this->hasReview = true;

        session()->flash('status', $review->is_hidden
            ? 'Your review was saved. It is currently hidden by moderation.'
            : 'Thanks — your review is live.');
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.storefront.product-reviews', [
            'product' => $this->product,
            'reviews' => $this->product->visibleReviews()
                ->with('user')
                ->latest()
                ->limit(20)
                ->get(),
            'averageRating' => $this->product->averageRating(),
            'reviewsCount' => $this->product->reviewsCount(),
            'canReview' => $user instanceof User && $this->deliveredOrderFor($user) !== null,
            'isSignedIn' => $user instanceof User,
        ]);
    }

    private function ownReview(): ?ProductReview
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return ProductReview::query()
            ->where('product_id', $this->product->getKey())
            ->where('user_id', $user->getKey())
            ->first();
    }

    private function deliveredOrderFor(User $user): ?Order
    {
        return Order::query()
            ->where('user_id', $user->getKey())
            ->where('status', OrderStatus::Delivered->value)
            ->whereHas('items', fn ($query) => $query
                ->where('product_id', $this->product->getKey()))
            ->latest()
            ->first();
    }
}
