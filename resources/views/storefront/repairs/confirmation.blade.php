<x-app-layout title="Repair Ticket Logged" robots="noindex, nofollow">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="rounded-[32px] bg-white border border-slate-200/80 shadow-bento p-8 space-y-6">
            <div>
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">
                    {{ $ticket->status->label() }}
                </span>
                <h1 class="mt-3 text-2xl font-bold text-[#111315]">Repair Ticket Created</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Ticket Reference: <strong class="font-mono text-[#EA580C]">{{ $ticket->ticket_number }}</strong>
                </p>
            </div>

            <div class="rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] p-5 text-sm space-y-1.5">
                <p><strong>Device:</strong> {{ $ticket->device_brand }} {{ $ticket->device_model }}</p>
                <p><strong>Issue:</strong> {{ $ticket->issue_category }}</p>
                @if ($ticket->maskedIdentifier())
                    <p><strong>IMEI / Serial:</strong> <span class="font-mono">{{ $ticket->maskedIdentifier() }}</span></p>
                @endif
                <p><strong>Notes:</strong> {{ $ticket->problem_description }}</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('track-repair.create') }}" class="rounded-full bg-[#EA580C] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                    Track Repair Status
                </a>
                @auth
                    <a href="{{ route('account.repairs.show', $ticket) }}" class="rounded-full border border-[#D6D3C9] px-5 py-2.5 text-sm font-semibold text-[#111315]">
                        View in My Repairs
                    </a>
                @endauth
            </div>
        </div>
    </div>
</x-app-layout>
