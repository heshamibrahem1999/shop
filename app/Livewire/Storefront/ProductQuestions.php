<?php

namespace App\Livewire\Storefront;

use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Questions and answers on a product page. Signed-in shoppers ask;
 * the store team answers; admins can hide questions from the
 * admin questions screen.
 */
final class ProductQuestions extends Component
{
    public Product $product;

    public string $question = '';

    /** @var array<int, string> question id => answer being typed */
    public array $answers = [];

    public function mount(Product $product): void
    {
        $this->product = $product;
    }

    public function ask(): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute('login');

            return;
        }

        $validated = $this->validate([
            'question' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->product->questions()->create([
            'user_id' => $user->getKey(),
            'question' => trim($validated['question']),
        ]);

        $this->question = '';
        session()->flash('status', __('Question posted. The store will answer here.'));
    }

    public function answer(int $questionId): void
    {
        $user = auth()->user();

        abort_unless(
            $user !== null && Gate::forUser($user)->allows('manageCatalog', $this->product->vendor),
            403,
        );

        $question = $this->product->questions()->findOrFail($questionId);

        $this->validate([
            'answers.'.$questionId => ['required', 'string', 'min:2', 'max:2000'],
        ], [], ['answers.'.$questionId => __('answer')]);

        $question->forceFill([
            'answer' => trim($this->answers[$questionId]),
            'answered_by_user_id' => $user->getKey(),
            'answered_at' => now(),
        ])->save();

        unset($this->answers[$questionId]);
        session()->flash('status', __('Answer posted.'));
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.storefront.product-questions', [
            'questions' => $this->product->questions()
                ->visible()
                ->with(['user', 'answeredBy'])
                ->latest()
                ->limit(50)
                ->get(),
            'canAnswer' => $user !== null
                && Gate::forUser($user)->allows('manageCatalog', $this->product->vendor),
        ]);
    }
}
