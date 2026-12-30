<?php

namespace App\Livewire\Admin\Questions;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Storefront\Models\ProductQuestion;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Moderation for product questions: hide or restore, or delete.
 */
#[Layout('layouts.app')]
#[Title('Admin questions')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $filter = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function toggleHidden(int $questionId): void
    {
        $question = ProductQuestion::query()->with('product')->findOrFail($questionId);
        $question->forceFill(['is_hidden' => ! $question->is_hidden])->save();

        app(AdminAuditLogger::class)->log(
            $question->is_hidden ? 'question.hidden' : 'question.unhidden',
            $question->product,
            ['question_id' => $question->getKey()],
        );

        session()->flash('status', $question->is_hidden
            ? __('Question hidden from the product page.')
            : __('Question is visible again.'));
    }

    public function delete(int $questionId): void
    {
        $question = ProductQuestion::query()->with('product')->findOrFail($questionId);

        app(AdminAuditLogger::class)->log('question.deleted', $question->product, [
            'question_id' => $question->getKey(),
        ]);

        $question->delete();
        session()->flash('status', __('Question deleted.'));
    }

    public function render(): View
    {
        return view('livewire.admin.questions.index', [
            'questions' => ProductQuestion::query()
                ->with(['product.vendor', 'user'])
                ->when($this->filter === 'unanswered', fn ($query) => $query->whereNull('answer'))
                ->when($this->filter === 'hidden', fn ($query) => $query->where('is_hidden', true))
                ->latest()
                ->paginate(20),
        ]);
    }
}
