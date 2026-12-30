<?php

namespace App\Application\Reports;

use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Models\Order;
use Illuminate\Support\Carbon;

/**
 * Marketplace-wide daily series for the admin dashboard charts.
 * Revenue means money collected — delivered or paid orders, the same
 * definition as the dashboard totals and the store sales reports.
 *
 * Bucketing happens in PHP so day grouping behaves the same on
 * SQLite and MySQL.
 */
final class MarketplaceStatsService
{
    /**
     * @return array{
     *     days: array<int, array{label: string, date: string, orders: int}>,
     *     revenue_by_currency: array<string, array<int, array{label: string, date: string, revenue_minor: int}>>,
     *     top_stores: array<int, array{name: string, slug: string, orders: int, revenue_minor: int, currency: string}>
     * }
     */
    public function dailySeries(int $dayCount = 14): array
    {
        $startsAt = today()->subDays($dayCount - 1)->startOfDay();

        $orders = Order::query()
            ->where('created_at', '>=', $startsAt)
            ->with('vendor:id,name,slug')
            ->orderBy('created_at')
            ->get(['id', 'vendor_id', 'status', 'payment_status', 'currency', 'total_minor', 'created_at']);

        $days = [];
        for ($offset = 0; $offset < $dayCount; $offset++) {
            $date = $startsAt->copy()->addDays($offset);
            $days[$date->toDateString()] = [
                'label' => $date->translatedFormat('M j'),
                'date' => $date->toDateString(),
                'orders' => 0,
            ];
        }

        $revenue = [];
        $stores = [];

        foreach ($orders as $order) {
            $key = Carbon::parse($order->created_at)->toDateString();

            if (! isset($days[$key])) {
                continue;
            }

            if ($order->status !== OrderStatus::Cancelled) {
                $days[$key]['orders']++;
            }

            $collected = $order->status === OrderStatus::Delivered
                || $order->payment_status === 'paid';

            if (! $collected) {
                continue;
            }

            $revenue[$order->currency][$key] = ($revenue[$order->currency][$key] ?? 0)
                + (int) $order->total_minor;

            $storeKey = $order->vendor_id.'|'.$order->currency;
            $stores[$storeKey] ??= [
                'name' => $order->vendor?->name ?? '—',
                'slug' => $order->vendor?->slug ?? '',
                'orders' => 0,
                'revenue_minor' => 0,
                'currency' => $order->currency,
            ];
            $stores[$storeKey]['orders']++;
            $stores[$storeKey]['revenue_minor'] += (int) $order->total_minor;
        }

        $revenueByCurrency = [];
        foreach ($revenue as $currency => $byDay) {
            foreach ($days as $date => $day) {
                $revenueByCurrency[$currency][] = [
                    'label' => $day['label'],
                    'date' => $date,
                    'revenue_minor' => (int) ($byDay[$date] ?? 0),
                ];
            }
        }
        ksort($revenueByCurrency);

        $topStores = array_values($stores);
        usort($topStores, fn (array $a, array $b): int => $b['revenue_minor'] <=> $a['revenue_minor']);

        return [
            'days' => array_values($days),
            'revenue_by_currency' => $revenueByCurrency,
            'top_stores' => array_slice($topStores, 0, 5),
        ];
    }
}
