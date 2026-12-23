@extends('layouts.admin', ['title' => 'Sales & Conversion Analytics'])

@section('content')
    <div class="max-w-7xl mx-auto space-y-8">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Sales, Funnel &amp; Notification Analytics</h1>
            <p class="text-sm text-slate-500 mt-0.5">Live revenue performance, GST tax summary, order/enquiry/repair conversions, and WhatsApp/email dispatch logs.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="text-xs font-mono uppercase text-slate-500">All-Time Paid Revenue</span>
                <p class="mt-2 font-mono text-3xl font-extrabold text-emerald-700">&#8377;{{ number_format($metrics['totalRevenue'], 0) }}</p>
                <p class="mt-2 text-xs text-slate-500">30d: &#8377;{{ number_format($metrics['revenue30d'], 0) }} · 7d: &#8377;{{ number_format($metrics['revenue7d'], 0) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="text-xs font-mono uppercase text-slate-500">Average Order Value</span>
                <p class="mt-2 font-mono text-3xl font-extrabold text-slate-900">&#8377;{{ number_format($metrics['aov'], 0) }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $metrics['paidCount'] }} paid / {{ $metrics['totalOrders'] }} initialized ({{ $metrics['orderConversionRate'] }}%)</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="text-xs font-mono uppercase text-slate-500">GST Tax Breakdown</span>
                <p class="mt-2 font-mono text-2xl font-extrabold text-indigo-700">&#8377;{{ number_format($metrics['cgstSgstTotal'] + $metrics['igstTotal'], 0) }}</p>
                <p class="mt-2 text-xs text-slate-500">CGST+SGST: &#8377;{{ number_format($metrics['cgstSgstTotal'], 0) }} · IGST: &#8377;{{ number_format($metrics['igstTotal'], 0) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="text-xs font-mono uppercase text-slate-500">Quotes &amp; Repairs Funnel</span>
                <p class="mt-2 font-mono text-2xl font-extrabold text-[#EA580C]">{{ $metrics['enquiryQuoteRate'] }}% Quoted</p>
                <p class="mt-2 text-xs text-slate-500">{{ $metrics['quotedEnquiries'] }}/{{ $metrics['totalEnquiries'] }} enquiries · {{ $metrics['completedRepairs'] }}/{{ $metrics['totalRepairs'] }} repairs done</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 font-bold text-sm text-slate-900">Top Selling Products (Paid Orders)</div>
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs font-mono uppercase text-slate-500 border-b border-slate-200 text-left">
                        <tr>
                            <th class="px-4 py-3">SKU &amp; Product</th>
                            <th class="px-4 py-3 text-center">Units</th>
                            <th class="px-4 py-3 text-right">Gross Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($metrics['topProducts'] as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $row->product_name_snapshot }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $row->product_sku_snapshot }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-mono">{{ $row->units_sold }}</td>
                                <td class="px-4 py-3 text-right font-mono font-bold">&#8377;{{ number_format((float) $row->gross_revenue, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No paid order revenue recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <span class="font-bold text-sm text-slate-900">Recent Notifications</span>
                    <span class="font-mono text-[11px] text-slate-500">Sent {{ $metrics['notificationsByStatus']['sent'] }} · Skipped {{ $metrics['notificationsByStatus']['skipped'] }}</span>
                </div>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto text-xs">
                    @forelse ($metrics['recentNotifications'] as $log)
                        <div class="px-4 py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-mono uppercase font-bold text-slate-800">{{ $log->channel }} &middot; {{ $log->event_type }}</span>
                                <p class="text-slate-600 truncate">{{ $log->recipient }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold border {{ $log->status === 'sent' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-300' }}">
                                {{ $log->status }}
                            </span>
                        </div>
                    @empty
                        <p class="px-4 py-8 text-center text-slate-500">No automated notifications logged yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
