@extends('layouts.admin', ['title' => 'Orders & Fulfillment'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Orders &amp; GST Invoices</h1>
                <p class="text-sm text-slate-500 mt-0.5">Manage prepaid Razorpay orders, courier tracking, and fulfillment status.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.orders.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 flex flex-wrap items-end gap-3 shadow-sm">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                <input type="search" name="search" value="{{ $search }}" placeholder="Order #, customer name, or phone..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Order Status</label>
                <select name="order_status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    @foreach ($orderStatuses as $status)
                        <option value="{{ $status->value }}" @selected($orderStatus === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Payment Status</label>
                <select name="payment_status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Payments</option>
                    @foreach ($paymentStatuses as $pStatus)
                        <option value="{{ $pStatus->value }}" @selected($paymentStatus === $pStatus)>{{ $pStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-[#EA580C] transition">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </form>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Order #</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3 text-center">Items</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Fulfillment</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">
                                {{ $order->order_number }}
                                <div class="text-[11px] font-sans font-normal text-slate-500">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $order->customer_name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $order->customer_phone }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-mono">{{ $order->items_count }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $order->payment_status->badgeClasses() }}">
                                    {{ $order->payment_status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $order->order_status->badgeClasses() }}">
                                    {{ $order->order_status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold">&#8377;{{ number_format((float) $order->grand_total, 2) }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                @if ($order->isPaid())
                                    <a href="{{ route('orders.invoice', $order) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 underline">PDF</a>
                                @endif
                                <a href="{{ route('admin.orders.show', $order) }}" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#EA580C]">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">No orders match the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $orders->links() }}</div>
    </div>
@endsection
