<?php

namespace App\Livewire\Vendor\Products;

use App\Application\Catalog\InventoryService;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Product')]
final class ProductForm extends Component
{
    use WithFileUploads;

    public Vendor $vendor;

    public ?Product $product = null;

    public string $name = '';

    public string $slug = '';

    public ?int $category_id = null;

    public ?string $sku = null;

    public ?string $description = null;

    public string $price = '';

    public ?string $compare_at_price = null;

    public string $currency = 'EGP';

    public int $stock_quantity = 0;

    public ?int $low_stock_threshold = null;

    public string $status = 'draft';

    public ?string $deal_price = null;

    public ?string $deal_starts_at = null;

    public ?string $deal_ends_at = null;

    public ?TemporaryUploadedFile $image = null;

    #[Locked]
    public bool $slugManuallyEdited = false;

    public function mount(Vendor $vendor, ?Product $product = null): void
    {
        $this->vendor = $vendor;

        if ($product !== null && $product->exists) {
            abort_unless($product->vendor_id === $vendor->getKey(), 404);

            Gate::authorize('update', $product);

            $this->product = $product;
            $this->name = $product->name;
            $this->slug = $product->slug;
            $this->slugManuallyEdited = true;
            $this->category_id = $product->category_id;
            $this->sku = $product->sku;
            $this->description = $product->description;
            $this->price = $this->minorToDecimal($product->price_minor);
            $this->compare_at_price = $product->compare_at_price_minor === null
                ? null
                : $this->minorToDecimal($product->compare_at_price_minor);
            $this->currency = $product->currency;
            $this->stock_quantity = $product->stock_quantity;
            $this->low_stock_threshold = $product->low_stock_threshold;
            $this->status = $product->status->value;
            $this->deal_price = $product->deal_price_minor === null
                ? null
                : $this->minorToDecimal($product->deal_price_minor);
            $this->deal_starts_at = $product->deal_starts_at?->format('Y-m-d\TH:i');
            $this->deal_ends_at = $product->deal_ends_at?->format('Y-m-d\TH:i');
        } else {
            Gate::authorize('create', [Product::class, $vendor]);

            $this->currency = $vendor->default_currency ?: 'EGP';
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

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'slug' => [
                'required',
                'string',
                'max:200',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')
                    ->where('vendor_id', $this->vendor->getKey())
                    ->ignore($this->product?->getKey()),
            ],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'sku' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('products', 'sku')
                    ->where('vendor_id', $this->vendor->getKey())
                    ->ignore($this->product?->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_at_price' => ['nullable', 'numeric', 'gt:price'],
            'currency' => ['required', 'string', Rule::in(['EGP', 'USD', 'SAR'])],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'deal_price' => ['nullable', 'numeric', 'gt:0', 'lt:price', 'required_with:deal_starts_at,deal_ends_at'],
            'deal_starts_at' => ['nullable', 'date', 'required_with:deal_price'],
            'deal_ends_at' => ['nullable', 'date', 'required_with:deal_price', 'after:deal_starts_at'],
            'image' => [
                'nullable',
                'image',
                // Raster formats only: SVG can carry scripts and is
                // never needed for a product photo.
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'dimensions:max_width=4000,max_height=4000',
                'max:4096',
            ],
        ];
    }

    public function save(): ?RedirectResponse
    {
        $validated = $this->validate();

        if (
            $validated['status'] === ProductStatus::Active->value
            && $this->vendor->status !== VendorStatus::Active
        ) {
            $this->addError('status', __('Your store must be active before products can be published. Save it as a draft for now.'));

            return null;
        }

        $attributes = [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?: null,
            'sku' => $validated['sku'] ?: null,
            'price_minor' => $this->decimalToMinor($validated['price'], $validated['currency']),
            'compare_at_price_minor' => empty($validated['compare_at_price'])
                ? null
                : $this->decimalToMinor($validated['compare_at_price'], $validated['currency']),
            'currency' => $validated['currency'],
            'stock_quantity' => $validated['stock_quantity'],
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? null,
            'status' => $validated['status'],
            'deal_price_minor' => empty($validated['deal_price'])
                ? null
                : $this->decimalToMinor($validated['deal_price'], $validated['currency']),
            'deal_starts_at' => empty($validated['deal_price']) ? null : ($validated['deal_starts_at'] ?? null),
            'deal_ends_at' => empty($validated['deal_price']) ? null : ($validated['deal_ends_at'] ?? null),
        ];

        if ($this->product !== null) {
            Gate::authorize('update', $this->product);
            $stockBefore = $this->product->stock_quantity;
            $hasVariants = $this->product->variants()->exists();

            // With variants, stock lives on the variants and the
            // product row only mirrors their total.
            if ($hasVariants) {
                unset($attributes['stock_quantity']);
            }

            $this->product->update($attributes);
            $product = $this->product;

            if (! $hasVariants && $product->stock_quantity !== $stockBefore) {
                app(InventoryService::class)->record(
                    $product,
                    null,
                    'manual',
                    $product->stock_quantity - $stockBefore,
                    $product->stock_quantity,
                    auth()->user(),
                    null,
                    __('Stock updated on the product form'),
                );
            }

            $message = 'Product updated.';
        } else {
            Gate::authorize('create', [Product::class, $this->vendor]);
            /** @var Product $product */
            $product = $this->vendor->products()->create($attributes);
            $message = 'Product created.';
        }

        if ($this->image !== null) {
            $product->clearMediaCollection('images');
            // Stored under a generated name, never the client's
            // original filename.
            $product->addMedia($this->image->getRealPath())
                ->usingFileName(Str::uuid().'.'.$this->image->guessExtension())
                ->toMediaCollection('images');
        }

        session()->flash('status', $message);

        return redirect()->route('vendor.products.index', ['vendor' => $this->vendor->public_id]);
    }

    public function render(): View
    {
        return view('livewire.vendor.products.form', [
            'categories' => Category::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'statuses' => ProductStatus::cases(),
        ]);
    }

    private function decimalToMinor(string $amount, string $currency): int
    {
        return Money::of($amount, $currency)->getMinorAmount()->toInt();
    }

    private function minorToDecimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
