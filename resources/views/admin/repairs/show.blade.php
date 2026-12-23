@extends('layouts.admin', ['title' => 'Repair '.$ticket->ticket_number])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.repairs.index') }}" class="text-xs font-semibold text-slate-500 hover:text-[#EA580C]">&larr; Back to Repairs</a>
                <h1 class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ $ticket->ticket_number }}</h1>
            </div>
            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4 text-sm shadow-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div><span class="text-xs text-slate-400 block">Customer</span><strong>{{ $ticket->customer_name }}</strong><span class="block font-mono text-xs text-slate-500">{{ $ticket->customer_phone }}</span></div>
                        <div><span class="text-xs text-slate-400 block">Device</span><strong>{{ $ticket->device_brand }} {{ $ticket->device_model }}</strong><span class="block font-mono text-xs text-slate-500">{{ $ticket->imei_or_serial ?: 'No IMEI logged' }}</span></div>
                        <div><span class="text-xs text-slate-400 block">Issue Category</span><strong>{{ $ticket->issue_category }}</strong></div>
                    </div>
                    <div class="border-t border-slate-100 pt-4">
                        <span class="text-xs font-mono uppercase text-slate-400 block mb-1">Reported Problem</span>
                        <p class="text-slate-700">{{ $ticket->problem_description }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900 mb-3">Workshop Audit Timeline</h2>
                    <ul class="space-y-3 text-xs">
                        @foreach ($ticket->statusLogs as $log)
                            <li class="border-l-2 border-slate-300 pl-3">
                                <div class="font-semibold text-slate-900">
                                    {{ $log->old_status?->label() ?? 'Initial' }} &rarr; {{ $log->new_status->label() }}
                                    <span class="font-normal text-slate-500">by {{ $log->changedBy?->name ?? 'System' }} on {{ $log->created_at?->format('d M Y, h:i A') }}</span>
                                </div>
                                @if ($log->note)
                                    <div class="text-slate-600 mt-0.5">{{ $log->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.repairs.update', $ticket) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                @csrf
                @method('PATCH')
                <h2 class="text-sm font-bold text-slate-900">Update Bench Status</h2>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ticket Status</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Technician</label>
                    <input type="text" name="technician_name" value="{{ old('technician_name', $ticket->technician_name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Estimate (&#8377;)</label>
                        <input type="number" step="0.01" min="0" name="estimated_cost" value="{{ old('estimated_cost', $ticket->estimated_cost) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Final Cost (&#8377;)</label>
                        <input type="number" step="0.01" min="0" name="final_cost" value="{{ old('final_cost', $ticket->final_cost) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer-Visible Diagnosis</label>
                    <textarea name="diagnosis_notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('diagnosis_notes', $ticket->diagnosis_notes) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-rose-800 mb-1">Private Internal Note (Never shown to customer)</label>
                    <textarea name="internal_admin_note" rows="2" class="w-full rounded-xl border border-rose-200 bg-rose-50/40 px-3 py-2 text-sm">{{ old('internal_admin_note', $ticket->internal_admin_note) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Timeline Log Note</label>
                    <input type="text" name="status_note" placeholder="e.g. OLED tested on jig..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C]">
                    Save Repair Update
                </button>
            </form>
        </div>
    </div>
@endsection
