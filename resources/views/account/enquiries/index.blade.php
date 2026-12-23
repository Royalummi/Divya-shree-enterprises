<x-app-layout title="My Enquiries">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-[#E4E1D8]">
            <div>
                <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Customer Portal</span>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#111315]">My Enquiries</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Track quote status, pricing updates, and notes from the Divya Shree Enterprises team.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('track-enquiry.create') }}" class="rounded-xl border border-[#D6D3C9] bg-white px-4 py-2 text-xs font-semibold text-[#111315] hover:bg-[#F7F6F2] transition">
                    Track Guest Reference
                </a>
                <a href="{{ route('products.index') }}" class="rounded-xl bg-[#111315] px-4 py-2 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                    Browse Catalog
                </a>
            </div>
        </div>

        {{-- Summary KPIs --}}
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-stone-500">Total Enquiries</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-bold text-[#111315]">{{ $counts['total'] }}</p>
            </div>
            <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-stone-500">In Review / New</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-bold text-amber-700">{{ $counts['active'] }}</p>
            </div>
            <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                <span class="text-xs font-mono uppercase tracking-wider text-stone-500">Quoted Ready</span>
                <p class="mt-2 font-mono tabular-nums text-3xl font-bold text-indigo-700">{{ $counts['quoted'] }}</p>
            </div>
        </div>

        {{-- Status Filter Pills --}}
        <div class="mt-6 flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('account.enquiries.index') }}"
               class="px-3.5 py-1.5 rounded-full font-mono border transition {{ !$activeStatus ? 'bg-[#111315] text-white border-[#111315]' : 'bg-white text-stone-700 border-[#E4E1D8] hover:border-stone-400' }}">
                All
            </a>
            @foreach ($statuses as $status)
                <a href="{{ route('account.enquiries.index', ['status' => $status->value]) }}"
                   class="px-3.5 py-1.5 rounded-full font-mono border transition {{ $activeStatus === $status ? 'bg-[#111315] text-white border-[#111315]' : 'bg-white text-stone-700 border-[#E4E1D8] hover:border-stone-400' }}">
                    {{ $status->label() }}
                </a>
            @endforeach
        </div>

        {{-- Enquiries List --}}
        @if ($enquiries->isEmpty())
            <div class="mt-8 bg-white border border-[#E4E1D8] rounded-3xl p-12 text-center">
                <p class="font-mono text-xs uppercase tracking-wider text-stone-400">No Enquiries</p>
                <h2 class="mt-2 text-xl font-bold text-[#111315]">No enquiries found in this view</h2>
                <p class="mt-2 text-sm text-stone-600 max-w-md mx-auto">
                    Browse our used phones, repaired phones, and spare components to submit your first quote request.
                </p>
                <a href="{{ route('products.index') }}" class="mt-6 inline-flex items-center rounded-xl bg-[#EA580C] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                    Explore Inventory
                </a>
            </div>
        @else
            <div class="mt-6 space-y-4">
                @foreach ($enquiries as $enquiry)
                    <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:border-stone-400 transition">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-mono font-bold text-sm text-[#111315]">{{ $enquiry->reference_number }}</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $enquiry->status->badgeClasses() }}">
                                    {{ $enquiry->status->label() }}
                                </span>
                                <span class="text-xs font-mono text-stone-400">
                                    {{ $enquiry->created_at->format('d M Y, h:i A') }}
                                </span>
                            </div>
                            <p class="text-sm text-stone-700">
                                {{ $enquiry->items->pluck('product_name_snapshot')->take(2)->implode(', ') }}
                                @if ($enquiry->items->count() > 2)
                                    <span class="font-mono text-xs text-stone-500">+{{ $enquiry->items->count() - 2 }} more</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center justify-between md:justify-end gap-5">
                            <div class="text-left md:text-right">
                                <span class="block text-[11px] font-mono uppercase text-stone-400">
                                    {{ $enquiry->quoted_total ? 'Quoted Total' : 'Estimated' }}
                                </span>
                                <span class="font-mono tabular-nums font-bold text-base {{ $enquiry->quoted_total ? 'text-indigo-700' : 'text-[#111315]' }}">
                                    {{ $enquiry->quoted_total ? '₹'.number_format((float) $enquiry->quoted_total, 0) : $enquiry->formattedEstimatedTotal() }}
                                </span>
                            </div>

                            <a href="{{ route('account.enquiries.show', $enquiry) }}"
                               class="inline-flex items-center rounded-xl bg-[#111315] px-4 py-2 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                                View Details &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $enquiries->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
