<x-app-layout title="Enquiry Cart">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="pb-6 border-b border-[#E4E1D8] flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Phase 1 Quote Basket</span>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#111315]">Your Enquiry Cart</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Review selected phones or spare components and submit one combined quote request to Divya Shree Enterprises.
                </p>
            </div>
            <a href="{{ route('products.index') }}" class="text-sm font-semibold text-[#111315] hover:text-[#EA580C] transition">
                &larr; Continue Browsing
            </a>
        </div>

        @if ($errors->has('cart'))
            <div class="mt-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
                {{ $errors->first('cart') }}
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="mt-10 bg-white border border-[#E4E1D8] rounded-3xl p-12 text-center">
                <p class="font-mono text-xs uppercase tracking-wider text-stone-400">Empty Basket</p>
                <h2 class="mt-2 text-2xl font-bold text-[#111315]">No items in your Enquiry Cart yet</h2>
                <p class="mt-2 text-sm text-stone-600 max-w-md mx-auto">
                    Add used phones, repaired smartphones, or mobile spare parts from the catalog to request availability and final pricing.
                </p>
                <a href="{{ route('products.index') }}" class="mt-6 inline-flex items-center rounded-xl bg-[#EA580C] px-6 py-3 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                    Browse Catalog
                </a>
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left Column: Cart Items --}}
                <div class="lg:col-span-7 space-y-4">
                    @foreach ($items as $item)
                        @php $product = $item->product; @endphp
                        <div class="bg-white border border-[#E4E1D8] rounded-2xl p-5 flex flex-col sm:flex-row gap-5">
                            <a href="{{ route('products.show', $product) }}" class="w-24 h-24 rounded-xl bg-[#F1EFE9] overflow-hidden shrink-0 border border-[#E4E1D8]">
                                @if ($product->primaryImage)
                                    <img src="{{ $product->primaryImage->url() }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                @endif
                            </a>

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[11px] font-mono text-stone-500">{{ $product->brand->name }} · {{ $product->sku }}</span>
                                        <h3 class="font-bold text-[#111315] text-base">
                                            <a href="{{ route('products.show', $product) }}" class="hover:text-[#EA580C]">{{ $product->name }}</a>
                                        </h3>
                                    </div>
                                    <span class="font-mono tabular-nums font-bold text-[#111315]">
                                        ₹{{ number_format($item->lineEstimate(), 0) }}
                                    </span>
                                </div>

                                <p class="mt-1 text-xs font-mono text-stone-500">
                                    Unit price: {{ $product->formattedPrice() }}
                                    @if ($product->allow_direct_checkout && $product->stock_quantity >= $item->quantity)
                                        <span class="ml-2 inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">
                                            In Stock ({{ $product->stock_quantity }} available)
                                        </span>
                                    @elseif (! $product->allow_direct_checkout)
                                        <span class="ml-2 inline-flex rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                            Quote-Only Item
                                        </span>
                                    @else
                                        <span class="ml-2 inline-flex rounded-full bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-semibold text-rose-800">
                                            Only {{ $product->stock_quantity }} in stock
                                        </span>
                                    @endif
                                </p>

                                <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                                    <form method="POST" action="{{ route('enquiry-cart.update', $item) }}" class="flex flex-wrap items-end gap-2 flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label for="qty-{{ $item->id }}" class="block text-[10px] font-mono uppercase text-stone-500 mb-1">Qty</label>
                                            <input id="qty-{{ $item->id }}" type="number" name="quantity" min="1" max="99" value="{{ $item->quantity }}"
                                                   class="w-20 rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-2.5 py-1.5 text-sm font-mono focus:border-[#111315] focus:ring-0">
                                        </div>
                                        <div class="flex-1 min-w-[160px]">
                                            <label for="note-{{ $item->id }}" class="block text-[10px] font-mono uppercase text-stone-500 mb-1">Note</label>
                                            <input id="note-{{ $item->id }}" type="text" name="notes" maxlength="300" value="{{ $item->notes }}"
                                                   placeholder="Optional requirement..."
                                                   class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-1.5 text-xs focus:border-[#111315] focus:ring-0">
                                        </div>
                                        <button type="submit" class="rounded-xl border border-[#D6D3C9] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#111315] hover:bg-[#F7F6F2] transition">
                                            Update
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('enquiry-cart.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-xl px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Right Column: Direct Checkout & Optional Custom Quote --}}
                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 lg:sticky lg:top-24 shadow-bento">
                    @php
                        $freeShipThreshold = (float) config('store.free_shipping_threshold', 2000);
                        $cartEst = (float) $estimatedTotal;
                        $toFreeShipping = max(0, $freeShipThreshold - $cartEst);
                    @endphp
                    <div class="flex items-baseline justify-between pb-4 border-b border-slate-100">
                        <span class="text-xs font-mono uppercase tracking-wider text-slate-500">Cart Total (Incl. GST)</span>
                        <span class="font-mono tabular-nums text-2xl font-bold text-[#111315]">
                            ₹{{ number_format($cartEst, 0) }}
                        </span>
                    </div>

                    <div class="mt-3 rounded-xl px-3.5 py-2 text-xs font-medium {{ $toFreeShipping <= 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-900 border border-amber-200' }}">
                        @if ($toFreeShipping <= 0)
                            Free shipping unlocked (saves &#8377;{{ number_format((float) config('store.flat_shipping_fee', 99), 0) }}) &#10003;
                        @else
                            Add &#8377;{{ number_format($toFreeShipping, 0) }} more to unlock <strong>FREE delivery</strong> (otherwise &#8377;{{ number_format((float) config('store.flat_shipping_fee', 99), 0) }})
                        @endif
                    </div>

                    <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-900">Instant Prepaid Checkout</span>
                            <span class="text-[11px] font-mono text-emerald-700">GST Invoice</span>
                        </div>
                        <p class="text-xs text-emerald-800">
                            Buy directly online using Razorpay (UPI, Cards &amp; NetBanking) with instant stock reservation and GST PDF invoice.
                        </p>
                        <a href="{{ route('checkout.index') }}"
                           class="w-full inline-flex items-center justify-center rounded-full bg-[#EA580C] px-5 py-3 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                            Proceed to Direct Checkout (Razorpay) &rarr;
                        </a>
                    </div>

                    <div class="mt-5 pt-4 border-t border-stone-100" x-data="togglePanel" data-default-open="{{ $errors->hasAny(['customer_name', 'customer_phone', 'customer_email']) ? 'true' : 'false' }}">
                        <button type="button" @click="toggle"
                                class="w-full flex items-center justify-between text-xs font-semibold text-stone-600 hover:text-[#111315] transition">
                            <span>Need a custom wholesale / repair quote instead?</span>
                            <span class="font-mono text-[#EA580C]">Toggle Form &darr;</span>
                        </button>

                        <div x-show="open" x-cloak class="mt-4">

                    <form method="POST" action="{{ route('enquiries.store-cart') }}" class="mt-6 space-y-4">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label for="cart-hp-website">Website</label>
                            <input id="cart-hp-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                        </div>

                        <div>
                            <label for="cart-name" class="block text-xs font-medium text-stone-700 mb-1">Full Name *</label>
                            <input id="cart-name" type="text" name="customer_name" required maxlength="120"
                                   value="{{ old('customer_name', auth()->user()?->name) }}"
                                   class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#111315] focus:bg-white focus:ring-0">
                            @error('customer_name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="cart-phone" class="block text-xs font-medium text-stone-700 mb-1">10-Digit Mobile Number *</label>
                            <input id="cart-phone" type="tel" name="customer_phone" required placeholder="9876543210"
                                   value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                   class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#111315] focus:bg-white focus:ring-0">
                            @error('customer_phone') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="cart-email" class="block text-xs font-medium text-stone-700 mb-1">Email (optional)</label>
                                <input id="cart-email" type="email" name="customer_email" maxlength="160"
                                       value="{{ old('customer_email', auth()->user()?->email) }}"
                                       class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#111315] focus:bg-white focus:ring-0">
                                @error('customer_email') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cart-city" class="block text-xs font-medium text-stone-700 mb-1">City</label>
                                <input id="cart-city" type="text" name="city" maxlength="100" value="{{ old('city') }}"
                                       placeholder="e.g. Bengaluru"
                                       class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#111315] focus:bg-white focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-stone-700 mb-1.5">Preferred Contact Method *</span>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($contactOptions as $contact)
                                    <label class="flex items-center justify-center gap-1.5 rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-2.5 py-2 text-xs font-medium cursor-pointer has-[:checked]:border-[#EA580C] has-[:checked]:bg-orange-50 has-[:checked]:text-[#C2410C]">
                                        <input type="radio" name="preferred_contact" value="{{ $contact->value }}"
                                               @checked(old('preferred_contact', 'whatsapp') === $contact->value)
                                               class="text-[#EA580C] focus:ring-[#EA580C]">
                                        <span>{{ $contact->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="cart-message" class="block text-xs font-medium text-stone-700 mb-1">Message / Delivery Preferences</label>
                            <textarea id="cart-message" name="customer_message" rows="3" maxlength="1000"
                                      placeholder="Mention wholesale quantity, pickup/courier preference, or repair queries..."
                                      class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#111315] focus:bg-white focus:ring-0">{{ old('customer_message') }}</textarea>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-[#EA580C] px-6 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-[#C2410C] transition">
                            Submit Enquiry Request
                        </button>
                    </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
