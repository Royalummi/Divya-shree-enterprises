@extends('layouts.admin', ['title' => 'Dashboard'])

@section('content')
    <div class="max-w-7xl mx-auto space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Admin Operations Dashboard</h1>
                <p class="mt-1 text-sm text-slate-600">Live overview of Divya Shree Enterprises inventory, prepaid orders, and customer enquiries.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.products.create') }}" class="rounded-full bg-[#EA580C] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                    + Add Product
                </a>
                <a href="{{ route('admin.orders.index') }}" class="rounded-full bg-emerald-700 px-5 py-2.5 text-xs font-semibold text-white hover:bg-emerald-800 transition">
                    Manage Orders
                </a>
                <a href="{{ route('admin.enquiries.index') }}" class="rounded-full bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-slate-800 transition">
                    Manage Enquiries
                </a>
            </div>
        </div>

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-500">Paid Revenue</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-extrabold text-emerald-700">&#8377;{{ number_format($stats['paid_revenue'], 0) }}</p>
                <p class="mt-2 text-xs text-slate-500">
                    {{ $stats['paid_orders'] }} Paid Orders · {{ $stats['orders_to_ship'] }} To Dispatch
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-500">Active Catalog</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-extrabold text-slate-900">{{ $stats['active_products'] }}</p>
                <p class="mt-2 text-xs font-mono text-slate-500">
                    {{ $stats['used_phones'] }} Used · {{ $stats['repaired_phones'] }} Repaired · {{ $stats['components'] }} Parts
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-500">New Enquiries</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-extrabold text-amber-600">{{ $stats['new_enquiries'] }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $stats['quoted_enquiries'] }} Quoted Open</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-500">Enquiries &amp; Repairs</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-extrabold text-indigo-700">{{ $stats['weekly_enquiries'] }} / {{ $stats['open_repairs'] }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $stats['total_enquiries'] }} enquiries · {{ $stats['open_repairs'] }} open repairs</p>
            </div>
        </div>

        {{-- Recent Prepaid Orders --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Recent Razorpay Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">View all orders &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Order #</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3">Fulfillment</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentOrders as $ord)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $ord->order_number }}</td>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-900">{{ $ord->customer_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $ord->customer_phone }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $ord->payment_status->badgeClasses() }}">
                                        {{ $ord->payment_status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $ord->order_status->badgeClasses() }}">
                                        {{ $ord->order_status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-semibold">&#8377;{{ number_format((float) $ord->grand_total, 2) }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.orders.show', $ord) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Manage &rarr;</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-sm text-slate-500">No prepaid orders placed yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Recent Enquiries --}}
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Recent Enquiries</h2>
                    <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">View all &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">Reference</th>
                                <th class="px-5 py-3">Customer</th>
                                <th class="px-5 py-3">Items</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentEnquiries as $enq)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-mono font-semibold text-slate-900">{{ $enq->reference_number }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-medium text-slate-900">{{ $enq->customer_name }}</div>
                                        <div class="font-mono text-xs text-slate-500">{{ $enq->customer_phone }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $enq->items_count }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $enq->status->badgeClasses() }}">
                                            {{ $enq->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('admin.enquiries.show', $enq) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">
                                            Open &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No enquiries submitted yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Low Stock Watchlist --}}
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Low Stock Alerts ({{ $stats['low_stock_count'] }})</h2>
                    <a href="{{ route('admin.suppliers.index') }}" class="text-[11px] font-mono font-semibold text-[#EA580C] hover:underline">Restock &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($lowStockProducts as $item)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <a href="{{ route('admin.products.edit', $item) }}" class="block font-semibold text-slate-900 truncate hover:text-[#EA580C]">
                                    {{ $item->name }}
                                </a>
                                <span class="text-xs font-mono text-slate-500">{{ $item->brand->name }} · {{ $item->sku }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-mono text-xs font-bold shrink-0 {{ $item->stock_quantity === 0 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $item->stock_quantity }}
                            </span>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">All active items are well stocked.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
