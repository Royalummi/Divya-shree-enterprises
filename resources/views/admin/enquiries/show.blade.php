@extends('layouts.admin', ['title' => 'Enquiry '.$enquiry->reference_number])

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.enquiries.index') }}" class="text-xs font-mono text-slate-500 hover:text-slate-900">&larr; Back to Enquiries</a>
                <h1 class="mt-2 text-2xl font-extrabold font-mono text-slate-900">{{ $enquiry->reference_number }}</h1>
                <p class="text-xs font-mono text-slate-500">
                    Submitted {{ $enquiry->created_at->format('d M Y, h:i A') }} · {{ $enquiry->source->label() }}
                </p>
            </div>
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono font-bold border {{ $enquiry->status->badgeClasses() }}">
                {{ $enquiry->status->label() }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Customer Info & Snapshot Items --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Customer Details</h2>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Name</dt>
                            <dd class="font-semibold text-slate-900">{{ $enquiry->customer_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Mobile Number</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ $enquiry->customer_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Email</dt>
                            <dd class="text-slate-800">{{ $enquiry->customer_email ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">City &amp; Preferred Channel</dt>
                            <dd class="text-slate-800">{{ $enquiry->city ?? '—' }} · {{ $enquiry->preferred_contact->label() }}</dd>
                        </div>
                    </dl>
                    @if ($enquiry->customer_message)
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <p class="text-xs text-slate-500">Customer Message</p>
                            <p class="mt-1 text-sm text-slate-800 whitespace-pre-line">{{ $enquiry->customer_message }}</p>
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-slate-600">Items Snapshot</h2>
                        <span class="font-mono text-xs text-slate-500">{{ $enquiry->items->count() }} items</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($enquiry->items as $item)
                            <div class="px-6 py-4 flex items-start justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->product_name_snapshot }}</p>
                                    <p class="font-mono text-xs text-slate-500">
                                        SKU: {{ $item->product_sku_snapshot }} · Qty: {{ $item->quantity }} × {{ $item->formattedUnitPrice() }}
                                    </p>
                                    @if ($item->item_note)
                                        <p class="mt-1 text-xs text-slate-600">Note: {{ $item->item_note }}</p>
                                    @endif
                                </div>
                                <span class="font-mono tabular-nums font-bold text-slate-900">₹{{ number_format($item->lineTotal(), 0) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between font-mono text-sm font-bold">
                        <span>Indicative Catalog Total</span>
                        <span>{{ $enquiry->formattedEstimatedTotal() }}</span>
                    </div>
                </div>
            </div>

            {{-- Right Column: Status & Quote Workbench + Audit Logs --}}
            <div class="lg:col-span-5 space-y-6">
                <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                    @csrf
                    @method('PATCH')

                    <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">Update Status &amp; Quote</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="enq-status" class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                            <select id="enq-status" name="status" required class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected(old('status', $enquiry->status->value) === $status->value)>
                                        {{ $status->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="enq-quote" class="block text-xs font-semibold text-slate-700 mb-1">Quoted Total (₹)</label>
                            <input id="enq-quote" type="number" step="0.01" min="0" name="quoted_total"
                                   value="{{ old('quoted_total', $enquiry->quoted_total) }}"
                                   class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                            @error('quoted_total') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="enq-cust-note" class="block text-xs font-semibold text-slate-700 mb-1">Customer-Visible Note (Shown on tracking pages)</label>
                        <textarea id="enq-cust-note" name="customer_visible_note" rows="3" maxlength="2000"
                                  placeholder="Share confirmed stock, final quote breakdown, or pickup instructions..."
                                  class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">{{ old('customer_visible_note', $enquiry->customer_visible_note) }}</textarea>
                    </div>

                    <div>
                        <label for="enq-internal-note" class="block text-xs font-semibold text-rose-800 mb-1">Internal Admin Note (Private — never shown to customer)</label>
                        <textarea id="enq-internal-note" name="internal_admin_note" rows="2" maxlength="2000"
                                  placeholder="Internal margins, IMEI allocation, follow-up reminder..."
                                  class="w-full rounded-xl border-rose-200 bg-rose-50/40 text-sm focus:border-rose-600 focus:ring-0">{{ old('internal_admin_note', $enquiry->internal_admin_note) }}</textarea>
                    </div>

                    <div>
                        <label for="enq-log-note" class="block text-xs font-semibold text-slate-700 mb-1">Audit Log Note (Optional)</label>
                        <input id="enq-log-note" type="text" name="status_note" maxlength="500"
                               placeholder="Reason for status change..."
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>

                    <button type="submit" class="w-full rounded-full bg-[#EA580C] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                        Save Enquiry Update
                    </button>
                </form>

                {{-- Audit Log Timeline --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">Audit Trail</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($enquiry->statusLogs as $log)
                            <div class="border-l-2 border-slate-200 pl-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-bold text-slate-900">
                                        {{ $log->old_status ? $log->old_status->label().' → ' : '' }}{{ $log->new_status->label() }}
                                    </span>
                                    <span class="font-mono text-slate-400">{{ $log->created_at->format('d M, H:i') }}</span>
                                </div>
                                @if ($log->note)
                                    <p class="text-slate-600">{{ $log->note }}</p>
                                @endif
                                @if ($log->changedBy)
                                    <p class="font-mono text-[10px] text-slate-400">By: {{ $log->changedBy->name }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
