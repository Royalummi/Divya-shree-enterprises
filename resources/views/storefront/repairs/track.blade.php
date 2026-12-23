<x-app-layout title="Track Repair Ticket" robots="noindex, nofollow">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="rounded-[32px] bg-white border border-[#E4E1D8] shadow-bento p-6 sm:p-8">
            <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Workshop Lookup</span>
            <h1 class="text-2xl font-bold text-[#111315] mt-1">Track Repair Status</h1>
            <p class="text-sm text-stone-500 mt-1">Enter both your Ticket Number and the 10-digit mobile number submitted during booking.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('track-repair.lookup') }}" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label for="tr-ticket" class="block text-xs font-semibold text-stone-700 mb-1.5">Ticket Number *</label>
                    <input id="tr-ticket" type="text" name="ticket_number" value="{{ old('ticket_number') }}" placeholder="DSE-REP-202612-0001"
                           class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#EA580C] focus:bg-white focus:ring-0">
                </div>
                <div>
                    <label for="tr-phone" class="block text-xs font-semibold text-stone-700 mb-1.5">Mobile Number *</label>
                    <input id="tr-phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="9876543210"
                           class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#EA580C] focus:bg-white focus:ring-0">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-full bg-[#EA580C] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                        Check Repair Progress
                    </button>
                </div>
            </form>
        </div>

        @if ($searched && ! $ticket)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                No matching repair ticket found for that Ticket Number and Mobile Number combination.
            </div>
        @endif

        @if ($ticket)
            <div class="rounded-[32px] bg-white border border-[#E4E1D8] shadow-bento p-6 sm:p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-100 pb-4">
                    <div>
                        <h2 class="text-xl font-bold font-mono text-[#111315]">{{ $ticket->ticket_number }}</h2>
                        <p class="text-xs text-stone-500">{{ $ticket->device_brand }} {{ $ticket->device_model }} &middot; {{ $ticket->issue_category }}</p>
                    </div>
                    <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">
                        {{ $ticket->status->label() }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="rounded-xl bg-[#F7F6F2] p-3.5 border border-[#E4E1D8]">
                        <span class="font-mono text-stone-400">Technician</span>
                        <p class="font-bold text-[#111315] mt-1">{{ $ticket->technician_name ?? 'Assigning soon' }}</p>
                    </div>
                    <div class="rounded-xl bg-[#F7F6F2] p-3.5 border border-[#E4E1D8]">
                        <span class="font-mono text-stone-400">Estimate / Final Cost</span>
                        <p class="font-mono font-bold text-[#111315] mt-1">
                            @if ($ticket->final_cost !== null)
                                &#8377;{{ number_format((float) $ticket->final_cost, 2) }} (Final)
                            @elseif ($ticket->estimated_cost !== null)
                                &#8377;{{ number_format((float) $ticket->estimated_cost, 2) }} (Est.)
                            @else
                                Pending diagnosis
                            @endif
                        </p>
                    </div>
                    <div class="rounded-xl bg-[#F7F6F2] p-3.5 border border-[#E4E1D8]">
                        <span class="font-mono text-stone-400">Device ID</span>
                        <p class="font-mono font-bold text-[#111315] mt-1">{{ $ticket->maskedIdentifier() ?? 'Not provided' }}</p>
                    </div>
                </div>

                @if ($ticket->diagnosis_notes)
                    <div class="rounded-2xl bg-sky-50 border border-sky-200 p-4 text-sm text-sky-950">
                        <strong class="block text-xs font-mono uppercase mb-1">Technician Diagnosis</strong>
                        {{ $ticket->diagnosis_notes }}
                    </div>
                @endif

                <ul class="space-y-2.5 text-xs pt-2 border-t border-stone-100">
                    @foreach ($ticket->statusLogs as $log)
                        <li class="border-l-2 border-[#EA580C]/50 pl-3">
                            <span class="font-semibold text-[#111315]">{{ $log->new_status->label() }}</span>
                            <span class="text-stone-400 ml-2">{{ $log->created_at?->format('d M Y, h:i A') }}</span>
                            @if ($log->note)
                                <p class="text-stone-600 mt-0.5">{{ $log->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-app-layout>
