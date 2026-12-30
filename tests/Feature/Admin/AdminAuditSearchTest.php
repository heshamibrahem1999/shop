<?php

namespace Tests\Feature\Admin;

use App\Domain\Admin\Models\AdminAuditLog;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Reviews\Models\ProductReview;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Audit\Index as AdminAudit;
use App\Livewire\Admin\Categories\CategoryForm;
use App\Livewire\Admin\Categories\Index as AdminCategories;
use App\Livewire\Admin\Coupons\CouponForm;
use App\Livewire\Admin\Coupons\Index as AdminCoupons;
use App\Livewire\Admin\Orders\Show as AdminOrderShow;
use App\Livewire\Admin\Products\Index as AdminProducts;
use App\Livewire\Admin\Reviews\Index as AdminReviews;
use App\Livewire\Admin\Search\Index as AdminSearch;
use App\Livewire\Admin\Vendors\Index as AdminVendors;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAuditSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_actions_are_written_to_the_audit_log(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Audit Admin']);
        $this->actingAs($admin);

        // Vendor approval.
        $vendor = Vendor::factory()->pending()->create(['name' => 'Pending Store']);
        Livewire::test(AdminVendors::class)->call('approve', $vendor->public_id)->assertHasNoErrors();

        // Product archive and restore.
        $product = Product::factory()->create(['vendor_id' => $vendor->getKey(), 'name' => 'Audited Lamp']);
        Livewire::test(AdminProducts::class)->call('archive', $product->public_id)->assertHasNoErrors();
        Livewire::test(AdminProducts::class)->call('restore', $product->public_id)->assertHasNoErrors();

        // Category create, update, delete.
        Livewire::test(CategoryForm::class)
            ->set('name', 'Audit Category')
            ->call('save')
            ->assertHasNoErrors();
        $category = Category::query()->where('name', 'Audit Category')->firstOrFail();
        Livewire::test(CategoryForm::class, ['category' => $category])
            ->set('name', 'Audit Category Renamed')
            ->call('save')
            ->assertHasNoErrors();
        Livewire::test(AdminCategories::class)->call('delete', $category->public_id)->assertHasNoErrors();

        // Coupon create, deactivate, delete.
        Livewire::test(CouponForm::class)
            ->set('code', 'AUDIT10')
            ->set('type', 'percent')
            ->set('percent_off', 10)
            ->call('save')
            ->assertHasNoErrors();
        $coupon = Coupon::query()->where('code', 'AUDIT10')->firstOrFail();
        Livewire::test(AdminCoupons::class)->call('toggleActive', $coupon->public_id)->assertHasNoErrors();
        Livewire::test(AdminCoupons::class)->call('delete', $coupon->public_id)->assertHasNoErrors();

        // Review hide, unhide, delete.
        $review = ProductReview::factory()->create(['product_id' => $product->getKey(), 'title' => 'Audited review']);
        Livewire::test(AdminReviews::class)->call('hide', $review->public_id)->assertHasNoErrors();
        Livewire::test(AdminReviews::class)->call('unhide', $review->public_id)->assertHasNoErrors();
        Livewire::test(AdminReviews::class)->call('delete', $review->public_id)->assertHasNoErrors();

        // Order status override.
        $order = Order::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'status' => OrderStatus::Pending,
        ]);
        Livewire::test(AdminOrderShow::class, ['order' => $order])
            ->call('updateStatus', 'confirmed')
            ->assertHasNoErrors();

        $actions = AdminAuditLog::query()->orderBy('id')->pluck('action')->all();

        $this->assertSame([
            'vendor.approved',
            'product.archived',
            'product.restored',
            'category.created',
            'category.updated',
            'category.deleted',
            'coupon.created',
            'coupon.deactivated',
            'coupon.deleted',
            'review.hidden',
            'review.unhidden',
            'review.deleted',
            'order.status_changed',
        ], $actions);

        $this->assertSame(
            [$admin->getKey()],
            AdminAuditLog::query()->distinct()->pluck('actor_id')->all(),
        );

        $vendorLog = AdminAuditLog::query()->where('action', 'vendor.approved')->firstOrFail();
        $this->assertSame('Pending Store', $vendorLog->subject_label);
        $this->assertSame(Vendor::class, $vendorLog->subject_type);
        $this->assertSame('pending', $vendorLog->meta['from_status']);
        $this->assertSame('active', $vendorLog->meta['to_status']);

        $orderLog = AdminAuditLog::query()->where('action', 'order.status_changed')->firstOrFail();
        $this->assertSame('Order '.$order->reference(), $orderLog->subject_label);
        $this->assertSame('confirmed', $orderLog->meta['to_status']);

        // Deleted subjects keep their label for the record.
        $deletedCoupon = AdminAuditLog::query()->where('action', 'coupon.deleted')->firstOrFail();
        $this->assertSame('AUDIT10', $deletedCoupon->subject_label);
        $this->assertNull($deletedCoupon->subject_type);
    }

    public function test_audit_page_filters_by_action_actor_and_subject(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Filter Admin', 'email' => 'filter@example.test']);
        $this->actingAs($admin);

        $vendor = Vendor::factory()->pending()->create(['name' => 'Filter Store']);
        Livewire::test(AdminVendors::class)->call('approve', $vendor->public_id);
        $product = Product::factory()->create(['vendor_id' => $vendor->getKey(), 'name' => 'Filter Lamp']);
        Livewire::test(AdminProducts::class)->call('archive', $product->public_id);

        Livewire::test(AdminAudit::class)
            ->assertSee('Vendor Approved')
            ->assertSee('Product Archived')
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 2)
            ->set('action', 'vendor.approved')
            ->assertSee('Filter Store')
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1)
            ->set('action', '')
            ->set('search', 'Filter Lamp')
            ->assertSee('Product Archived')
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1)
            ->set('search', '')
            ->set('actor', 'nobody')
            ->assertSee('No audit entries match');

        $buyer = User::factory()->buyer()->create();
        $this->actingAs($buyer);
        $this->get(route('admin.audit.index'))->assertForbidden();
        Livewire::test(AdminAudit::class)->assertForbidden();
    }

    public function test_unified_admin_search_covers_users_vendors_products_and_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create(['name' => 'Zebra Buyer', 'email' => 'zebra@example.test']);
        $vendor = Vendor::factory()->create(['name' => 'Zebra Store', 'status' => VendorStatus::Active]);
        $product = Product::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'name' => 'Zebra Lamp',
            'sku' => 'ZEBRA-1',
        ]);
        $order = Order::factory()->create([
            'vendor_id' => $vendor->getKey(),
            'user_id' => $buyer->getKey(),
            'recipient_name' => 'Zebra Buyer',
        ]);

        $this->actingAs($admin);
        Livewire::test(AdminSearch::class)
            ->assertSee('Type at least two characters')
            ->set('q', 'zebra')
            ->assertSee('Users (1)')
            ->assertSee('zebra@example.test')
            ->assertSee('Stores (1)')
            ->assertSee('Zebra Store')
            ->assertSee('Products (1)')
            ->assertSee('ZEBRA-1')
            ->assertSee('Orders (1)')
            ->assertSee('Order '.$order->reference())
            ->set('q', str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT))
            ->assertSee('Order '.$order->reference())
            ->set('q', 'nothing-matches-this')
            ->assertSee('Nothing matches');

        $this->get(route('admin.search.index'))->assertOk();

        $this->actingAs($buyer);
        $this->get(route('admin.search.index'))->assertForbidden();
        Livewire::test(AdminSearch::class)->assertForbidden();
    }
}
