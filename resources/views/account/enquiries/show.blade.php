<x-app-layout :title="'Enquiry '.$enquiry->reference_number">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-[#E4E1D8]">
            <div>
                <a href="{{ route('account.enquiries.index') }}" class="text-xs font-mono text-stone-500 hover:text-[#111315]">
                    &larr; Back to My Enquiries
                </a>
                <h1 class="mt-2 text-2xl sm:text-3xl font-bold font-mono tracking-tight text-[#111315]">
                    {{ $enquiry->reference_number }}
                </h1>
                <p class="mt-1 text-xs font-mono text-stone-500">
                    Submitted {{ $enquiry->created_at->format('d M Y, h:i A') }} · {{ $enquiry->source->label() }}
                </p>
            </div>

            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-mono font-semibold border {{ $enquiry->status->badgeClasses() }}">
                {{ $enquiry->status->label() }}
            </span>
        </div>

        <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Column: Items Snapshot & Customer Note --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white border border-[#E4E1D8] rounded-2xl overflow-hidden">
                    <div class="px-5 py-3.5 bg-[#F7F6F2] border-b border-[#E4E1D8] flex items-center justify-between">
                        <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-600">Requested Items Snapshot</h2>
                        <span class="text-xs font-mono text-stone-500">{{ $enquiry->items->count() }} {{ $enquiry->items->count() === 1 ? 'item' : 'items' }}</span>
                    </div>

                    <div class="divide-y divide-[#F1EFE9]">
                        @foreach ($enquiry->items as $item)
                            <div class="px-5 py-4 flex items-start justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-semibold text-[#111315]">{{ $item->product_name_snapshot }}</p>
                                    <p class="mt-0.5 text-xs font-mono text-stone-500">
                                        SKU: {{ $item->product_sku_snapshot }} · Qty: {{ $item->quantity }} × {{ $item->formattedUnitPrice() }}
                                    </p>
                                    @if ($item->item_note)
                                        <p class="mt-1.5 text-xs text-stone-600">Your note: {{ $item->item_note }}</p>
                                    @endif
                                </div>
                                <span class="font-mono tabular-nums font-bold text-[#111315] shrink-0">
                                    ₹{{ number_format($item->lineTotal(), 0) }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="px-5 py-4 bg-[#F7F6F2] border-t border-[#E4E1D8] space-y-2">
                        <div class="flex items-center justify-between text-xs font-mono text-stone-600">
                            <span>Indicative Estimate</span>
                            <span>{{ $enquiry->formattedEstimatedTotal() }}</span>
                        </div>
                        @if ($enquiry->quoted_total)
                            <div class="flex items-center justify-between text-sm font-mono font-bold text-indigo-700 pt-2 border-t border-[#E4E1D8]">
                                <span>Confirmed Shop Quote</span>
                                <span>₹{{ number_format((float) $enquiry->quoted_total, 0) }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($enquiry->customer_message)
                    <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                        <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-500">Your Message</h2>
                        <p class="mt-2 text-sm text-stone-700 whitespace-pre-line">{{ $enquiry->customer_message }}</p>
                    </div>
                @endif
            </div>

            {{-- Right Column: Shop Quote Response & Status History --}}
            <div class="lg:col-span-5 space-y-6">
                @if ($enquiry->customer_visible_note)
                    <div class="bg-indigo-50/70 border border-indigo-200 rounded-2xl p-5">
                        <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-indigo-900">Response from Divya Shree Enterprises</h2>
                        <p class="mt-2 text-sm text-indigo-950 leading-relaxed whitespace-pre-line">{{ $enquiry->customer_visible_note }}</p>
                    </div>
                @endif

                <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                    <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-500">Contact Preferences</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Name</dt>
                            <dd class="font-medium text-[#111315]">{{ $enquiry->customer_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Mobile</dt>
                            <dd class="font-mono text-[#111315]">{{ $enquiry->customer_phone }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Channel</dt>
                            <dd class="text-[#111315]">{{ $enquiry->preferred_contact->label() }}</dd>
                        </div>
                        @if ($enquiry->city)
                            <div class="flex justify-between gap-4">
                                <dt class="text-stone-500">City</dt>
                                <dd class="text-[#111315]">{{ $enquiry->city }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5">
                    <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-500">Status Timeline</h2>
                    <ol class="mt-4 space-y-3">
                        @foreach ($enquiry->statusLogs as $log)
                            <li class="flex items-center justify-between gap-3 text-xs border-l-2 border-[#E4E1D8] pl-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-mono border {{ $log->new_status->badgeClasses() }}">
                                    {{ $log->new_status->label() }}
                                </span>
                                <span class="font-mono text-stone-500">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
