<x-app-layout title="My Repairs">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#6D28D9]">Customer Portal</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#0D0A2E] mt-1">My Repair Tickets</h1>
            </div>
            <a href="{{ route('repairs.create') }}" class="rounded-full bg-[#0D0A2E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#6D28D9] transition">
                + Book New Repair
            </a>
        </div>

        @if ($tickets->isEmpty())
            <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center">
                <p class="text-sm text-slate-600">You have not logged any repair tickets yet.</p>
                <a href="{{ route('repairs.create') }}" class="inline-block mt-4 rounded-full bg-[#0D0A2E] px-5 py-2.5 text-xs font-semibold text-white">Book a Repair</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($tickets as $ticket)
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <span class="font-mono font-bold text-[#0D0A2E]">{{ $ticket->ticket_number }}</span>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $ticket->status->badgeClasses() }}">{{ $ticket->status->label() }}</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $ticket->device_brand }} {{ $ticket->device_model }} &middot; {{ $ticket->issue_category }}</p>
                        </div>
                        <a href="{{ route('account.repairs.show', $ticket) }}" class="rounded-full bg-[#0D0A2E] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#6D28D9]">
                            View Timeline
                        </a>
                    </div>
                @endforeach
            </div>
            <div>{{ $tickets->links() }}</div>
        @endif
    </div>
</x-app-layout>
