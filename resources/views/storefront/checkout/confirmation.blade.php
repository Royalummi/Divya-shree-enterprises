<x-app-layout title="Order Confirmed" metaDescription="Your prepaid order confirmation and GST tax invoice for Divya Shree Enterprises.">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold {{ $order->payment_status->badgeClasses() }}">
                        Payment: {{ $order->payment_status->label() }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-3">
                        @if ($order->isPaid())
                            Thank you! Your order is confirmed.
                        @else
                            Order {{ $order->order_number }}
                        @endif
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Order Number: <span class="font-mono font-bold text-slate-900">{{ $order->order_number }}</span>
                    </p>
                </div>

                @if ($order->isPaid())
                    <a href="{{ route('orders.invoice', $order) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-full bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                        Download GST Tax Invoice (PDF)
                    </a>
                @else
                    <a href="{{ route('checkout.payment', $order->order_number) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-full bg-[#EA580C] px-5 py-3 text-sm font-semibold text-white hover:bg-slate-900 transition">
                        Complete Payment
                    </a>
                @endif
            </div>

            @php $shipping = $order->shipping_address_snapshot ?? []; @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-1">
                    <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Shipping Destination</h2>
                    <p class="font-bold text-slate-900">{{ $shipping['full_name'] ?? $order->customer_name }}</p>
                    <p class="text-slate-600">{{ $shipping['address_line_1'] ?? '' }}@if(!empty($shipping['address_line_2'])), {{ $shipping['address_line_2'] }}@endif</p>
                    <p class="text-slate-600">{{ $shipping['city'] ?? '' }}, {{ $shipping['state'] ?? '' }} - {{ $shipping['pincode'] ?? '' }}</p>
                    <p class="text-slate-600 font-mono">{{ $shipping['phone'] ?? $order->customer_phone }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-1">
                    <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Order &amp; Payment Status</h2>
                    <p>Fulfillment: <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold {{ $order->order_status->badgeClasses() }}">{{ $order->order_status->label() }}</span></p>
                    <p class="text-slate-600">Total Paid: <strong class="font-mono text-slate-900">&#8377;{{ number_format((float) $order->grand_total, 2) }}</strong></p>
                    @if ($order->latestPayment?->gateway_payment_id)
                        <p class="text-slate-600">Razorpay Payment ID: <span class="font-mono text-xs">{{ $order->latestPayment->gateway_payment_id }}</span></p>
                    @endif
                    @if ($order->invoice)
                        <p class="text-slate-600">Invoice Number: <span class="font-mono text-xs">{{ $order->invoice->invoice_number }}</span></p>
                    @endif
                </div>
            </div>

            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">Ordered Items</h2>
                <div class="overflow-hidden rounded-2xl border border-slate-200">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Unit Price</th>
                                <th class="px-4 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $item->product_name_snapshot }}</p>
                                        <p class="text-xs text-slate-500 font-mono">SKU: {{ $item->product_sku_snapshot }} | HSN: {{ $item->hsn_code_snapshot }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right font-mono">&#8377;{{ number_format((float) $item->unit_price_snapshot, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold">&#8377;{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-slate-200">
                <a href="{{ route('products.index') }}" class="text-sm font-semibold text-slate-700 hover:text-[#EA580C]">
                    &larr; Continue Shopping
                </a>
                <div class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('account.orders.show', $order) }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            View in My Orders
                        </a>
                    @else
                        <a href="{{ route('track-order.create') }}" class="rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Track Order
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
