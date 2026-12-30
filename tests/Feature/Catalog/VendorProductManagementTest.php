<?php

namespace Tests\Feature\Catalog;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorMembershipStatus;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Vendor\Products\Index as VendorProducts;
use App\Livewire\Vendor\Products\ProductForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VendorProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_vendor_owner_can_create_a_product(): void
    {
        [$owner, $vendor] = $this->createVendor(active: true);
        $category = Category::factory()->create();

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Wireless Headphones')
            ->set('slug', 'wireless-headphones')
            ->set('category_id', $category->getKey())
            ->set('sku', 'WH-1000')
            ->set('description', 'Noise cancelling over-ear headphones.')
            ->set('price', '60.50')
            ->set('compare_at_price', '100.00')
            ->set('currency', 'USD')
            ->set('stock_quantity', 25)
            ->set('status', ProductStatus::Active->value)
            ->call('save')
            ->assertRedirect(route('vendor.products.index', ['vendor' => $vendor->public_id]));

        $this->assertDatabaseHas('products', [
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones',
            'sku' => 'WH-1000',
            'price_minor' => 6050,
            'compare_at_price_minor' => 10000,
            'currency' => 'USD',
            'stock_quantity' => 25,
            'status' => ProductStatus::Active->value,
        ]);
    }

    public function test_vendor_owner_can_upload_a_product_image(): void
    {
        Storage::fake('public');

        [$owner, $vendor] = $this->createVendor(active: true);
        $category = Category::factory()->create();

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Table Lamp')
            ->set('slug', 'table-lamp')
            ->set('category_id', $category->getKey())
            ->set('price', '29.00')
            ->set('currency', 'USD')
            ->set('stock_quantity', 10)
            ->set('status', ProductStatus::Draft->value)
            ->set('image', UploadedFile::fake()->image('lamp.jpg', 400, 400))
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('slug', 'table-lamp')->firstOrFail();

        $this->assertNotNull($product->getFirstMedia('images'));
        $this->assertNotNull($product->imageUrl());
    }

    public function test_pending_vendor_can_save_a_draft_but_cannot_publish(): void
    {
        [$owner, $vendor] = $this->createVendor(active: false);
        $category = Category::factory()->create();

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Draft Product')
            ->set('slug', 'draft-product')
            ->set('category_id', $category->getKey())
            ->set('price', '10.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 5)
            ->set('status', ProductStatus::Active->value)
            ->call('save')
            ->assertHasErrors('status');

        $this->assertDatabaseCount('products', 0);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Draft Product')
            ->set('slug', 'draft-product')
            ->set('category_id', $category->getKey())
            ->set('price', '10.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 5)
            ->set('status', ProductStatus::Draft->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', [
            'slug' => 'draft-product',
            'status' => ProductStatus::Draft->value,
        ]);
    }

    public function test_vendor_owner_can_edit_and_delete_own_product(): void
    {
        [$owner, $vendor] = $this->createVendor(active: true);
        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'name' => 'Old Name',
            'price_minor' => 1000,
        ]);

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor, 'product' => $product])
            ->set('name', 'New Name')
            ->set('price', '15.25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->getKey(),
            'name' => 'New Name',
            'price_minor' => 1525,
        ]);

        Livewire::test(VendorProducts::class, ['vendor' => $vendor])
            ->assertSee('New Name')
            ->call('delete', $product->getKey());

        $this->assertDatabaseMissing('products', ['id' => $product->getKey()]);
    }

    public function test_vendor_cannot_see_edit_or_delete_another_vendors_product(): void
    {
        [$owner, $vendor] = $this->createVendor(active: true);
        [, $otherVendor] = $this->createVendor(active: true);
        $otherProduct = Product::factory()->create([
            'vendor_id' => $otherVendor->getKey(),
            'name' => 'Other Store Product',
        ]);

        $this->actingAs($owner);

        Livewire::test(VendorProducts::class, ['vendor' => $vendor])
            ->assertDontSee('Other Store Product');

        $this->get(route('vendor.products.edit', [
            'vendor' => $vendor->public_id,
            'product' => $otherProduct->public_id,
        ]))->assertNotFound();

        $this->get(route('vendor.products.index', ['vendor' => $otherVendor->public_id]))
            ->assertForbidden();

        Livewire::test(VendorProducts::class, ['vendor' => $vendor])
            ->call('delete', $otherProduct->getKey())
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $otherProduct->getKey()]);
    }

    public function test_member_without_catalog_role_cannot_manage_products(): void
    {
        [, $vendor] = $this->createVendor(active: true);
        $member = User::factory()->seller()->create();

        $vendor->memberships()->create([
            'user_id' => $member->getKey(),
            'status' => VendorMembershipStatus::Active,
            'joined_at' => now(),
        ]);

        $this->actingAs($member)
            ->get(route('vendor.products.index', ['vendor' => $vendor->public_id]))
            ->assertForbidden();
    }

    public function test_product_slug_and_sku_must_be_unique_within_the_vendor(): void
    {
        [$owner, $vendor] = $this->createVendor(active: true);
        $category = Category::factory()->create();

        Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'category_id' => $category->getKey(),
            'slug' => 'taken-slug',
            'sku' => 'TAKEN-1',
        ]);

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Copycat')
            ->set('slug', 'taken-slug')
            ->set('category_id', $category->getKey())
            ->set('sku', 'TAKEN-1')
            ->set('price', '10.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 1)
            ->set('status', ProductStatus::Draft->value)
            ->call('save')
            ->assertHasErrors(['slug', 'sku']);
    }

    /**
     * @return array{User, Vendor}
     */
    private function createVendor(bool $active): array
    {
        $owner = User::factory()->seller()->create();

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            new CreateVendorData(
                name: fake()->unique()->company(),
                slug: 'store-'.fake()->unique()->numberBetween(1000, 999999),
                defaultCurrency: 'EGP',
            ),
        );

        if ($active) {
            $vendor->update(['status' => VendorStatus::Active]);
        }

        return [$owner, $vendor->refresh()];
    }
}
