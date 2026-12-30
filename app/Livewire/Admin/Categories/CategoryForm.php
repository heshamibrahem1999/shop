<?php

namespace App\Livewire\Admin\Categories;

use App\Application\Admin\AdminAuditLogger;
use App\Domain\Catalog\Models\Category;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Category')]
final class CategoryForm extends Component
{
    use AuthorizesAdmin;
    use WithFileUploads;

    public ?Category $category = null;

    public string $name = '';

    public string $slug = '';

    public ?int $parent_id = null;

    public bool $is_active = true;

    public int $sort_order = 0;

    public ?TemporaryUploadedFile $image = null;

    public bool $remove_image = false;

    #[Locked]
    public bool $slugManuallyEdited = false;

    public function mount(?Category $category = null): void
    {
        if ($category !== null && $category->exists) {
            $this->category = $category;
            $this->name = $category->name;
            $this->slug = $category->slug;
            $this->slugManuallyEdited = true;
            $this->parent_id = $category->parent_id;
            $this->is_active = $category->is_active;
            $this->sort_order = $category->sort_order;
        }
    }

    public function updatedName(): void
    {
        if (! $this->slugManuallyEdited) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugManuallyEdited = true;
    }

    public function save(): RedirectResponse
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($this->category?->getKey()),
            ],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => [
                'nullable',
                'image',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'dimensions:max_width=4000,max_height=4000',
                'max:4096',
            ],
            'remove_image' => ['boolean'],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        if ($this->category !== null && $parentId !== null) {
            if ($parentId === $this->category->getKey()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be its own parent.',
                ]);
            }

            if ($this->isDescendantOf($parentId, $this->category->getKey())) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be moved under one of its own sub-categories.',
                ]);
            }
        }

        $attributes = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'parent_id' => $parentId,
            'is_active' => $validated['is_active'],
            'sort_order' => $validated['sort_order'],
        ];

        if ($this->image !== null) {
            $stored = $this->image->store('categories', 'public');
            $attributes['image_path'] = 'storage/'.$stored;
            $this->deleteStoredImage($this->category?->image_path);
        } elseif ($this->remove_image) {
            $attributes['image_path'] = null;
            $this->deleteStoredImage($this->category?->image_path);
        }

        if ($this->category !== null) {
            $this->category->update($attributes);
            app(AdminAuditLogger::class)->log('category.updated', $this->category, [
                'slug' => $attributes['slug'],
                'is_active' => $attributes['is_active'],
            ]);
            $message = 'Category updated.';
        } else {
            $category = Category::query()->create($attributes);
            app(AdminAuditLogger::class)->log('category.created', $category, [
                'slug' => $attributes['slug'],
            ]);
            $message = 'Category created.';
        }

        session()->flash('status', $message);

        return redirect()->route('admin.categories.index');
    }

    public function render(): View
    {
        return view('livewire.admin.categories.form', [
            'parents' => Category::query()
                ->when($this->category !== null, fn ($query) => $query
                    ->whereKeyNot($this->category->getKey()))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    private function isDescendantOf(int $candidateId, int $ancestorId): bool
    {
        $current = Category::query()->find($candidateId);

        while ($current !== null && $current->parent_id !== null) {
            if ($current->parent_id === $ancestorId) {
                return true;
            }

            $current = Category::query()->find($current->parent_id);
        }

        return false;
    }

    private function deleteStoredImage(?string $imagePath): void
    {
        if ($imagePath !== null && str_starts_with($imagePath, 'storage/')) {
            Storage::disk('public')->delete(substr($imagePath, strlen('storage/')));
        }
    }
}
