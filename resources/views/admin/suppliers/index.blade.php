@extends('layouts.admin', ['title' => 'Suppliers & Restock Logs'])

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Suppliers, Purchase Logs &amp; Low-Stock Alerts</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manage spare-part &amp; device suppliers and log restock invoices (automatically increments stock).</p>
        </div>

        @if ($lowStockProducts->isNotEmpty())
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5">
                <h2 class="text-sm font-bold text-amber-950">Low-Stock Component &amp; Device Alerts ({{ $lowStockProducts->count() }})</h2>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($lowStockProducts as $low)
                        <a href="{{ route('admin.products.edit', $low) }}" class="rounded-xl bg-white border border-amber-200 p-3 text-xs hover:border-amber-500 transition">
                            <p class="font-bold text-slate-900 truncate">{{ $low->name }}</p>
                            <p class="font-mono text-slate-500 mt-0.5">Stock: <strong class="text-rose-700">{{ $low->stock_quantity }}</strong> / Threshold: {{ $low->low_stock_threshold }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Add Supplier --}}
            <form method="POST" action="{{ route('admin.suppliers.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Add Supplier</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier Name *</label>
                        <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">10-Digit Mobile *</label>
                        <input type="tel" name="phone" required placeholder="9876543210" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Person</label>
                        <input type="text" name="contact_person" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendor GSTIN</label>
                        <input type="text" name="gstin" placeholder="29ABCDE1234F1Z5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-[#EA580C]">Save Supplier</button>
            </form>

            {{-- Record Purchase Log --}}
            <form method="POST" action="{{ route('admin.suppliers.purchases.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                @csrf
                <h2 class="text-sm font-bold text-slate-900">Log Restock Purchase (+Stock)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier *</label>
                        <select name="supplier_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Product / Part *</label>
                        <select name="product_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->stock_quantity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity Added *</label>
                        <input type="number" min="1" name="quantity" required value="5" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Cost (&#8377;) *</label>
                        <input type="number" step="0.01" min="0" name="unit_cost" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendor Invoice Ref</label>
                        <input type="text" name="reference_invoice_no" placeholder="INV-8821" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <button type="submit" class="rounded-xl bg-[#EA580C] px-4 py-2 text-xs font-semibold text-white hover:bg-[#C2410C]">Record Purchase &amp; Increment Stock</button>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Recent Purchase Logs</div>
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date / Ref</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3 text-right">Total Cost</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentPurchases as $log)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->purchased_at?->format('d M Y') }} · {{ $log->reference_invoice_no ?: '—' }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $log->supplier?->name }}</td>
                            <td class="px-4 py-3">{{ $log->product?->name }}</td>
                            <td class="px-4 py-3 text-center font-mono text-emerald-700 font-bold">+{{ $log->quantity }}</td>
                            <td class="px-4 py-3 text-right font-mono">&#8377;{{ number_format((float) $log->total_cost, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No purchase logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
