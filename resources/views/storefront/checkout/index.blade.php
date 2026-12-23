<x-app-layout title="Order Checkout" metaDescription="Complete your prepaid online checkout with Razorpay at Divya Shree Enterprises.">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <p class="text-xs font-mono uppercase tracking-[0.2em] text-[#EA580C]">Direct Prepaid Checkout</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Shipping &amp; GST Tax Summary</h1>
                <p class="text-sm text-slate-500 mt-1">Secure online checkout via Razorpay (UPI, Cards &amp; NetBanking). Cash on Delivery is not available.</p>
            </div>
            <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-slate-700 hover:text-[#EA580C] transition">
                &larr; Back to Cart
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                <p class="font-semibold mb-1">Please fix the following details before continuing:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($stockIssues->isNotEmpty())
            <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                <p class="font-semibold">Some items in your cart are unavailable for direct checkout or exceed current stock:</p>
                <ul class="list-disc list-inside mt-1 space-y-1">
                    @foreach ($stockIssues as $issueItem)
                        <li>
                            {{ $issueItem->product?->name ?? 'Unavailable item' }}
                            (Requested: {{ $issueItem->quantity }}, In stock: {{ $issueItem->product?->stock_quantity ?? 0 }})
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('cart.index') }}" class="inline-block mt-2 font-semibold underline">Adjust cart quantities &rarr;</a>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.place-order') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-8" x-data="checkoutAddressForm">
            @csrf
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            <div class="lg:col-span-7 space-y-6">
                @auth
                    @if ($addresses->isNotEmpty())
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex items-center justify-between gap-4 mb-4">
                                <h2 class="text-base font-bold text-slate-900">Select Saved Delivery Address</h2>
                                <a href="{{ route('account.addresses.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Manage Addresses</a>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($addresses as $addr)
                                    <label class="relative flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:border-slate-400 transition">
                                        <input type="radio"
                                               name="address_id"
                                               value="{{ $addr->id }}"
                                               data-use-saved="true"
                                               @change="selectSaved"
                                               @checked((string) old('address_id', $addresses->firstWhere('is_default', true)?->id) === (string) $addr->id)
                                               class="mt-1 text-[#EA580C] focus:ring-[#EA580C]">
                                        <div class="text-xs text-slate-600 leading-relaxed">
                                            <div class="font-bold text-slate-900 text-sm">
                                                {{ $addr->label }} — {{ $addr->full_name }}
                                            </div>
                                            <div>{{ $addr->address_line_1 }}@if($addr->address_line_2), {{ $addr->address_line_2 }}@endif</div>
                                            <div>{{ $addr->city }}, {{ $addr->state }} - {{ $addr->pincode }}</div>
                                            <div class="font-mono mt-1">{{ $addr->phone }}</div>
                                        </div>
                                    </label>
                                @endforeach

                                <label class="relative flex items-start gap-3 rounded-xl border border-dashed border-slate-300 p-4 cursor-pointer hover:border-slate-500 transition">
                                    <input type="radio"
                                           name="address_id"
                                           value=""
                                           data-use-saved="false"
                                           @change="selectNew"
                                           @checked(old('address_id') === '' || ($addresses->isEmpty()))
                                           class="mt-1 text-[#EA580C] focus:ring-[#EA580C]">
                                    <div class="text-xs text-slate-600">
                                        <div class="font-bold text-slate-900 text-sm">Ship to a New Address</div>
                                        <p class="mt-0.5">Enter custom delivery details below.</p>
                                    </div>
                                </label>
                            </div>
                        </section>
                    @endif
                @endauth

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Contact &amp; Delivery Address</h2>
                            <p x-show="showNewAddressFields" class="text-xs text-slate-500 mt-0.5">Enter recipient and delivery details below.</p>
                            <p x-show="!showNewAddressFields" x-cloak class="text-xs text-emerald-700 font-medium mt-0.5">
                                Using contact &amp; street details from your selected saved address above.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="customer_email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address (for order &amp; GST invoice alerts)</label>
                            <input id="customer_email" type="email" name="customer_email"
                                   value="{{ old('customer_email', auth()->user()?->email) }}"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                    </div>

                    <div x-show="showNewAddressFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                        <div>
                            <label for="customer_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name *</label>
                            <input id="customer_name" type="text" name="customer_name"
                                   value="{{ old('customer_name', auth()->user()?->name) }}"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs font-semibold text-slate-700 mb-1.5">10-Digit Mobile Number *</label>
                            <input id="customer_phone" type="tel" name="customer_phone"
                                   value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                   placeholder="9876543210"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_1" class="block text-xs font-semibold text-slate-700 mb-1.5">Address Line 1 *</label>
                            <input id="address_line_1" type="text" name="address_line_1" value="{{ old('address_line_1') }}"
                                   placeholder="House / Flat / Shop No., Street"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line_2" class="block text-xs font-semibold text-slate-700 mb-1.5">Address Line 2 / Landmark</label>
                            <input id="address_line_2" type="text" name="address_line_2" value="{{ old('address_line_2') }}"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="city" class="block text-xs font-semibold text-slate-700 mb-1.5">City *</label>
                            <input id="city" type="text" name="city" value="{{ old('city') }}"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="state" class="block text-xs font-semibold text-slate-700 mb-1.5">State * (determines CGST/SGST vs IGST)</label>
                            <input id="state" type="text" name="state" value="{{ old('state', 'Karnataka') }}"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="pincode" class="block text-xs font-semibold text-slate-700 mb-1.5">6-Digit PIN Code *</label>
                            <input id="pincode" type="text" name="pincode" value="{{ old('pincode') }}"
                                   placeholder="560001"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        @auth
                            <div class="flex items-end pb-2">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="save_address" value="1" @checked(old('save_address')) class="rounded text-[#EA580C]">
                                    <span>Save this address to my account</span>
                                </label>
                            </div>
                        @endauth
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                        <div>
                            <label for="billing_gstin" class="block text-xs font-semibold text-slate-700 mb-1.5">Business GSTIN (Optional for B2B Tax Invoice)</label>
                            <input id="billing_gstin" type="text" name="billing_gstin" value="{{ old('billing_gstin') }}"
                                   placeholder="29ABCDE1234F1Z5"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="landmark" class="block text-xs font-semibold text-slate-700 mb-1.5">Nearest Landmark (Optional)</label>
                            <input id="landmark" type="text" name="landmark" value="{{ old('landmark') }}"
                                   placeholder="Opposite Metro Station"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-5">
                <div class="sticky top-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <h2 class="text-base font-bold text-slate-900">Order Summary ({{ $items->sum('quantity') }} items)</h2>
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">Prepaid Only</span>
                    </div>

                    <ul class="divide-y divide-slate-100 max-h-64 overflow-y-auto pr-1">
                        @foreach ($items as $item)
                            <li class="py-3 flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->product?->name ?? 'Product' }}</p>
                                    <p class="text-xs text-slate-500 font-mono">
                                        Qty {{ $item->quantity }} &times; &#8377;{{ number_format((float) ($item->product?->price ?? 0), 2) }}
                                        &middot; HSN {{ $item->product?->hsn_code ?? '85171300' }}
                                    </p>
                                </div>
                                <div class="font-semibold text-slate-900 whitespace-nowrap">
                                    &#8377;{{ number_format((float) ($item->product?->price ?? 0) * $item->quantity, 2) }}
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="space-y-2 border-t border-slate-200 pt-4 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <dt>Taxable Value (excl. GST)</dt>
                            <dd class="font-mono">&#8377;{{ number_format($totals['taxable_amount'], 2) }}</dd>
                        </div>
                        @if ($totals['cgst_amount'] > 0 || $totals['sgst_amount'] > 0)
                            <div class="flex justify-between text-slate-600">
                                <dt>Estimated CGST + SGST</dt>
                                <dd class="font-mono">&#8377;{{ number_format($totals['cgst_amount'] + $totals['sgst_amount'], 2) }}</dd>
                            </div>
                        @else
                            <div class="flex justify-between text-slate-600">
                                <dt>Estimated IGST</dt>
                                <dd class="font-mono">&#8377;{{ number_format($totals['igst_amount'], 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between text-slate-600">
                            <dt>Shipping</dt>
                            <dd class="font-mono">
                                @if ($totals['shipping_total'] > 0)
                                    &#8377;{{ number_format($totals['shipping_total'], 2) }}
                                @else
                                    <span class="text-emerald-700 font-semibold">FREE</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-slate-900">
                            <dt>Payable Total</dt>
                            <dd class="font-mono text-lg text-[#EA580C]">&#8377;{{ number_format($totals['grand_total'], 2) }}</dd>
                        </div>
                    </dl>

                    <button type="submit"
                            @disabled($stockIssues->isNotEmpty())
                            class="w-full rounded-full bg-slate-900 px-6 py-3.5 text-sm font-semibold text-white hover:bg-[#EA580C] disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm">
                        Proceed to Razorpay Payment &rarr;
                    </button>

                    <p class="text-[11px] text-slate-500 text-center leading-relaxed">
                        Final CGST/SGST or IGST and order totals are securely calculated server-side based on your shipping state. Instant GST PDF invoice issued after payment verification.
                    </p>
                </div>
            </aside>
        </form>
    </div>
</x-app-layout>
