<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->reference() }} — Shop</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .invoice-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; }
        }
        @page { margin: 16mm; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="no-print mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 px-4 pt-6">
        <a href="{{ url()->previous() }}" class="text-sm font-semibold text-brand-800 transition hover:text-brand-900">← Back to order</a>
        <button type="button" onclick="window.print()" class="btn btn-primary min-h-10 px-4 py-2">Print invoice</button>
    </div>

    <main class="invoice-sheet card mx-auto my-6 max-w-3xl p-8 sm:p-10">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <p class="text-2xl font-extrabold tracking-tight text-slate-950">Shop<span class="text-brand-600">.</span></p>
                <p class="mt-1 text-sm text-slate-500">{{ $order->vendor->name }}</p>
                @if ($order->vendor->email)
                    <p class="text-sm text-slate-500">{{ $order->vendor->email }}</p>
                @endif
                @if ($order->vendor->phone)
                    <p class="text-sm text-slate-500">{{ $order->vendor->phone }}</p>
                @endif
            </div>
            <div class="text-right">
                <h1 class="text-xl font-extrabold tracking-tight text-slate-950">Invoice {{ $order->reference() }}</h1>
                <p class="mt-1 text-sm text-slate-500">Placed {{ $order->created_at->format('M j, Y, g:i a') }}</p>
                <p class="text-sm text-slate-500">Status: {{ $order->status->label() }}</p>
            </div>
        </header>

        <section class="grid gap-6 py-6 sm:grid-cols-2">
            <div>
                <h2 class="text-xs font-extrabold tracking-wide text-slate-500 uppercase">Billed to</h2>
                <address class="mt-2 text-sm not-italic leading-6 text-slate-700">
                    <span class="font-semibold text-slate-950">{{ $order->recipient_name }}</span><br>
                    {{ $order->address_line_1 }}@if ($order->address_line_2), {{ $order->address_line_2 }}@endif<br>
                    {{ $order->city }}@if ($order->state), {{ $order->state }}@endif {{ $order->postal_code }} · {{ $order->country_code }}<br>
                    {{ $order->phone }}
                </address>
            </div>
            <div>
                <h2 class="text-xs font-extrabold tracking-wide text-slate-500 uppercase">Payment</h2>
                <p class="mt-2 text-sm leading-6 text-slate-700">
                    {{ $order->payment_method->label() }} · {{ $order->payment_status === 'paid' ? 'Paid' : 'Pay on delivery' }}
                </p>
                @if ($order->delivered_at)
                    <p class="text-sm text-slate-500">Delivered {{ $order->delivered_at->format('M j, Y') }}</p>
                @endif
            </div>
        </section>

        <table class="table min-w-0">
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col">Unit price</th>
                    <th scope="col">Qty</th>
                    <th scope="col" class="text-right">Line total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            <span class="font-semibold text-slate-950">{{ $item->product_name }}</span>
                            @if ($item->product_sku)<span class="block text-xs text-slate-500">SKU {{ $item->product_sku }}</span>@endif
                        </td>
                        <td>{{ $item->formattedUnitPrice() }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-right font-semibold text-slate-950">{{ $item->formattedLineTotal() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="ml-auto mt-6 max-w-xs space-y-3 text-sm">
            <div class="flex items-center justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold text-slate-950">{{ $order->formattedSubtotal() }}</dd></div>
            @if ((int) $order->discount_minor > 0)
                <div class="flex items-center justify-between"><dt class="text-emerald-700">Coupon {{ $order->coupon_code }}</dt><dd class="font-semibold text-emerald-700">−{{ $order->formattedDiscount() }}</dd></div>
            @endif
            <div class="flex items-center justify-between">
                <dt class="text-slate-500">Shipping{{ $order->shipping_zone_name ? ' ('.$order->shipping_zone_name.')' : '' }}</dt>
                <dd class="font-semibold text-slate-950">{{ $order->shipping_minor === 0 ? 'Free' : $order->formattedShipping() }}</dd>
            </div>
            <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                <dt class="font-semibold text-slate-950">Total</dt>
                <dd class="text-base font-extrabold text-slate-950">{{ $order->formattedTotal() }}</dd>
            </div>
        </dl>

        <footer class="mt-10 border-t border-slate-200 pt-5 text-xs leading-5 text-slate-500">
            <p>Thank you for shopping with {{ $order->vendor->name }} on Shop. Keep this invoice with your order {{ $order->reference() }} for returns and warranty questions.</p>
        </footer>
    </main>
</body>
</html>
