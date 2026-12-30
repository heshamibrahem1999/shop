<?php

namespace App\Livewire\Admin\Categories;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Catalog\Models\Category;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin categories')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(string $categoryPublicId): void
    {
        $category = Category::query()
            ->withCount(['products', 'children'])
            ->where('public_id', $categoryPublicId)
            ->firstOrFail();

        if ($category->products_count > 0) {
            throw ValidationException::withMessages([
                'category' => "{$category->name} still has {$category->products_count} product(s). Move or archive them before deleting the category.",
            ]);
        }

        if ($category->children_count > 0) {
            throw ValidationException::withMessages([
                'category' => "{$category->name} has sub-categories. Delete or re-parent them first.",
            ]);
        }

        $imagePath = $category->image_path;
        $categoryName = $category->name;
        $categorySlug = $category->slug;
        $categoryId = $category->getKey();
        $category->delete();

        app(AdminAuditLogger::class)->log('category.deleted', null, [
            'slug' => $categorySlug,
            'category_id' => $categoryId,
        ], $categoryName);

        if ($imagePath !== null && str_starts_with($imagePath, 'storage/')) {
            Storage::disk('public')->delete(substr($imagePath, strlen('storage/')));
        }

        session()->flash('status', "{$category->name} has been deleted.");
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.categories.index', [
            'categories' => Category::query()
                ->with('parent')
                ->withCount(['products', 'children'])
                ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }
}
