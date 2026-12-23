@extends('layouts.admin', ['title' => 'IMEI & Serial Unit Tracking'])

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">IMEI &amp; Serial Inventory Units</h1>
            <p class="text-sm text-slate-500 mt-0.5">Track individual handsets by IMEI/serial, checkout reservations, battery health, and purchase cost.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <form method="POST" action="{{ route('admin.inventory-units.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Register Serialized Unit</h2>

                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800">{{ $errors->first() }}</div>
                @endif

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catalog Product *</label>
                    <select name="product_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->sku }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">IMEI Number</label>
                    <input type="text" name="imei_number" value="{{ old('imei_number') }}" placeholder="356789001122334" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Serial Number (if no IMEI)</label>
                    <input type="text" name="serial_number" value="{{ old('serial_number') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Battery %</label>
                        <input type="number" min="1" max="100" name="battery_health_percent" value="{{ old('battery_health_percent') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Buy Cost (&#8377;)</label>
                        <input type="number" step="0.01" min="0" name="purchase_cost" value="{{ old('purchase_cost') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">QC / Inspection Notes</label>
                    <input type="text" name="qc_notes" value="{{ old('qc_notes') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C]">Add Unit</button>
            </form>

            <div class="lg:col-span-2 space-y-4">
                <form method="GET" action="{{ route('admin.inventory-units.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 flex flex-wrap gap-3 shadow-sm">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search IMEI or serial..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
                </form>

                <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">IMEI / Serial</th>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Order</th>
                                <th class="px-4 py-3 text-right">Update</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($units as $unit)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs">
                                        <div class="font-bold text-slate-900">{{ $unit->imei_number ?: $unit->serial_number }}</div>
                                        @if ($unit->battery_health_percent)
                                            <div class="text-emerald-700">Batt {{ $unit->battery_health_percent }}%</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900">{{ $unit->product?->name }}</div>
                                        <div class="text-xs font-mono text-slate-500">{{ $unit->product?->sku }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $unit->status->badgeClasses() }}">{{ $unit->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $unit->order?->order_number ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('admin.inventory-units.status', $unit) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                @foreach ($statuses as $st)
                                                    <option value="{{ $st->value }}" @selected($unit->status === $st)>{{ $st->label() }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white">Set</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No serialized IMEI/serial units recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $units->links() }}</div>
            </div>
        </div>
    </div>
@endsection
