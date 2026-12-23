<x-app-layout title="Enquiry Confirmed">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="bg-white border border-[#E4E1D8] rounded-3xl p-8 sm:p-10">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-[#E4E1D8]">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-mono font-semibold text-emerald-800">
                        ● Enquiry Received
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-[#111315]">
                        Thank you, {{ $enquiry->customer_name }}!
                    </h1>
                    <p class="mt-1 text-sm text-stone-600">
                        Your enquiry has been logged with Divya Shree Enterprises. Keep your reference number handy to track quote updates.
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-[#111315] text-white text-right">
                    <span class="block text-[10px] font-mono uppercase tracking-wider text-stone-400">Enquiry Reference</span>
                    <span class="mt-1 block font-mono tabular-nums text-lg font-bold text-[#EA580C]">
                        {{ $enquiry->reference_number }}
                    </span>
                </div>
            </div>

            {{-- Contact & Status Snapshot --}}
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <span class="block text-[11px] font-mono uppercase text-stone-500">Contact Number</span>
                    <span class="mt-1 block font-mono font-semibold text-[#111315]">{{ $enquiry->customer_phone }}</span>
                </div>
                <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <span class="block text-[11px] font-mono uppercase text-stone-500">Preferred Channel</span>
                    <span class="mt-1 block font-semibold text-[#111315]">{{ $enquiry->preferred_contact->label() }}</span>
                </div>
                <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <span class="block text-[11px] font-mono uppercase text-stone-500">Current Status</span>
                    <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-mono border {{ $enquiry->status->badgeClasses() }}">
                        {{ $enquiry->status->label() }}
                    </span>
                </div>
            </div>

            {{-- Requested Items Snapshot --}}
            <div class="mt-8 border border-[#E4E1D8] rounded-2xl overflow-hidden">
                <div class="px-5 py-3 bg-[#F7F6F2] border-b border-[#E4E1D8] flex items-center justify-between">
                    <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-600">Requested Items Snapshot</h2>
                    <span class="text-xs font-mono text-stone-500">{{ $enquiry->items->count() }} {{ $enquiry->items->count() === 1 ? 'item' : 'items' }}</span>
                </div>
                <div class="divide-y divide-[#F1EFE9]">
                    @foreach ($enquiry->items as $item)
                        <div class="px-5 py-4 flex items-center justify-between gap-4 text-sm">
                            <div>
                                <p class="font-semibold text-[#111315]">{{ $item->product_name_snapshot }}</p>
                                <p class="text-xs font-mono text-stone-500">
                                    SKU: {{ $item->product_sku_snapshot }} · Qty: {{ $item->quantity }} × {{ $item->formattedUnitPrice() }}
                                </p>
                                @if ($item->item_note)
                                    <p class="mt-1 text-xs text-stone-600">Note: {{ $item->item_note }}</p>
                                @endif
                            </div>
                            <span class="font-mono tabular-nums font-bold text-[#111315] shrink-0">
                                ₹{{ number_format($item->lineTotal(), 0) }}
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="px-5 py-4 bg-[#F7F6F2] border-t border-[#E4E1D8] flex items-center justify-between">
                    <span class="text-xs font-mono uppercase tracking-wider text-stone-600">Estimated Total</span>
                    <span class="font-mono tabular-nums text-lg font-bold text-[#111315]">{{ $enquiry->formattedEstimatedTotal() }}</span>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('products.index') }}" class="inline-flex items-center rounded-xl bg-[#111315] px-5 py-3 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                    Browse More Inventory
                </a>
                @auth
                    <a href="{{ route('account.enquiries.index') }}" class="text-sm font-semibold text-[#111315] hover:underline">
                        View in My Enquiries &rarr;
                    </a>
                @else
                    <a href="{{ route('track-enquiry.create') }}" class="text-sm font-semibold text-[#111315] hover:underline">
                        Track Enquiry Anytime ({{ $enquiry->reference_number }}) &rarr;
                    </a>
                @endauth
            </div>
        </div>
    </div>
</x-app-layout>
