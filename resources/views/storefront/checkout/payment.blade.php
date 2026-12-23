<x-app-layout title="Complete Payment" metaDescription="Complete your secure Razorpay prepaid payment for Divya Shree Enterprises.">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <p class="text-xs font-mono uppercase tracking-[0.2em] text-[#EA580C]">Razorpay Prepaid Gateway</p>
                    <h1 class="text-2xl font-bold text-slate-900 mt-1">Order {{ $order->order_number }}</h1>
                </div>
                <div class="text-right">
                    <p class="text-xs text-slate-500">Amount Payable</p>
                    <p class="text-2xl font-bold font-mono text-slate-900">&#8377;{{ number_format((float) $order->grand_total, 2) }}</p>
                </div>
            </div>

            @if (session('checkout_error'))
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('checkout_error') }}
                </div>
            @endif

            @if ($gatewayError)
                <div class="mt-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    {{ $gatewayError }}
                </div>
            @endif

            <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-600">Customer</span>
                    <span class="font-semibold text-slate-900">{{ $order->customer_name }} ({{ $order->customer_phone }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Items</span>
                    <span class="font-semibold text-slate-900">{{ $order->items->sum('quantity') }} items</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Tax Breakdown (GST)</span>
                    <span class="font-mono text-slate-800">&#8377;{{ number_format((float) $order->gst_total, 2) }}</span>
                </div>
            </div>

            @if ($payment && $razorpayKey)
                <div class="mt-6 space-y-4"
                     x-data="razorpayCheckout"
                     data-key="{{ $razorpayKey }}"
                     data-amount="{{ (int) round((float) $payment->amount * 100) }}"
                     data-currency="{{ $payment->currency }}"
                     data-order-id="{{ $payment->gateway_order_id }}"
                     data-name="Divya Shree Enterprises"
                     data-description="Prepaid Order {{ $order->order_number }}"
                     data-prefill-name="{{ $order->customer_name }}"
                     data-prefill-email="{{ $order->customer_email ?? '' }}"
                     data-prefill-contact="{{ $order->customer_phone }}">

                    <form x-ref="verifyForm" method="POST" action="{{ route('checkout.razorpay.verify', $order->order_number) }}" class="hidden">
                        @csrf
                        <input type="hidden" name="razorpay_order_id" x-ref="inputOrderId">
                        <input type="hidden" name="razorpay_payment_id" x-ref="inputPaymentId">
                        <input type="hidden" name="razorpay_signature" x-ref="inputSignature">
                    </form>

                    <button type="button"
                            @click="openModal"
                            class="w-full rounded-full bg-[#EA580C] px-6 py-4 text-sm font-bold text-white hover:bg-slate-900 transition shadow-sm">
                        Pay &#8377;{{ number_format((float) $order->grand_total, 2) }} via Razorpay (UPI / Card / NetBanking)
                    </button>

                    <p class="text-xs text-slate-500 text-center">
                        Powered by Razorpay. Stock is reserved &amp; GST Tax Invoice is generated immediately upon payment verification.
                    </p>
                </div>

                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            @else
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('checkout.payment', $order->order_number) }}" class="rounded-full bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                        Retry Gateway Initialization
                    </a>
                    <a href="{{ route('cart.index') }}" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">
                        Back to Cart
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
