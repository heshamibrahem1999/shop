<?php

namespace App\Application\Reports;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use App\Domain\Ordering\Models\OrderItem;
use App\Domain\Sellers\Models\Vendor;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales reporting for one store. Revenue means money collected —
 * delivered or paid orders, the same definition as the admin
 * dashboard — while order counts exclude cancellations.
 *
 * Bucketing happens in PHP so day/week/month grouping behaves the
 * same on SQLite and MySQL.
 */
final class SalesReportService
{
    public const PERIODS = ['day', 'week', 'month'];

    /**
     * @return array{
     *     period: string,
     *     currency: string,
     *     buckets: array<int, array{label: string, orders: int, revenue_minor: int}>,
     *     orders_count: int,
     *     revenue_minor: int,
     *     average_order_minor: int,
     *     items_sold: int,
     *     delivered_rate: float,
     *     cancellation_rate: float,
     *     repeat_buyer_rate: float,
     *     top_products: Collection<int, OrderItem>
     * }
     */
    public function report(Vendor $vendor, string $period = 'day'): array
    {
        if (! in_array($period, self::PERIODS, true)) {
            $period = 'day';
        }

        $currency = $vendor->default_currency ?: 'EGP';
        [$startsAt, $bucketCount] = $this->window($period);

        $orders = Order::query()
            ->where('vendor_id', $vendor->getKey())
            ->where('currency', $currency)
            ->where('created_at', '>=', $startsAt)
            ->with('items')
            ->orderBy('created_at')
            ->get();

        $buckets = $this->emptyBuckets($period, $startsAt, $bucketCount);

        foreach ($orders as $order) {
            if ($order->created_at === null) {
                continue;
            }

            $key = $this->bucketKey($period, $order->created_at);

            if (! isset($buckets[$key])) {
                continue;
            }

            if ($order->status !== OrderStatus::Cancelled) {
                $buckets[$key]['orders']++;
            }

            if ($this->isCollected($order)) {
                $buckets[$key]['revenue_minor'] += $order->total_minor;
            }
        }

        $liveOrders = $orders->filter(
            fn (Order $order): bool => $order->status !== OrderStatus::Cancelled,
        );
        $collected = $orders->filter(fn (Order $order): bool => $this->isCollected($order));
        $revenueMinor = (int) $collected->sum('total_minor');
        $delivered = $orders->filter(
            fn (Order $order): bool => $order->status === OrderStatus::Delivered,
        )->count();
        $cancelled = $orders->count() - $liveOrders->count();

        $buyerOrderCounts = $liveOrders->groupBy('user_id')->map->count();
        $repeatBuyers = $buyerOrderCounts->filter(fn (int $count): bool => $count > 1)->count();

        return [
            'period' => $period,
            'currency' => $currency,
            'buckets' => array_values($buckets),
            'orders_count' => $liveOrders->count(),
            'revenue_minor' => $revenueMinor,
            'average_order_minor' => $collected->isEmpty()
                ? 0
                : (int) round($revenueMinor / $collected->count()),
            'items_sold' => (int) $liveOrders->sum(
                fn (Order $order): int => (int) $order->items->sum('quantity'),
            ),
            'delivered_rate' => $liveOrders->isEmpty() ? 0.0 : round($delivered / $liveOrders->count() * 100, 1),
            'cancellation_rate' => $orders->isEmpty() ? 0.0 : round($cancelled / $orders->count() * 100, 1),
            'repeat_buyer_rate' => $buyerOrderCounts->isEmpty()
                ? 0.0
                : round($repeatBuyers / $buyerOrderCounts->count() * 100, 1),
            'top_products' => $this->topProducts($vendor, $currency, $startsAt),
        ];
    }

    /**
     * Best sellers in the window by units, with collected revenue.
     *
     * @return Collection<int, OrderItem>
     */
    public function topProducts(Vendor $vendor, string $currency, Carbon $startsAt, int $limit = 5): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.vendor_id', $vendor->getKey())
            ->where('orders.currency', $currency)
            ->where('orders.created_at', '>=', $startsAt)
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('order_items.product_name')
            ->select([
                'order_items.product_name',
                DB::raw('sum(order_items.quantity) as units_sold'),
                DB::raw('sum(order_items.line_total_minor) as revenue_minor'),
            ])
            ->orderByDesc('units_sold')
            ->orderByDesc('revenue_minor')
            ->limit($limit)
            ->get();
    }

    private function isCollected(Order $order): bool
    {
        return $order->status === OrderStatus::Delivered || $order->payment_status === 'paid';
    }

    /**
     * @return array{Carbon, int} window start and bucket count
     */
    private function window(string $period): array
    {
        return match ($period) {
            'week' => [now()->startOfWeek()->subWeeks(11), 12],
            'month' => [now()->startOfMonth()->subMonths(11), 12],
            default => [now()->startOfDay()->subDays(13), 14],
        };
    }

    /**
     * @return array<string, array{label: string, orders: int, revenue_minor: int}>
     */
    private function emptyBuckets(string $period, Carbon $startsAt, int $count): array
    {
        $buckets = [];

        for ($index = 0; $index < $count; $index++) {
            $date = match ($period) {
                'week' => $startsAt->copy()->addWeeks($index),
                'month' => $startsAt->copy()->addMonths($index),
                default => $startsAt->copy()->addDays($index),
            };

            $buckets[$this->bucketKey($period, $date)] = [
                'label' => match ($period) {
                    'week' => 'Week of '.$date->format('M j'),
                    'month' => $date->format('M Y'),
                    default => $date->format('M j'),
                },
                'orders' => 0,
                'revenue_minor' => 0,
            ];
        }

        return $buckets;
    }

    private function bucketKey(string $period, CarbonInterface $date): string
    {
        return match ($period) {
            'week' => $date->copy()->startOfWeek()->toDateString(),
            'month' => $date->format('Y-m'),
            default => $date->toDateString(),
        };
    }
}
