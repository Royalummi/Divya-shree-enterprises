<x-app-layout :title="'Order '.$order->order_number" metaDescription="View order status, courier tracking, and GST tax invoice at Divya Shree Enterprises.">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <a href="{{ route('account.orders.index') }}" class="text-xs font-semibold text-slate-500 hover:text-[#EA580C]">&larr; Back to My Orders</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-1 font-mono">{{ $order->order_number }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->order_status->badgeClasses() }}">{{ $order->order_status->label() }}</span>
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->payment_status->badgeClasses() }}">{{ $order->payment_status->label() }}</span>
                @if ($order->isPaid())
                    <a href="{{ route('orders.invoice', $order) }}" class="rounded-full bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                        Download GST Invoice (PDF)
                    </a>
                @else
                    <a href="{{ route('checkout.payment', $order->order_number) }}" class="rounded-full bg-[#EA580C] px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                        Complete Payment
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Item</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $item->product_name_snapshot }}</p>
                                        <p class="text-xs text-slate-500 font-mono">SKU: {{ $item->product_sku_snapshot }} &middot; HSN: {{ $item->hsn_code_snapshot }} &middot; GST {{ number_format((float) $item->gst_rate_snapshot, 0) }}%</p>
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold">&#8377;{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($order->statusLogs->isNotEmpty())
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h2 class="text-sm font-bold text-slate-900 mb-3">Order Timeline</h2>
                        <ul class="space-y-3 text-xs">
                            @foreach ($order->statusLogs as $log)
                                <li class="flex items-start justify-between gap-4 border-l-2 border-slate-200 pl-3">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $log->new_status?->label() ?? $log->new_status }}</p>
                                        @if ($log->note)
                                            <p class="text-slate-600 mt-0.5">{{ $log->note }}</p>
                                        @endif
                                    </div>
                                    <span class="text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="space-y-6 text-sm">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-2">
                    <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Tax &amp; Totals</h2>
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-mono">&#8377;{{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Included/Applied GST ({{ $order->invoice?->gst_type?->label() ?? 'GST' }})</span><span class="font-mono">&#8377;{{ number_format((float) $order->gst_total, 2) }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Shipping</span><span class="font-mono">&#8377;{{ number_format((float) $order->shipping_total, 2) }}</span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-900"><span>Grand Total</span><span class="font-mono">&#8377;{{ number_format((float) $order->grand_total, 2) }}</span></div>
                </div>

                @if ($order->courier_name || $order->tracking_number)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-1">
                        <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Courier Tracking</h2>
                        <p class="font-semibold text-slate-900">{{ $order->courier_name ?? 'Courier Assigned' }}</p>
                        @if ($order->tracking_number)
                            <p class="font-mono text-xs text-slate-700">AWB / Tracking: {{ $order->tracking_number }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
