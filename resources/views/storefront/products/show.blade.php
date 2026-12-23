@php
    $images = $product->images;
    $initialImage = $images->first()?->url();
    $savingsPercent = ($product->compare_at_price && (float) $product->compare_at_price > (float) $product->price)
        ? (int) round((((float) $product->compare_at_price - (float) $product->price) / (float) $product->compare_at_price) * 100)
        : null;
@endphp
<x-app-layout
    :title="$product->name"
    :metaDescription="$product->short_description ?: $product->name.' — '.$product->product_type->label().' from Divya Shree Enterprises with GST Invoice.'"
    :canonicalUrl="route('products.show', $product)"
    ogType="product"
    :ogImage="$initialImage"
    :schemas="$schemas ?? []">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        {{-- Breadcrumb --}}
        <nav class="text-xs font-mono text-stone-500 flex flex-wrap items-center gap-2">
            <a href="{{ route('home') }}" class="hover:text-[#111315]">Home</a>
            <span>/</span>
            <a href="{{ route('products.category', $product->category) }}" class="hover:text-[#111315]">{{ $product->category->name }}</a>
            <span>/</span>
            <span class="text-[#111315]">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            {{-- Left Column: Sticky Gallery + Bench QC Assurance Card --}}
            <div class="lg:col-span-6 lg:sticky lg:top-24 space-y-5" x-data="productGallery" data-initial-url="{{ $initialImage ?? '' }}">
                <div class="bg-white border border-[#E4E1D8] rounded-[28px] p-3 shadow-xs">
                    <div class="aspect-square rounded-2xl bg-[#F1EFE9] flex items-center justify-center relative overflow-hidden">
                        <div class="absolute top-4 left-4 z-10 flex items-center gap-2">
                            <x-product-type-badge :type="$product->product_type" class="shadow-sm" />
                            @if ($product->phoneSpec)
                                <x-condition-badge :grade="$product->phoneSpec->condition_grade" class="shadow-sm" />
                            @elseif ($product->componentSpec)
                                <x-condition-badge :grade="$product->componentSpec->quality_grade" class="shadow-sm" />
                            @endif
                        </div>

                        @if ($initialImage)
                            <img
                                src="{{ $initialImage }}"
                                :src="activeUrl"
                                alt="{{ $product->name }}"
                                class="w-full h-full object-cover"
                            >
                        @else
                            <div class="text-center text-stone-400 p-10">
                                @if ($product->product_type->isPhone())
                                    <svg class="w-28 h-28 mx-auto stroke-[1.2] text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
                                        <path stroke-linecap="round" d="M10.5 5.5h3M11.5 18.5h1" />
                                    </svg>
                                @else
                                    <svg class="w-28 h-28 mx-auto stroke-[1.2] text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <rect x="5" y="5" width="14" height="14" rx="2" />
                                        <rect x="9" y="9" width="6" height="6" rx="0.5" />
                                        <path stroke-linecap="round" d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M15 9h0M2 15h3M19 9h3M19 15h3" />
                                    </svg>
                                @endif
                                <p class="mt-3 font-mono text-xs uppercase tracking-wider text-stone-500">
                                    {{ $product->brand->name }} · {{ $product->sku }}
                                </p>
                            </div>
                        @endif
                    </div>

                    @if ($images->count() > 1)
                        <div class="mt-3 grid grid-cols-5 gap-2.5">
                            @foreach ($images as $img)
                                <button
                                    type="button"
                                    data-url="{{ $img->url() }}"
                                    @click="select"
                                    :class="{
                                        'border-[#EA580C] ring-2 ring-[#EA580C]/25': activeUrl === '{{ $img->url() }}',
                                        'border-[#E4E1D8] hover:border-stone-400': activeUrl !== '{{ $img->url() }}'
                                    }"
                                    class="aspect-square rounded-xl bg-[#F7F6F2] border overflow-hidden transition"
                                >
                                    <img src="{{ $img->url() }}" alt="{{ $img->alt_text ?? $product->name }}" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Bench Inspection Assurance Card --}}
                <div class="bg-white border border-[#E4E1D8] rounded-3xl p-5 grid grid-cols-3 gap-3 text-center">
                    <div class="p-3 rounded-2xl bg-[#F7F6F2]">
                        <span class="block font-mono text-[10px] uppercase text-stone-500">Testing</span>
                        <span class="mt-1 block text-xs font-bold text-[#111315]">32-Point QC</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-[#F7F6F2]">
                        <span class="block font-mono text-[10px] uppercase text-stone-500">Warranty</span>
                        <span class="mt-1 block text-xs font-bold text-emerald-800">{{ $product->warrantyLabel() }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-[#F7F6F2]">
                        <span class="block font-mono text-[10px] uppercase text-stone-500">Quote Desk</span>
                        <span class="mt-1 block text-xs font-bold text-[#EA580C]">Direct Response</span>
                    </div>
                </div>
            </div>

            {{-- Right Column: Decision Stack & Specs --}}
            <div class="lg:col-span-6 space-y-6">
                <div class="bg-white border border-[#E4E1D8] rounded-[28px] p-6 sm:p-8 shadow-xs">
                    <div class="flex items-center justify-between gap-4 text-xs font-mono text-stone-500">
                        <span class="uppercase tracking-wider font-semibold">{{ $product->brand->name }} · {{ $product->category->name }}</span>
                        <span class="inline-flex items-center gap-1.5 {{ $product->isInStock() ? 'text-emerald-700 font-semibold' : 'text-amber-700 font-semibold' }}">
                            <span class="w-2 h-2 rounded-full {{ $product->isInStock() ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            {{ $product->isInStock() ? $product->stock_quantity.' Available' : 'Available on Enquiry' }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111315]">
                        {{ $product->name }}
                    </h1>

                    @if ($product->short_description)
                        <p class="mt-3 text-sm sm:text-base text-stone-600 leading-relaxed">
                            {{ $product->short_description }}
                        </p>
                    @endif

                    {{-- Price Block --}}
                    <div class="mt-6 pt-6 border-t border-[#F1EFE9] flex flex-wrap items-baseline gap-3">
                        <span class="font-mono tabular-nums text-3xl sm:text-4xl font-extrabold text-[#111315]">
                            {{ $product->formattedPrice() }}
                        </span>
                        @if ($savingsPercent)
                            <span class="font-mono text-base text-stone-400 line-through tabular-nums">
                                ₹{{ number_format((float) $product->compare_at_price, 0) }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono text-xs font-bold">
                                Save {{ $savingsPercent }}%
                            </span>
                        @endif
                    </div>
                    <p class="mt-1.5 text-xs font-mono text-stone-500">
                        @if ($product->allow_direct_checkout && $product->isInStock())
                            Direct Prepaid Checkout (Razorpay) · GST {{ number_format((float) ($product->gst_rate ?? 18), 0) }}% Included · {{ $product->warrantyLabel() }}
                        @else
                            Indicative quote price in INR · {{ $product->warrantyLabel() }}
                        @endif
                    </p>

                    {{-- Repaired Phone Transparency Panel --}}
                    @if ($product->phoneSpec?->repair_summary)
                        <div class="mt-6 p-4 rounded-2xl bg-emerald-50/75 border border-emerald-200">
                            <p class="text-xs font-mono uppercase tracking-wider font-bold text-emerald-900">
                                Technician Repair Summary
                            </p>
                            <p class="mt-1.5 text-sm text-emerald-950 leading-relaxed">
                                {{ $product->phoneSpec->repair_summary }}
                            </p>
                        </div>
                    @endif

                    {{-- Phase 1 Enquiry Actions: Stepper + Add to Cart + Quick Enquire --}}
                    <div class="mt-7 pt-6 border-t border-[#F1EFE9] space-y-5" x-data="togglePanel" data-default-open="{{ $errors->any() ? 'true' : 'false' }}">
                        <form method="POST" action="{{ route('enquiry-cart.store') }}" class="space-y-3.5">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4" x-data="qtyStepper" data-initial-qty="1">
                                    <label for="cart-qty" class="block text-[11px] font-mono uppercase tracking-wider text-stone-500 mb-1">Quantity</label>
                                    <div class="flex items-center rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] overflow-hidden">
                                        <button type="button" @click="decrement" class="px-3 py-2.5 text-sm font-bold text-stone-700 hover:bg-white transition" aria-label="Decrease quantity">-</button>
                                        <input id="cart-qty" type="number" name="quantity" min="1" max="99" x-model="qty"
                                               class="w-full border-0 bg-transparent text-center text-sm font-mono font-bold text-[#111315] focus:ring-0">
                                        <button type="button" @click="increment" class="px-3 py-2.5 text-sm font-bold text-stone-700 hover:bg-white transition" aria-label="Increase quantity">+</button>
                                    </div>
                                </div>
                                <div class="sm:col-span-8">
                                    <label for="cart-notes" class="block text-[11px] font-mono uppercase tracking-wider text-stone-500 mb-1">Optional Item Note</label>
                                    <input id="cart-notes" type="text" name="notes" maxlength="300" placeholder="e.g. Need bulk quote or live battery screenshot"
                                           class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#111315] focus:bg-white focus:ring-0">
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-3">
                                @if ($product->allow_direct_checkout && $product->isInStock())
                                    <button type="submit"
                                            name="redirect_to"
                                            value="checkout"
                                            class="flex-1 inline-flex items-center justify-center rounded-full bg-[#EA580C] px-6 py-3.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition shadow-sm">
                                        Buy Now (Razorpay) &rarr;
                                    </button>
                                @endif
                                <button type="submit"
                                        name="redirect_to"
                                        value="cart"
                                        class="flex-1 inline-flex items-center justify-center rounded-full {{ $product->allow_direct_checkout && $product->isInStock() ? 'border border-[#D6D3C9] bg-white text-[#111315] hover:border-[#111315]' : 'bg-[#EA580C] text-white hover:bg-[#C2410C]' }} px-6 py-3.5 text-sm font-semibold transition">
                                    {{ $product->allow_direct_checkout && $product->isInStock() ? 'Add to Cart' : 'Add to Enquiry Cart' }}
                                </button>
                                <button type="button"
                                        @click="toggle"
                                        class="inline-flex items-center justify-center rounded-full bg-[#111315] px-6 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-stone-800 transition">
                                    Quick Enquire
                                </button>
                            </div>
                            @if ($product->allow_direct_checkout && $product->isInStock())
                                <p class="text-[11px] text-emerald-800 font-medium">
                                    In Stock ({{ $product->stock_quantity }} units) · HSN {{ $product->hsn_code ?: '8517' }} · GST {{ number_format((float) ($product->gst_rate ?? 18), 0) }}% included · Instant GST Invoice PDF.
                                </p>
                            @endif

                            {{-- AEO Scannable Quick Facts Summary --}}
                            <dl class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 border-t border-stone-100 text-[11px]">
                                <div class="rounded-xl bg-[#F7F6F2] px-3 py-2 border border-[#E4E1D8]">
                                    <dt class="font-mono text-stone-400">SKU</dt>
                                    <dd class="font-mono font-bold text-[#111315] truncate">{{ $product->sku }}</dd>
                                </div>
                                <div class="rounded-xl bg-[#F7F6F2] px-3 py-2 border border-[#E4E1D8]">
                                    <dt class="font-mono text-stone-400">Warranty</dt>
                                    <dd class="font-bold text-emerald-800">{{ $product->warrantyLabel() }}</dd>
                                </div>
                                <div class="rounded-xl bg-[#F7F6F2] px-3 py-2 border border-[#E4E1D8]">
                                    <dt class="font-mono text-stone-400">HSN / GST</dt>
                                    <dd class="font-mono font-bold text-[#111315]">{{ $product->hsn_code ?: '8517' }} ({{ number_format((float) ($product->gst_rate ?? 18), 0) }}%)</dd>
                                </div>
                                <div class="rounded-xl bg-[#F7F6F2] px-3 py-2 border border-[#E4E1D8]">
                                    <dt class="font-mono text-stone-400">Payment</dt>
                                    <dd class="font-bold text-[#EA580C]">{{ $product->allow_direct_checkout ? 'Razorpay Prepaid' : 'Quote Desk' }}</dd>
                                </div>
                            </dl>
                        </form>

                        {{-- Single-Product Quick Enquiry Form --}}
                        <div x-show="open" x-cloak class="p-5 sm:p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <p class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Single-Item Quick Enquiry</p>
                                    <h3 class="text-sm font-bold text-[#111315]">Get a direct quote for {{ $product->name }}</h3>
                                </div>
                                <button type="button" @click="close" class="text-xs font-mono text-stone-500 hover:text-[#111315]">Close</button>
                            </div>

                            <form method="POST" action="{{ route('enquiries.store-single', $product) }}" class="space-y-3.5">
                                @csrf
                                <div class="hidden" aria-hidden="true">
                                    <label for="hp-website">Website</label>
                                    <input id="hp-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="qe-name" class="block text-xs font-medium text-stone-700 mb-1">Your Name *</label>
                                        <input id="qe-name" type="text" name="customer_name" required maxlength="120"
                                               value="{{ old('customer_name', auth()->user()?->name) }}"
                                               class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm focus:border-[#111315] focus:ring-0">
                                        @error('customer_name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="qe-phone" class="block text-xs font-medium text-stone-700 mb-1">10-Digit Mobile *</label>
                                        <input id="qe-phone" type="tel" name="customer_phone" required placeholder="9876543210"
                                               value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                               class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm font-mono focus:border-[#111315] focus:ring-0">
                                        @error('customer_phone') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label for="qe-email" class="block text-xs font-medium text-stone-700 mb-1">Email (optional)</label>
                                        <input id="qe-email" type="email" name="customer_email" maxlength="160"
                                               value="{{ old('customer_email', auth()->user()?->email) }}"
                                               class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm focus:border-[#111315] focus:ring-0">
                                        @error('customer_email') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="qe-city" class="block text-xs font-medium text-stone-700 mb-1">City</label>
                                        <input id="qe-city" type="text" name="city" maxlength="100" value="{{ old('city') }}"
                                               placeholder="e.g. Bengaluru"
                                               class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm focus:border-[#111315] focus:ring-0">
                                    </div>
                                    <div>
                                        <label for="qe-qty" class="block text-xs font-medium text-stone-700 mb-1">Quantity *</label>
                                        <input id="qe-qty" type="number" name="quantity" min="1" max="99" required value="{{ old('quantity', 1) }}"
                                               class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm font-mono focus:border-[#111315] focus:ring-0">
                                    </div>
                                </div>

                                <div>
                                    <span class="block text-xs font-medium text-stone-700 mb-1">Preferred Contact Method *</span>
                                    <div class="grid grid-cols-3 gap-2">
                                        @foreach (\App\Enums\PreferredContact::cases() as $contact)
                                            <label class="flex items-center justify-center gap-1.5 rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-xs font-medium cursor-pointer has-[:checked]:border-[#EA580C] has-[:checked]:bg-orange-50 has-[:checked]:text-[#C2410C]">
                                                <input type="radio" name="preferred_contact" value="{{ $contact->value }}"
                                                       @checked(old('preferred_contact', 'whatsapp') === $contact->value)
                                                       class="text-[#EA580C] focus:ring-[#EA580C]">
                                                <span>{{ $contact->label() }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div>
                                    <label for="qe-msg" class="block text-xs font-medium text-stone-700 mb-1">Message / Questions</label>
                                    <textarea id="qe-msg" name="customer_message" rows="2" maxlength="1000"
                                              placeholder="Ask about availability, pickup/delivery, or warranty..."
                                              class="w-full rounded-xl border border-[#D6D3C9] bg-white px-3 py-2 text-sm focus:border-[#111315] focus:ring-0">{{ old('customer_message') }}</textarea>
                                </div>

                                <button type="submit" class="w-full rounded-full bg-[#EA580C] px-5 py-3 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                                    Submit Quick Enquiry
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Full Specifications Table --}}
                <x-spec-table :product="$product" />

                @if ($product->description)
                    <div class="bg-white border border-[#E4E1D8] rounded-3xl p-6">
                        <h2 class="text-xs font-mono uppercase tracking-wider text-stone-500 font-semibold">Detailed Notes</h2>
                        <p class="mt-3 text-sm text-stone-700 leading-relaxed whitespace-pre-line">{{ $product->description }}</p>
                    </div>
                @endif

                @if ($product->bulkPricingTiers->isNotEmpty())
                    <div class="bg-orange-50/70 border border-orange-200 rounded-3xl p-6">
                        <h2 class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-bold">Wholesale &amp; Repair Counter Bulk Pricing</h2>
                        <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                            @foreach ($product->bulkPricingTiers as $tier)
                                <div class="rounded-xl bg-white border border-orange-200 px-3 py-2.5">
                                    <span class="block font-mono text-stone-500">{{ $tier->min_quantity }}+ Units</span>
                                    <span class="font-mono text-sm font-bold text-[#111315]">&#8377;{{ number_format((float) $tier->unit_price, 2) }} / ea</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @auth
                    <form method="POST" action="{{ route('account.wishlist.toggle', $product) }}" class="pt-1">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-full border {{ ($isWishlisted ?? false) ? 'border-rose-300 bg-rose-50 text-rose-800' : 'border-[#D6D3C9] bg-white text-stone-700 hover:border-[#111315]' }} px-4 py-2 text-xs font-semibold transition">
                            <span>{{ ($isWishlisted ?? false) ? 'Saved in Wishlist ♥' : 'Save to Wishlist ♡' }}</span>
                        </button>
                    </form>
                @endauth
            </div>
        </div>

        {{-- Verified Buyer Reviews Section --}}
        <section class="mt-14 pt-10 border-t border-[#E4E1D8] space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Verified Buyers</span>
                    <h2 class="text-2xl font-bold text-[#111315] mt-1">
                        Customer Reviews
                        @if ($product->approvedReviews->isNotEmpty())
                            <span class="ml-2 text-base font-mono text-amber-600">
                                &#9733; {{ number_format((float) $product->approvedReviews->avg('rating'), 1) }} ({{ $product->approvedReviews->count() }})
                            </span>
                        @endif
                    </h2>
                </div>
            </div>

            @if (session('review_status'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('review_status') }}</div>
            @endif
            @if (session('review_error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">{{ session('review_error') }}</div>
            @endif

            @if ($canReview ?? false)
                <form method="POST" action="{{ route('products.reviews.store', $product) }}" class="rounded-3xl bg-white border border-[#E4E1D8] p-6 space-y-4">
                    @csrf
                    <h3 class="text-sm font-bold text-[#111315]">{{ $existingReview ? 'Update Your Verified Buyer Review' : 'Write a Verified Buyer Review' }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div>
                            <label for="rev-rating" class="block text-xs font-semibold text-stone-700 mb-1">Rating *</label>
                            <select id="rev-rating" name="rating" class="w-full rounded-xl border-[#D6D3C9] text-sm">
                                @for ($r = 5; $r >= 1; $r--)
                                    <option value="{{ $r }}" @selected((int) old('rating', $existingReview?->rating ?? 5) === $r)>{{ $r }} Stars</option>
                                @endfor
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label for="rev-title" class="block text-xs font-semibold text-stone-700 mb-1">Headline *</label>
                            <input id="rev-title" type="text" name="title" required maxlength="120" value="{{ old('title', $existingReview?->title) }}" placeholder="Great battery & condition"
                                   class="w-full rounded-xl border-[#D6D3C9] text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="rev-comment" class="block text-xs font-semibold text-stone-700 mb-1">Review Details *</label>
                        <textarea id="rev-comment" name="comment" rows="2" required maxlength="1500" class="w-full rounded-xl border-[#D6D3C9] text-sm">{{ old('comment', $existingReview?->comment) }}</textarea>
                    </div>
                    <button type="submit" class="rounded-full bg-[#111315] px-6 py-2.5 text-xs font-semibold text-white hover:bg-[#EA580C]">Submit Review</button>
                </form>
            @endif

            @if ($product->approvedReviews->isEmpty())
                <p class="text-sm text-stone-500">No verified buyer reviews yet for this listing.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($product->approvedReviews as $review)
                        <article class="rounded-2xl bg-white border border-[#E4E1D8] p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-mono font-bold text-amber-600">{{ $review->rating }} / 5 &#9733;</span>
                                @if ($review->is_verified_purchase)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono text-[10px] font-semibold">Verified Paid Order</span>
                                @endif
                            </div>
                            <h3 class="font-bold text-[#111315] text-sm">{{ $review->title }}</h3>
                            <p class="text-xs text-stone-600 leading-relaxed">{{ $review->comment }}</p>
                            <p class="text-[11px] font-mono text-stone-400">{{ $review->user?->name ?? 'Customer' }} &middot; {{ $review->created_at?->format('d M Y') }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Related Items --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-16 pt-12 border-t border-[#E4E1D8]">
                <h2 class="text-2xl font-bold tracking-tight text-[#111315]">Related Hardware &amp; Parts</h2>
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
