<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Categories\CategoryForm;
use App\Livewire\Admin\Categories\Index as AdminCategories;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Orders\Show as AdminOrderShow;
use App\Livewire\Admin\Products\Index as AdminProducts;
use App\Livewire\Admin\Vendors\Index as AdminVendors;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_open_the_admin_panel(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();

        foreach ([$buyer, $seller] as $user) {
            $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.vendors.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.products.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.orders.index'))->assertForbidden();
        }
    }

    public function test_admin_dashboard_shows_marketplace_stats(): void
    {
        $admin = User::factory()->admin()->create();
        Vendor::factory()->create(['name' => 'Pending Store', 'status' => VendorStatus::Pending]);
        Vendor::factory()->create(['name' => 'Active Store', 'status' => VendorStatus::Active]);
        Product::factory()->create(['status' => ProductStatus::Active]);
        Product::factory()->archived()->create();
        Order::factory()->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => 'paid',
            'currency' => 'EGP',
            'total_minor' => 25000,
            'subtotal_minor' => 25000,
        ]);
        Order::factory()->create(['status' => OrderStatus::Pending, 'total_minor' => 99900]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Marketplace overview')
            ->assertSee('Pending Store')
            ->assertSee('EGP 250');

        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->assertSee('Revenue collected')
            ->assertSee('Recent orders')
            ->assertSee('Recent vendors');
    }

    public function test_admin_can_approve_suspend_reject_and_reactivate_vendors(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = Vendor::factory()->pending()->create(['name' => 'Waiting Store']);
        $active = Vendor::factory()->create(['name' => 'Trading Store', 'status' => VendorStatus::Active]);

        $component = Livewire::actingAs($admin)
            ->test(AdminVendors::class)
            ->set('status', 'pending')
            ->assertSee('Waiting Store')
            ->assertDontSee('Trading Store')
            ->call('approve', $pending->public_id);

        $this->assertSame(VendorStatus::Active, $pending->fresh()->status);

        $component->call('suspend', $pending->public_id);
        $this->assertSame(VendorStatus::Suspended, $pending->fresh()->status);

        $component->call('reactivate', $pending->public_id);
        $this->assertSame(VendorStatus::Active, $pending->fresh()->status);

        $component->call('suspend', $pending->public_id)
            ->call('reject', $pending->public_id);
        $this->assertSame(VendorStatus::Rejected, $pending->fresh()->status);

        $component->call('reactivate', $pending->public_id);
        $this->assertSame(VendorStatus::Active, $pending->fresh()->status);

        // Invalid jumps are refused instead of silently applied.
        $component->call('approve', $pending->public_id)->assertHasErrors('vendor');
        $this->assertSame(VendorStatus::Active, $pending->fresh()->status);
        $this->assertSame(VendorStatus::Active, $active->fresh()->status);
    }

    public function test_admin_can_archive_and_restore_products(): void
    {
        $admin = User::factory()->admin()->create();
        $vendor = Vendor::factory()->create(['status' => VendorStatus::Active]);
        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'name' => 'Questionable Gadget',
            'status' => ProductStatus::Active,
        ]);
        $draft = Product::factory()->draft()->create(['vendor_id' => $vendor->getKey()]);

        $component = Livewire::actingAs($admin)
            ->test(AdminProducts::class)
            ->set('vendor', $vendor->public_id)
            ->assertSee('Questionable Gadget')
            ->call('archive', $product->public_id);

        $this->assertSame(ProductStatus::Archived, $product->fresh()->status);
        $this->get(route('products.show', [
            'vendorSlug' => $vendor->slug,
            'productSlug' => $product->slug,
        ]))->assertNotFound();

        $component->call('archive', $product->public_id)->assertHasErrors('product');

        $component->call('restore', $product->public_id);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);

        // Drafts can be archived too, and restoring under a suspended
        // store parks the product as a draft instead of publishing it.
        $component->call('archive', $draft->public_id);
        $vendor->forceFill(['status' => VendorStatus::Suspended])->save();
        $component->call('restore', $draft->public_id);
        $this->assertSame(ProductStatus::Draft, $draft->fresh()->status);
    }

    public function test_admin_can_manage_categories_with_delete_protection(): void
    {
        $admin = User::factory()->admin()->create();
        $parent = Category::factory()->create(['name' => 'Home', 'slug' => 'home']);

        Livewire::actingAs($admin)
            ->test(CategoryForm::class)
            ->set('name', 'Kitchen Tools')
            ->set('slug', 'kitchen-tools')
            ->set('parent_id', $parent->getKey())
            ->set('sort_order', 5)
            ->set('is_active', true)
            ->call('save')
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'kitchen-tools')->firstOrFail();
        $this->assertSame($parent->getKey(), $category->parent_id);
        $this->assertSame(5, $category->sort_order);

        Livewire::actingAs($admin)
            ->test(CategoryForm::class, ['category' => $category])
            ->set('name', 'Kitchen & Dining')
            ->set('is_active', false)
            ->call('save')
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Kitchen & Dining', $category->fresh()->name);
        $this->assertFalse($category->fresh()->is_active);

        // Duplicate slugs and self-parenting are rejected.
        Livewire::actingAs($admin)
            ->test(CategoryForm::class)
            ->set('name', 'Copycat')
            ->set('slug', 'kitchen-tools')
            ->call('save')
            ->assertHasErrors('slug');

        Livewire::actingAs($admin)
            ->test(CategoryForm::class, ['category' => $category])
            ->set('parent_id', $category->getKey())
            ->call('save')
            ->assertHasErrors('parent_id');

        // A category holding products cannot be deleted.
        Product::factory()->create(['category_id' => $category->getKey()]);
        Livewire::actingAs($admin)
            ->test(AdminCategories::class)
            ->call('delete', $category->public_id)
            ->assertHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $category->getKey()]);

        // Neither can one with sub-categories.
        Livewire::actingAs($admin)
            ->test(AdminCategories::class)
            ->call('delete', $parent->public_id)
            ->assertHasErrors('category');

        $empty = Category::factory()->create(['name' => 'Empty Corner']);
        Livewire::actingAs($admin)
            ->test(AdminCategories::class)
            ->call('delete', $empty->public_id);
        $this->assertDatabaseMissing('categories', ['id' => $empty->getKey()]);
    }

    public function test_admin_can_view_orders_and_move_them_along_valid_transitions(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();

        $component = Livewire::actingAs($admin)
            ->test(AdminOrderShow::class, ['order' => $order])
            ->call('updateStatus', 'confirmed');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        // Skipping states is refused by the shared transition rules.
        $component->call('updateStatus', 'delivered')->assertHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_seeded_admin_account_can_sign_in_to_the_panel(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertNotNull($admin->email_verified_at);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }
}
