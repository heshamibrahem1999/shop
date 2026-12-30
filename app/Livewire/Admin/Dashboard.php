<?php

namespace App\Livewire\Admin;

use App\Application\Reports\MarketplaceStatsService;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Admin dashboard')]
final class Dashboard extends Component
{
    use AuthorizesAdmin;

    public function render(): View
    {
        $vendorCounts = Vendor::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $productCounts = Product::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $orderCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Revenue counts money actually collected: delivered orders and
        // any order already marked paid, grouped by currency.
        $revenueByCurrency = Order::query()
            ->where(function ($query): void {
                $query->where('status', OrderStatus::Delivered->value)
                    ->orWhere('payment_status', 'paid');
            })
            ->selectRaw('currency, sum(total_minor) as total')
            ->groupBy('currency')
            ->orderBy('currency')
            ->pluck('total', 'currency');

        return view('livewire.admin.dashboard', [
            'vendorStatuses' => VendorStatus::cases(),
            'vendorCounts' => $vendorCounts,
            'vendorsTotal' => (int) $vendorCounts->sum(),
            'productStatuses' => ProductStatus::cases(),
            'productCounts' => $productCounts,
            'productsTotal' => (int) $productCounts->sum(),
            'orderStatuses' => OrderStatus::cases(),
            'orderCounts' => $orderCounts,
            'ordersTotal' => (int) $orderCounts->sum(),
            'usersTotal' => User::query()->count(),
            'revenueByCurrency' => $revenueByCurrency,
            'stats' => app(MarketplaceStatsService::class)->dailySeries(),
            'recentOrders' => Order::query()
                ->with(['user', 'vendor', 'items'])
                ->latest()
                ->limit(8)
                ->get(),
            'recentVendors' => Vendor::query()
                ->with('createdBy')
                ->withCount('products')
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
