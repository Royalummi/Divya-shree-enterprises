<x-app-layout title="Track Order" metaDescription="Track your prepaid order and download your GST invoice at Divya Shree Enterprises.">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
            <p class="text-xs font-mono uppercase tracking-[0.2em] text-[#EA580C]">Public Order Tracker</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Track Your Order</h1>
            <p class="text-sm text-slate-500 mt-1">Enter both your Order Number and the 10-digit mobile number used during checkout.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('track-order.lookup') }}" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label for="order_number" class="block text-xs font-semibold text-slate-700 mb-1.5">Order Number *</label>
                    <input id="order_number" type="text" name="order_number" value="{{ old('order_number') }}"
                           placeholder="DSE-ORD-2026-0001"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-slate-900 focus:ring-0">
                </div>
                <div>
                    <label for="customer_phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile Number *</label>
                    <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}"
                           placeholder="9876543210"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-slate-900 focus:ring-0">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-full bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                        Check Order Status
                    </button>
                </div>
            </form>
        </div>

        @if ($searched && ! $order)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                No matching order was found for that Order Number and Mobile Number combination. Please verify your details and try again.
            </div>
        @endif

        @if ($order)
            <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                    <div>
                        <h2 class="text-xl font-bold font-mono text-slate-900">{{ $order->order_number }}</h2>
                        <p class="text-xs text-slate-500">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->order_status->badgeClasses() }}">{{ $order->order_status->label() }}</span>
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $order->payment_status->badgeClasses() }}">{{ $order->payment_status->label() }}</span>
                        @if ($order->isPaid())
                            <a href="{{ route('orders.invoice', $order) }}" class="rounded-full bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#EA580C]">
                                Download GST Invoice
                            </a>
                        @endif
                    </div>
                </div>

                @if ($order->courier_name || $order->tracking_number)
                    <div class="rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-900">
                        <strong>Dispatch Tracking:</strong> {{ $order->courier_name }}
                        @if ($order->tracking_number)
                            — <span class="font-mono">{{ $order->tracking_number }}</span>
                        @endif
                    </div>
                @endif

                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($order->items as $item)
                        <li class="py-2.5 flex justify-between gap-4">
                            <span>{{ $item->product_name_snapshot }} &times; {{ $item->quantity }}</span>
                            <span class="font-mono font-semibold">&#8377;{{ number_format((float) $item->line_total, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="flex justify-between border-t border-slate-200 pt-3 font-bold text-slate-900">
                    <span>Grand Total</span>
                    <span class="font-mono">&#8377;{{ number_format((float) $order->grand_total, 2) }}</span>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
