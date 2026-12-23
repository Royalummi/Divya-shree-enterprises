<x-app-layout :title="'Repair '.$ticket->ticket_number">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <a href="{{ route('account.repairs.index') }}" class="text-xs font-semibold text-slate-500 hover:text-[#6D28D9]">&larr; Back to My Repairs</a>
                <h1 class="text-2xl font-bold font-mono text-[#0D0A2E] mt-1">{{ $ticket->ticket_number }}</h1>
            </div>
            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-6 space-y-4 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><span class="text-xs font-mono text-slate-400 block">Device</span><strong>{{ $ticket->device_brand }} {{ $ticket->device_model }}</strong></div>
                <div><span class="text-xs font-mono text-slate-400 block">Issue</span><strong>{{ $ticket->issue_category }}</strong></div>
                <div><span class="text-xs font-mono text-slate-400 block">Technician</span><strong>{{ $ticket->technician_name ?? 'Assigning' }}</strong></div>
            </div>
            @if ($ticket->diagnosis_notes)
                <div class="rounded-xl bg-sky-50 border border-sky-200 p-4 text-sky-950">
                    <strong class="block text-xs font-mono uppercase mb-1">Diagnosis Notes</strong>
                    {{ $ticket->diagnosis_notes }}
                </div>
            @endif
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-6">
            <h2 class="text-sm font-bold text-[#0D0A2E] mb-3">Repair Timeline</h2>
            <ul class="space-y-3 text-xs">
                @foreach ($ticket->statusLogs as $log)
                    <li class="border-l-2 border-[#6D28D9]/40 pl-3">
                        <span class="font-semibold text-[#0D0A2E]">{{ $log->new_status->label() }}</span>
                        <span class="text-slate-400 ml-2">{{ $log->created_at?->format('d M Y, h:i A') }}</span>
                        @if ($log->note)
                            <p class="text-slate-600 mt-0.5">{{ $log->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
