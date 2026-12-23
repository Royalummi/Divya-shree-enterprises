<x-app-layout title="Track Enquiry">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white border border-[#E4E1D8] rounded-3xl p-8 sm:p-10">
            <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Guest Enquiry Lookup</span>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#111315]">Track Your Enquiry Status</h1>
            <p class="mt-2 text-sm text-stone-600 max-w-xl">
                Enter both your <strong class="text-[#111315]">Enquiry Reference Number</strong> (e.g. <span class="font-mono">DSE-202612-0001</span>) and the <strong class="text-[#111315]">10-digit mobile number</strong> used during submission.
            </p>

            <form method="POST" action="{{ route('track-enquiry.lookup') }}" class="mt-7 grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="track-ref" class="block text-xs font-medium text-stone-700 mb-1">Enquiry Reference Number *</label>
                    <input id="track-ref" type="text" name="reference_number" required maxlength="32"
                           value="{{ old('reference_number') }}"
                           placeholder="DSE-202612-0001"
                           class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#111315] focus:bg-white focus:ring-0">
                    @error('reference_number') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-4">
                    <label for="track-phone" class="block text-xs font-medium text-stone-700 mb-1">10-Digit Mobile *</label>
                    <input id="track-phone" type="tel" name="customer_phone" required
                           value="{{ old('customer_phone') }}"
                           placeholder="9876543210"
                           class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#111315] focus:bg-white focus:ring-0">
                    @error('customer_phone') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-3">
                    <button type="submit" class="w-full rounded-xl bg-[#EA580C] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                        Check Status
                    </button>
                </div>
            </form>

            @if ($searched && ! $enquiry)
                <div class="mt-8 p-5 rounded-2xl bg-amber-50 border border-amber-200 text-sm text-amber-900">
                    No matching enquiry was found. Please check your reference number and 10-digit mobile number.
                </div>
            @endif

            @if ($enquiry)
                <div class="mt-10 pt-8 border-t border-[#E4E1D8] space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-mono text-stone-500">Matched Reference</span>
                            <h2 class="font-mono text-2xl font-bold text-[#111315]">{{ $enquiry->reference_number }}</h2>
                        </div>
                        <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-mono font-semibold border {{ $enquiry->status->badgeClasses() }}">
                            {{ $enquiry->status->label() }}
                        </span>
                    </div>

                    @if ($enquiry->customer_visible_note)
                        <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200">
                            <p class="text-xs font-mono uppercase tracking-wider font-semibold text-indigo-900">Shop Response</p>
                            <p class="mt-1.5 text-sm text-indigo-950 whitespace-pre-line">{{ $enquiry->customer_visible_note }}</p>
                        </div>
                    @endif

                    <div class="border border-[#E4E1D8] rounded-2xl overflow-hidden">
                        <div class="px-5 py-3 bg-[#F7F6F2] border-b border-[#E4E1D8] text-xs font-mono uppercase text-stone-600 font-semibold">
                            Requested Items
                        </div>
                        <div class="divide-y divide-[#F1EFE9]">
                            @foreach ($enquiry->items as $item)
                                <div class="px-5 py-3.5 flex items-center justify-between gap-4 text-sm">
                                    <div>
                                        <p class="font-semibold text-[#111315]">{{ $item->product_name_snapshot }}</p>
                                        <p class="text-xs font-mono text-stone-500">SKU: {{ $item->product_sku_snapshot }} · Qty: {{ $item->quantity }}</p>
                                    </div>
                                    <span class="font-mono tabular-nums font-bold text-[#111315]">₹{{ number_format($item->lineTotal(), 0) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="px-5 py-3.5 bg-[#F7F6F2] border-t border-[#E4E1D8] flex items-center justify-between text-sm font-mono">
                            <span>{{ $enquiry->quoted_total ? 'Confirmed Quote' : 'Estimated Total' }}</span>
                            <span class="font-bold {{ $enquiry->quoted_total ? 'text-indigo-700' : 'text-[#111315]' }}">
                                {{ $enquiry->quoted_total ? '₹'.number_format((float) $enquiry->quoted_total, 0) : $enquiry->formattedEstimatedTotal() }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-500 mb-3">Status Timeline</h3>
                        <div class="space-y-2">
                            @foreach ($enquiry->statusLogs as $log)
                                <div class="flex items-center justify-between text-xs border-l-2 border-[#E4E1D8] pl-3 py-1">
                                    <span class="font-mono font-semibold text-[#111315]">{{ $log->new_status->label() }}</span>
                                    <span class="font-mono text-stone-500">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
