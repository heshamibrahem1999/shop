<?php

namespace App\Livewire\Vendor\Products;

use App\Application\Catalog\InventoryService;
use App\Application\Catalog\ProductVariantService;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductOptionValue;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Sellers\Models\Vendor;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Options (Size, Color, ...) and the variant row for each
 * combination, with its own SKU, price and stock.
 */
#[Layout('layouts.app')]
#[Title('Product options')]
final class Variants extends Component
{
    use WithFileUploads;

    public Vendor $vendor;

    public Product $product;

    public string $new_group_name = '';

    /** @var array<int, string> group id => value being typed */
    public array $new_values = [];

    /** @var array<int, array{sku: ?string, price: ?string, delta: string, stock: int, is_active: bool}> */
    public array $variant_edits = [];

    public ?int $image_variant_id = null;

    public ?TemporaryUploadedFile $variant_image = null;

    public function mount(Vendor $vendor, Product $product): void
    {
        abort_unless($product->vendor_id === $vendor->getKey(), 404);
        Gate::authorize('update', $product);

        $this->vendor = $vendor;
        $this->product = $product;
        $this->loadVariantEdits();
    }

    public function addGroup(): void
    {
        Gate::authorize('update', $this->product);

        $validated = $this->validate([
            'new_group_name' => [
                'required', 'string', 'max:80',
                Rule::unique('product_option_groups', 'name')
                    ->where('product_id', $this->product->getKey()),
            ],
        ]);

        $this->product->optionGroups()->create([
            'name' => trim($validated['new_group_name']),
            'sort_order' => (int) $this->product->optionGroups()->max('sort_order') + 1,
        ]);

        $this->new_group_name = '';
        session()->flash('status', __('Option added. Add its values, then generate the combinations.'));
    }

    public function deleteGroup(int $groupId): void
    {
        Gate::authorize('update', $this->product);

        $group = $this->product->optionGroups()->with('values')->findOrFail($groupId);
        $this->deleteVariantsUsing($group->values->pluck('id')->all());
        $group->delete();

        app(InventoryService::class)->syncProductStock($this->product);
        $this->loadVariantEdits();
        session()->flash('status', __('Option removed.'));
    }

    public function addValue(int $groupId): void
    {
        Gate::authorize('update', $this->product);

        $group = $this->product->optionGroups()->findOrFail($groupId);
        $value = trim((string) ($this->new_values[$groupId] ?? ''));

        $this->validate(
            ['new_values.'.$groupId => ['required', 'string', 'max:80']],
            [],
            ['new_values.'.$groupId => __('value')],
        );

        if ($group->values()->where('value', $value)->exists()) {
            $this->addError('new_values.'.$groupId, __('That value already exists.'));

            return;
        }

        $group->values()->create([
            'value' => $value,
            'sort_order' => (int) $group->values()->max('sort_order') + 1,
        ]);

        $this->new_values[$groupId] = '';
    }

    public function deleteValue(int $valueId): void
    {
        Gate::authorize('update', $this->product);

        $value = ProductOptionValue::query()
            ->whereHas('group', fn ($query) => $query->where('product_id', $this->product->getKey()))
            ->findOrFail($valueId);

        $this->deleteVariantsUsing([$value->getKey()]);
        $value->delete();

        app(InventoryService::class)->syncProductStock($this->product);
        $this->loadVariantEdits();
        session()->flash('status', __('Value removed.'));
    }

    public function generate(): void
    {
        Gate::authorize('update', $this->product);

        $created = app(ProductVariantService::class)->generateCombinations($this->product);

        $this->loadVariantEdits();
        session()->flash('status', $created > 0
            ? __(':count variant combinations created. Set their prices and stock below.', ['count' => $created])
            : __('Every combination already has a variant.'));
    }

    public function saveVariant(int $variantId): void
    {
        Gate::authorize('update', $this->product);

        $variant = $this->product->variants()->findOrFail($variantId);
        $edit = $this->variant_edits[$variantId] ?? [];

        $this->validate([
            'variant_edits.'.$variantId.'.sku' => ['nullable', 'string', 'max:64'],
            'variant_edits.'.$variantId.'.price' => ['nullable', 'numeric', 'min:0'],
            'variant_edits.'.$variantId.'.delta' => ['nullable', 'numeric'],
            'variant_edits.'.$variantId.'.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $stockBefore = $variant->stock_quantity;
        $stockAfter = (int) $edit['stock'];

        $variant->forceFill([
            'sku' => trim((string) ($edit['sku'] ?? '')) ?: null,
            'price_minor' => ($edit['price'] ?? '') === '' || $edit['price'] === null
                ? null
                : Money::of((string) $edit['price'], $this->product->currency)->getMinorAmount()->toInt(),
            'price_delta_minor' => Money::of((string) ($edit['delta'] ?: '0'), $this->product->currency)
                ->getMinorAmount()->toInt(),
            'stock_quantity' => $stockAfter,
            'is_active' => (bool) ($edit['is_active'] ?? true),
        ])->save();

        $inventory = app(InventoryService::class);
        $inventory->syncProductStock($this->product);

        if ($stockAfter !== $stockBefore) {
            $inventory->record(
                $this->product,
                $variant,
                'manual',
                $stockAfter - $stockBefore,
                $stockAfter,
                auth()->user(),
                null,
                __('Variant stock updated'),
            );
        }

        session()->flash('status', __('Variant saved.'));
    }

    public function deleteVariant(int $variantId): void
    {
        Gate::authorize('update', $this->product);

        $this->product->variants()->findOrFail($variantId)->delete();
        app(InventoryService::class)->syncProductStock($this->product);
        $this->loadVariantEdits();
        session()->flash('status', __('Variant removed.'));
    }

    public function uploadVariantImage(): void
    {
        Gate::authorize('update', $this->product);

        $this->validate([
            'image_variant_id' => ['required', 'integer'],
            'variant_image' => [
                'required', 'image',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'dimensions:max_width=4000,max_height=4000',
                'max:4096',
            ],
        ]);

        $variant = $this->product->variants()->findOrFail($this->image_variant_id);
        $path = $this->variant_image->storeAs(
            'variants',
            Str::uuid().'.'.$this->variant_image->guessExtension(),
            'public',
        );
        $variant->forceFill(['image_path' => $path])->save();

        $this->variant_image = null;
        session()->flash('status', __('Variant image saved.'));
    }

    public function render(): View
    {
        return view('livewire.vendor.products.variants', [
            'groups' => $this->product->optionGroups()->with('values')->get(),
            'variants' => $this->product->variants()
                ->with('optionValues.group')
                ->orderBy('id')
                ->get(),
        ]);
    }

    /**
     * Removing an option or value removes the variants built on it,
     * so no half-described combination stays on sale.
     *
     * @param  array<int, int>  $valueIds
     */
    private function deleteVariantsUsing(array $valueIds): void
    {
        if ($valueIds === []) {
            return;
        }

        $this->product->variants()
            ->whereHas('optionValues', fn ($query) => $query
                ->whereIn('product_option_values.id', $valueIds))
            ->get()
            ->each(fn (ProductVariant $variant) => $variant->delete());
    }

    private function loadVariantEdits(): void
    {
        $this->variant_edits = $this->product->variants()->orderBy('id')->get()
            ->mapWithKeys(fn (ProductVariant $variant): array => [
                $variant->getKey() => [
                    'sku' => $variant->sku,
                    'price' => $variant->price_minor === null
                        ? null
                        : number_format($variant->price_minor / 100, 2, '.', ''),
                    'delta' => number_format($variant->price_delta_minor / 100, 2, '.', ''),
                    'stock' => $variant->stock_quantity,
                    'is_active' => $variant->is_active,
                ],
            ])->all();
    }
}
