@extends('layouts.admin', ['title' => 'Repair Tickets'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Repair Service Desk</h1>
                <p class="text-sm text-slate-500 mt-0.5">Manage customer device repair bookings, diagnostics, estimates, and QC completion.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.repairs.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 flex flex-wrap items-end gap-3 shadow-sm">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                <input type="search" name="search" value="{{ $search }}" placeholder="Ticket #, customer, phone, or model..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-[#EA580C]">Filter</button>
            <a href="{{ route('admin.repairs.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </form>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Ticket #</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Device &amp; Issue</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Estimate / Final</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $ticket->ticket_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $ticket->customer_name }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $ticket->customer_phone }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $ticket->device_brand }} {{ $ticket->device_model }}</div>
                                <div class="text-xs text-slate-500">{{ $ticket->issue_category }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                @if ($ticket->final_cost !== null)
                                    &#8377;{{ number_format((float) $ticket->final_cost, 0) }}
                                @elseif ($ticket->estimated_cost !== null)
                                    ~&#8377;{{ number_format((float) $ticket->estimated_cost, 0) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.repairs.show', $ticket) }}" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#EA580C]">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No repair tickets logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $tickets->links() }}</div>
    </div>
@endsection
