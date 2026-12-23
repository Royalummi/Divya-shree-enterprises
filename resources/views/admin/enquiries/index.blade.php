@extends('layouts.admin', ['title' => 'Enquiries'])

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Enquiries Management</h1>
            <p class="text-sm text-slate-600">Review customer quote requests, send confirmed pricing, and audit status changes.</p>
        </div>

        <form method="GET" action="{{ route('admin.enquiries.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Reference (DSE-...), customer name, or phone..."
                   class="flex-1 min-w-[220px] rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
            <select name="status" class="rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($statusFilter === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="source" class="rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                <option value="">All Sources</option>
                @foreach ($sources as $src)
                    <option value="{{ $src->value }}" @selected($sourceFilter === $src)>{{ $src->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-full bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                Filter
            </button>
            @if ($search !== '' || $statusFilter || $sourceFilter)
                <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Clear</a>
            @endif
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Source</th>
                            <th class="px-5 py-3">Items</th>
                            <th class="px-5 py-3">Quote</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Manage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($enquiries as $enq)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-mono font-bold text-slate-900">{{ $enq->reference_number }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $enq->created_at->format('d M Y, h:i A') }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $enq->customer_name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $enq->customer_phone }} · {{ $enq->preferred_contact->label() }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $enq->source->label() }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs">{{ $enq->items_count }}</td>
                                <td class="px-5 py-3.5 font-mono tabular-nums font-bold text-slate-900">
                                    {{ $enq->quoted_total ? '₹'.number_format((float) $enq->quoted_total, 0) : 'Pending' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $enq->status->badgeClasses() }}">
                                        {{ $enq->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.enquiries.show', $enq) }}" class="rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">No matching enquiries.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $enquiries->links() }}
    </div>
@endsection
