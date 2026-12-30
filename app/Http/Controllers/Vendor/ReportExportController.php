<?php

namespace App\Http\Controllers\Vendor;

use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function orders(Request $request, Vendor $vendor): StreamedResponse
    {
        Gate::authorize('manageOrders', $vendor);

        $orders = Order::query()
            ->where('vendor_id', $vendor->getKey())
            ->with(['user', 'items'])
            ->latest()
            ->get();

        return $this->csv(
            $vendor->slug.'-orders.csv',
            ['Order', 'Placed at', 'Buyer', 'Buyer email', 'Status', 'Payment', 'Currency', 'Subtotal', 'Discount', 'Shipping', 'Shipping zone', 'Total', 'Items'],
            $orders->map(fn (Order $order): array => [
                $order->reference(),
                $order->created_at->toDateTimeString(),
                $order->user->name,
                $order->user->email,
                $order->status->value,
                $order->payment_status,
                $order->currency,
                $this->decimal($order->subtotal_minor),
                $this->decimal((int) $order->discount_minor),
                $this->decimal($order->shipping_minor),
                $order->shipping_zone_name ?? '',
                $this->decimal($order->total_minor),
                $order->items->map(fn ($item): string => $item->product_name.' x'.$item->quantity)->join('; '),
            ])->all(),
        );
    }

    public function products(Request $request, Vendor $vendor): StreamedResponse
    {
        Gate::authorize('manageOrders', $vendor);

        $products = $vendor->products()
            ->with('category')
            ->orderBy('name')
            ->get();

        return $this->csv(
            $vendor->slug.'-products.csv',
            ['Product', 'SKU', 'Category', 'Status', 'Currency', 'Price', 'Compare at', 'Stock', 'Low stock alert at'],
            $products->map(fn ($product): array => [
                $product->name,
                $product->sku ?? '',
                $product->category->name,
                $product->status->value,
                $product->currency,
                $this->decimal($product->effectivePriceMinor()),
                $product->compare_at_price_minor === null ? '' : $this->decimal($product->compare_at_price_minor),
                $product->stock_quantity,
                $product->effectiveLowStockThreshold(),
            ])->all(),
        );
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $header);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function decimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
