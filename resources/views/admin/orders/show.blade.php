@extends('layouts.admin', ['title' => 'Order '.$order->order_number])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-slate-500 hover:text-[#EA580C]">&larr; Back to Orders</a>
                <h1 class="text-2xl font-bold text-slate-900 font-mono mt-1">{{ $order->order_number }}</h1>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->payment_status->badgeClasses() }}">{{ $order->payment_status->label() }}</span>
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->order_status->badgeClasses() }}">{{ $order->order_status->label() }}</span>
                @if ($order->isPaid())
                    <a href="{{ route('orders.invoice', $order) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-[#EA580C]">Download GST Invoice (PDF)</a>
                @endif
            </div>
        </div>

        @if (session('admin_status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('admin_status') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Item</th>
                                <th class="px-4 py-3 text-center">HSN</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $item->product_name_snapshot }}</p>
                                        <p class="text-xs text-slate-500 font-mono">SKU: {{ $item->product_sku_snapshot }} &middot; GST {{ number_format((float) $item->gst_rate_snapshot, 0) }}%</p>
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono text-xs">{{ $item->hsn_code_snapshot }}</td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold">&#8377;{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900 mb-3">Razorpay Payment Attempts</h2>
                    @if ($order->payments->isEmpty())
                        <p class="text-xs text-slate-500">No Razorpay payment records created yet.</p>
                    @else
                        <div class="space-y-2 text-xs">
                            @foreach ($order->payments as $pay)
                                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex flex-wrap justify-between gap-2">
                                    <div class="font-mono">
                                        <div>Gateway Order: <strong>{{ $pay->gateway_order_id ?? 'N/A' }}</strong></div>
                                        <div>Payment ID: <strong>{{ $pay->gateway_payment_id ?? 'Pending' }}</strong></div>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-flex rounded-full border border-slate-300 bg-white px-2 py-0.5 font-semibold text-slate-800 uppercase">{{ $pay->status }}</span>
                                        @if ($pay->failure_reason)
                                            <div class="text-rose-700 mt-1">{{ $pay->failure_reason }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900 mb-3">Status Audit Trail</h2>
                    <ul class="space-y-2.5 text-xs">
                        @forelse ($order->statusLogs as $log)
                            <li class="border-l-2 border-slate-300 pl-3">
                                <div class="font-semibold text-slate-900">
                                    {{ $log->old_status?->label() ?? 'Initial' }} &rarr; {{ $log->new_status?->label() ?? $log->new_status }}
                                    <span class="font-normal text-slate-500">by {{ $log->changedBy?->name ?? 'System' }} on {{ $log->created_at?->format('d M Y, h:i A') }}</span>
                                </div>
                                @if ($log->note)
                                    <div class="text-slate-600">{{ $log->note }}</div>
                                @endif
                            </li>
                        @empty
                            <li class="text-slate-500">No status changes logged yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="space-y-6">
                <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                    @csrf
                    @method('PATCH')
                    <h2 class="text-sm font-bold text-slate-900">Update Fulfillment</h2>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Order Status</label>
                        <select name="order_status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($orderStatuses as $status)
                                <option value="{{ $status->value }}" @selected($order->order_status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Courier Partner</label>
                        <input type="text" name="courier_name" value="{{ old('courier_name', $order->courier_name) }}" placeholder="Delhivery / BlueDart / DTDC"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tracking / AWB Number</label>
                        <input type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Update Note (Logged in Timeline)</label>
                        <textarea name="status_note" rows="3" placeholder="Packed with bubble wrap / handed to courier..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('status_note') }}</textarea>
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                        Save Fulfillment Update
                    </button>
                </form>

                @php $ship = $order->shipping_address_snapshot ?? []; @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-xs space-y-1.5">
                    <h2 class="text-sm font-bold text-slate-900 mb-2">Customer &amp; Shipping</h2>
                    <p class="font-semibold text-slate-900">{{ $ship['full_name'] ?? $order->customer_name }}</p>
                    <p class="text-slate-600">{{ $ship['address_line_1'] ?? '' }}@if(!empty($ship['address_line_2'])), {{ $ship['address_line_2'] }}@endif</p>
                    <p class="text-slate-600">{{ $ship['city'] ?? '' }}, {{ $ship['state'] ?? '' }} - {{ $ship['pincode'] ?? '' }}</p>
                    <p class="font-mono text-slate-700">Phone: {{ $ship['phone'] ?? $order->customer_phone }}</p>
                    @if ($order->billing_gstin)
                        <p class="font-mono text-slate-800">Buyer GSTIN: {{ $order->billing_gstin }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
