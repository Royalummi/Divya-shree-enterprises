<x-app-layout title="My Orders" metaDescription="View your prepaid hardware and component orders at Divya Shree Enterprises.">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <p class="text-xs font-mono uppercase tracking-[0.2em] text-[#EA580C]">Customer Portal</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">My Orders</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('account.orders.index') }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-semibold border {{ !$activeStatus ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-400' }}">
                    All
                </a>
                @foreach ($statuses as $status)
                    <a href="{{ route('account.orders.index', ['status' => $status->value]) }}"
                       class="rounded-full px-3.5 py-1.5 text-xs font-semibold border {{ $activeStatus === $status ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-400' }}">
                        {{ $status->label() }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-3xl border border-slate-200 bg-white p-12 text-center">
                <h2 class="text-lg font-bold text-slate-900">No orders found</h2>
                <p class="text-sm text-slate-500 mt-1">Browse tested phones and genuine spare components to place your first prepaid order.</p>
                <a href="{{ route('products.index') }}" class="inline-block mt-4 rounded-full bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                    Browse Catalog
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $order->order_number }}</span>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $order->order_status->badgeClasses() }}">
                                    {{ $order->order_status->label() }}
                                </span>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $order->payment_status->badgeClasses() }}">
                                    {{ $order->payment_status->label() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Placed on {{ $order->created_at->format('d M Y, h:i A') }} &middot; {{ $order->items->sum('quantity') }} items
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-mono font-bold text-slate-900">&#8377;{{ number_format((float) $order->grand_total, 2) }}</span>
                            @if ($order->isPaid())
                                <a href="{{ route('orders.invoice', $order) }}" class="rounded-full border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    GST PDF
                                </a>
                            @else
                                <a href="{{ route('checkout.payment', $order->order_number) }}" class="rounded-full bg-[#EA580C] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">
                                    Pay Now
                                </a>
                            @endif
                            <a href="{{ route('account.orders.show', $order) }}" class="rounded-full bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#EA580C]">
                                View Details
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div>{{ $orders->links() }}</div>
        @endif
    </div>
</x-app-layout>
