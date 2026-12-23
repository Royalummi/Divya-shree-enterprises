<x-app-layout
    title="Home"
    metaDescription="32-point inspected used smartphones, certified repaired phones, and genuine OEM spare parts with Razorpay checkout and GST tax invoices from Divya Shree Enterprises."
    :canonicalUrl="route('home')"
    :schemas="$schemas ?? []">
    @php
        $heroPrimary = $featuredProducts->first();
        $heroSecondary = $featuredProducts->slice(1, 3);
        $totalActive = max(1, (int) ($typeCounts['used_phone'] + $typeCounts['repaired_phone'] + $typeCounts['component']));
    @endphp

    {{-- 1. Full-Bleed Hardware Atelier Hero (End-to-End Background + max-w-7xl Container) --}}
    <section class="w-full bg-white bg-orbital-rings border-b border-[#E4E1D8] relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 lg:py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Left Column: Crisp Editorial Copy & Primary CTAs --}}
                <div class="lg:col-span-6 space-y-6">
                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#F7F6F2] border border-[#E4E1D8] text-[11px] font-mono font-semibold text-stone-700">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Divya Shree Enterprises &middot; 32-Point Tested &middot; Razorpay Prepaid
                    </span>

                    <h1 class="text-4xl sm:text-5xl lg:text-[60px] font-normal tracking-[-0.035em] text-[#111315] leading-[1.04]">
                        Certified Phones,<br>
                        <span class="font-extrabold">Genuine <span class="text-[#EA580C]">Parts.</span></span>
                    </h1>

                    <p class="text-sm sm:text-base text-stone-600 max-w-lg leading-relaxed">
                        Shop bench-tested used smartphones, technician-certified repaired handsets with disclosed logs, and OEM-grade mobile components — backed by instant Razorpay checkout &amp; GST Tax Invoices.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ route('products.index') }}"
                           class="inline-flex items-center gap-2 rounded-full bg-[#EA580C] px-7 py-3.5 text-xs sm:text-sm font-semibold text-white hover:bg-[#C2410C] transition shadow-sm">
                            Browse Inventory &rarr;
                        </a>
                        <a href="{{ route('track-order.create') }}"
                           class="inline-flex items-center gap-2 rounded-full bg-[#111315] px-7 py-3.5 text-xs sm:text-sm font-semibold text-white hover:bg-stone-800 transition shadow-sm">
                            Track Order
                        </a>
                    </div>

                    <div class="pt-4 border-t border-stone-100 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-mono text-stone-400 mr-1">Verticals:</span>
                        <a href="{{ route('products.index', ['product_type' => 'used_phone']) }}" class="px-3.5 py-1.5 rounded-full bg-[#F7F6F2] border border-[#E4E1D8] text-[#111315] font-semibold hover:border-[#111315] transition">
                            Used ({{ $typeCounts['used_phone'] }})
                        </a>
                        <a href="{{ route('products.index', ['product_type' => 'repaired_phone']) }}" class="px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold hover:bg-emerald-100 transition">
                            Repaired ({{ $typeCounts['repaired_phone'] }})
                        </a>
                        <a href="{{ route('products.index', ['product_type' => 'component']) }}" class="px-3.5 py-1.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 font-semibold hover:bg-sky-100 transition">
                            Spare Parts ({{ $typeCounts['component'] }})
                        </a>
                    </div>
                </div>

                {{-- Right Column: Hardware Showcase Stage Image + Floating Badges --}}
                <div class="lg:col-span-6 relative">
                    @if ($heroPrimary)
                        <div class="relative rounded-[32px] bg-[#F1EFE9] border border-[#E4E1D8] p-4 sm:p-5 shadow-bento">
                            {{-- Floating Top-Left DSE QC Seal --}}
                            <div class="hidden sm:flex items-center gap-2.5 absolute -top-4 -left-4 z-20 rounded-2xl bg-white px-3.5 py-2.5 border border-[#E4E1D8] shadow-lg -rotate-2">
                                <img src="{{ asset('images/brand/dse-terracotta-logo.jpg') }}" alt="Divya Shree Mark" class="w-8 h-8 rounded-xl object-cover">
                                <div class="leading-tight">
                                    <span class="block font-mono text-[10px] font-bold text-[#111315]">32-POINT QC</span>
                                    <span class="block text-[10px] text-emerald-700 font-semibold">GST PDF Ready</span>
                                </div>
                            </div>

                            <a href="{{ route('products.show', $heroPrimary) }}" class="group block relative rounded-2xl overflow-hidden aspect-[4/3] bg-white border border-[#E4E1D8]">
                                @if ($heroPrimary->primaryImage)
                                    <img
                                        src="{{ $heroPrimary->primaryImage->url() }}"
                                        alt="{{ $heroPrimary->name }}"
                                        class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-500"
                                    >
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-[#111315]/85 via-[#111315]/15 to-transparent"></div>

                                <div class="absolute top-3.5 right-3.5 flex items-center gap-2">
                                    <span class="px-3 py-1 rounded-full bg-emerald-600 text-white font-mono text-[10px] font-bold shadow">
                                        {{ $heroPrimary->warrantyLabel() }}
                                    </span>
                                </div>

                                <div class="absolute bottom-4 left-4 right-4 flex items-end justify-between gap-4 text-white">
                                    <div class="min-w-0">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/15 backdrop-blur-xs font-mono text-[10px] font-semibold">
                                            {{ $heroPrimary->brand->name }} &middot; {{ $heroPrimary->product_type->label() }}
                                        </span>
                                        <h2 class="mt-1.5 text-lg sm:text-xl font-bold truncate group-hover:text-amber-300 transition">
                                            {{ $heroPrimary->name }}
                                        </h2>
                                    </div>
                                    <span class="font-mono tabular-nums text-xl sm:text-2xl font-extrabold shrink-0">
                                        {{ $heroPrimary->formattedPrice() }}
                                    </span>
                                </div>
                            </a>

                            {{-- Mini Secondary Row below Hero Image --}}
                            <div class="mt-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($heroSecondary->take(2) as $mini)
                                    <a href="{{ route('products.show', $mini) }}"
                                       class="flex items-center gap-3 rounded-2xl bg-white p-3 border border-[#E4E1D8] hover:border-[#EA580C] transition group">
                                        @if ($mini->primaryImage)
                                            <img src="{{ $mini->primaryImage->url() }}" alt="{{ $mini->name }}" class="w-12 h-12 rounded-xl object-cover shrink-0">
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-[#111315] truncate group-hover:text-[#EA580C]">{{ $mini->name }}</p>
                                            <p class="text-[10px] font-mono text-stone-400">{{ $mini->product_type->label() }}</p>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-[#EA580C] shrink-0">{{ $mini->formattedPrice() }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Shop by Category (Full Multi-Category Retail Discovery) --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10" aria-labelledby="shop-by-category-heading">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Browse Departments</span>
                    <h2 id="shop-by-category-heading" class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111315]">
                        Shop by Category
                    </h2>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs sm:text-sm font-semibold text-[#EA580C] hover:text-[#111315] transition">
                    Explore all {{ $totalActive }} listings &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($categories as $category)
                    @php
                        $catPreview = $category->products->first()?->primaryImage?->url();
                        $catCount = (int) ($category->products_count ?? $category->products->count());
                        $badgeColor = match ($category->product_type->value) {
                            'used_phone' => 'bg-stone-100 text-[#111315] border-[#D6D3C9]',
                            'repaired_phone' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            default => 'bg-sky-50 text-sky-800 border-sky-200',
                        };
                    @endphp
                    <a href="{{ route('products.category', $category) }}"
                       class="group rounded-3xl bg-white border border-[#E4E1D8] p-4 flex flex-col justify-between gap-3 hover:border-[#EA580C] hover:shadow-md transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-[#F1EFE9] border border-[#E4E1D8] overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($catPreview)
                                    <img src="{{ $catPreview }}" alt="{{ $category->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                @else
                                    <span class="font-mono text-xs font-bold text-[#EA580C]">DSE</span>
                                @endif
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full border font-mono text-[10px] font-semibold {{ $badgeColor }}">
                                {{ $catCount }} {{ $catCount === 1 ? 'item' : 'items' }}
                            </span>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-[#111315] group-hover:text-[#EA580C] transition leading-snug">
                                {{ $category->name }}
                            </h3>
                            @if ($category->description)
                                <p class="mt-1 text-[11px] text-stone-500 line-clamp-2 leading-relaxed">
                                    {{ $category->description }}
                                </p>
                            @endif
                        </div>

                        <span class="text-[11px] font-mono font-semibold text-[#EA580C] group-hover:translate-x-0.5 transition">
                            Shop category &rarr;
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. Shop by Brand & Quick Budget Filters --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
        <div class="rounded-3xl bg-white border border-[#E4E1D8] px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider text-stone-400 font-semibold mr-1 shrink-0">Brands:</span>
                @foreach ($brands as $brand)
                    <a href="{{ route('products.index', ['brand' => $brand->slug]) }}"
                       class="px-2.5 py-1 rounded-full bg-[#F7F6F2] border border-[#E4E1D8] text-[11px] font-bold text-[#111315] hover:border-[#EA580C] hover:text-[#EA580C] transition whitespace-nowrap">
                        {{ $brand->name }}
                        <span class="font-mono text-[10px] text-stone-400 ml-0.5">({{ $brand->products_count ?? 0 }})</span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-[11px] shrink-0 lg:border-l lg:border-stone-100 lg:pl-4">
                <span class="font-mono uppercase tracking-wider text-stone-400 font-semibold mr-1">Quick Picks:</span>
                <a href="{{ route('products.index', ['product_type' => 'component', 'price_max' => 2000]) }}"
                   class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-800 font-semibold hover:bg-sky-100 transition whitespace-nowrap">
                    Spares &lt; ₹2k
                </a>
                <a href="{{ route('products.index', ['product_type' => 'used_phone', 'price_max' => 15000]) }}"
                   class="px-2.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-[#EA580C] font-semibold hover:bg-orange-100 transition whitespace-nowrap">
                    Phones &lt; ₹15k
                </a>
                <a href="{{ route('products.index', ['in_stock' => 1]) }}"
                   class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold hover:bg-emerald-100 transition whitespace-nowrap">
                    In-Stock Ready
                </a>
            </div>
        </div>
    </section>

    {{-- 4. Live Ready-to-Order Catalog Showcase --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10" x-data="storefrontTabs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6">
            <div>
                <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Shop Ready Inventory</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111315]">Featured Devices &amp; Spares</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-tab="featured" @click="setTab"
                        :class="featuredTabClass"
                        class="px-4 py-2 rounded-full border text-xs font-semibold transition">
                    Top Picks
                </button>
                <button type="button" data-tab="used_phone" @click="setTab"
                        :class="usedTabClass"
                        class="px-4 py-2 rounded-full border text-xs font-semibold transition">
                    Used Phones
                </button>
                <button type="button" data-tab="repaired_phone" @click="setTab"
                        :class="repairedTabClass"
                        class="px-4 py-2 rounded-full border text-xs font-semibold transition">
                    Repaired Phones
                </button>
                <button type="button" data-tab="component" @click="setTab"
                        :class="componentTabClass"
                        class="px-4 py-2 rounded-full border text-xs font-semibold transition">
                    Mobile Components
                </button>
            </div>
        </div>

        <div x-show="isFeatured" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($featuredProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div x-show="isUsed" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($usedPhones as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div x-show="isRepaired" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($repairedPhones as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div x-show="isComponent" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($components as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 rounded-full bg-white border border-[#D6D3C9] px-7 py-3 text-sm font-semibold text-[#111315] hover:border-[#111315] shadow-2xs transition">
                View Full Catalog &amp; Filters &rarr;
            </a>
        </div>
    </section>

    {{-- 5. Concise 4-Pillar E-Commerce Guarantee & Ordering Bar --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <div class="rounded-[32px] bg-white border border-[#E4E1D8] shadow-bento p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-stone-100">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Why Divya Shree Enterprises</span>
                    <h2 class="mt-1 text-xl sm:text-2xl font-extrabold text-[#111315]">Verified Hardware. Transparent Warranty &amp; GST Billing.</h2>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <a href="{{ route('repairs.create') }}" class="rounded-full bg-[#F7F6F2] border border-[#E4E1D8] px-4 py-2 text-xs font-semibold text-[#111315] hover:border-[#EA580C] transition">
                        Book Repair
                    </a>
                    <a href="{{ route('pages.warranty') }}" class="rounded-full bg-[#F7F6F2] border border-[#E4E1D8] px-4 py-2 text-xs font-semibold text-[#111315] hover:border-[#EA580C] transition">
                        Grading &amp; Warranty
                    </a>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] p-4">
                    <span class="font-mono text-[10px] font-bold text-[#111315]">01 · 32-POINT QC</span>
                    <h3 class="mt-1.5 text-sm font-bold text-[#111315]">Bench-Tested Devices</h3>
                    <p class="mt-1 text-xs text-stone-500 leading-relaxed">True Tone, Face ID, battery health %, and 5G bands checked before listing.</p>
                </div>

                <div class="rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] p-4">
                    <span class="font-mono text-[10px] font-bold text-emerald-700">02 · UP TO 90 DAYS</span>
                    <h3 class="mt-1.5 text-sm font-bold text-[#111315]">Workshop Warranty</h3>
                    <p class="mt-1 text-xs text-stone-500 leading-relaxed">Repaired phones include full part replacement logs and direct shop warranty.</p>
                </div>

                <div class="rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] p-4">
                    <span class="font-mono text-[10px] font-bold text-[#EA580C]">03 · PREPAID OR QUOTE</span>
                    <h3 class="mt-1.5 text-sm font-bold text-[#111315]">Razorpay &amp; B2B Cart</h3>
                    <p class="mt-1 text-xs text-stone-500 leading-relaxed">Instant UPI/Cards/NetBanking checkout or wholesale quote requests for bulk parts.</p>
                </div>

                <div class="rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] p-4">
                    <span class="font-mono text-[10px] font-bold text-sky-800">04 · GST TAX INVOICE</span>
                    <h3 class="mt-1.5 text-sm font-bold text-[#111315]">Instant PDF &amp; AWB</h3>
                    <p class="mt-1 text-xs text-stone-500 leading-relaxed">Download CGST/IGST PDFs with HSN codes and track courier AWB live.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. Clean 3-Card Testimonials Carousel --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10" x-data="testimonialCarousel">
        <div class="rounded-[36px] bg-white border border-[#E4E1D8] shadow-bento p-8 sm:p-12">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-[#111315]">Testimonials</h2>
                <div class="flex items-center gap-2">
                    <button type="button" @click="prevPage" aria-label="Previous testimonials"
                            class="w-10 h-10 rounded-full border border-[#D6D3C9] bg-white text-[#111315] hover:border-[#111315] flex items-center justify-center transition">
                        &larr;
                    </button>
                    <button type="button" @click="nextPage" aria-label="Next testimonials"
                            class="w-10 h-10 rounded-full border border-[#D6D3C9] bg-white text-[#111315] hover:border-[#111315] flex items-center justify-center transition">
                        &rarr;
                    </button>
                </div>
            </div>

            {{-- Slide 1 --}}
            <div x-show="isPageZero" class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            Picked up a Mint iPhone 13 with 92% battery health. Every spec on the site matched the unit delivered, and the GST PDF downloaded instantly after Razorpay UPI checkout.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-[#111315] text-white font-mono text-xs font-bold flex items-center justify-center">AR</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Arjun Ramesh</p>
                            <p class="text-[11px] text-stone-500">Bengaluru &middot; Verified Buyer</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            We order OEM-pulled OLED displays and batteries weekly for our repair counter. Having HSN codes and B2B GSTIN support on Divya Shree Enterprises saves hours of billing work.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-sky-800 text-white font-mono text-xs font-bold flex items-center justify-center">SK</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Suresh Kulkarni</p>
                            <p class="text-[11px] text-stone-500">Pune &middot; Repair Workshop Partner</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            Loved how honestly the repaired OnePlus listing disclosed the battery replacement and thermal test log. Still runs all day and comes with a 90-day workshop warranty.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-[#EA580C] text-white font-mono text-xs font-bold flex items-center justify-center">MN</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Meera Nair</p>
                            <p class="text-[11px] text-stone-500">Kochi &middot; Repaired Phone Buyer</p>
                        </div>
                    </div>
                </article>
            </div>

            {{-- Slide 2 --}}
            <div x-show="isPageOne" x-cloak class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            Used the Quote Cart for bulk spare batteries for 8 devices. Got a confirmed quote code within an hour and BlueDart tracking right inside Track Order.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-emerald-700 text-white font-mono text-xs font-bold flex items-center justify-center">VK</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Vikram Bhat</p>
                            <p class="text-[11px] text-stone-500">Mysuru &middot; Mobile Retailer</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            Zero surprises on delivery. Screen clarity and True Tone worked out of the box, and packaging had proper anti-static shielding around the spare flex boards.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-sky-700 text-white font-mono text-xs font-bold flex items-center justify-center">NP</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Nidhi Patel</p>
                            <p class="text-[11px] text-stone-500">Ahmedabad &middot; Verified Buyer</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-7 flex flex-col justify-between min-h-[250px]">
                    <div>
                        <span class="text-4xl font-serif text-stone-300 leading-none select-none">&ldquo;</span>
                        <p class="mt-2 text-xs sm:text-sm text-stone-600 leading-relaxed">
                            Fast Razorpay UPI payment, instant confirmation email, and clean courier tracking without having to chase support over calls.
                        </p>
                    </div>
                    <div class="mt-6 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-[#111315] text-white font-mono text-xs font-bold flex items-center justify-center">RS</div>
                        <div>
                            <p class="text-xs font-bold text-[#111315]">Rohan Shetty</p>
                            <p class="text-[11px] text-stone-500">Mangaluru &middot; Verified Buyer</p>
                        </div>
                    </div>
                </article>
            </div>

            {{-- Progress Indicator --}}
            <div class="mt-8 flex items-center gap-4">
                <span class="font-mono text-xs font-bold text-[#111315]" x-text="counterLabel">01 / 02</span>
                <div class="w-40 h-1 rounded-full bg-stone-200 overflow-hidden">
                    <div class="h-full bg-[#111315] transition-all duration-300" :class="progressClass"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. AEO Verified Questions & Direct Answers (Paired with FAQPage JSON-LD) --}}
    @if (!empty($faqItems))
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10" aria-labelledby="aeo-faq-heading">
            <div class="rounded-[36px] bg-white border border-[#E4E1D8] shadow-bento p-8 sm:p-12">
                <div class="max-w-2xl">
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Quick Answers</span>
                    <h2 id="aeo-faq-heading" class="mt-1 text-2xl sm:text-4xl font-bold tracking-tight text-[#111315]">
                        Frequently Asked Questions
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-stone-500">
                        Direct answers about GST invoicing, Razorpay online payments, hardware QC, and order tracking at Divya Shree Enterprises.
                    </p>
                </div>

                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-5" itemscope itemtype="https://schema.org/FAQPage">
                    @foreach ($faqItems as $faq)
                        <article class="rounded-3xl bg-[#F7F6F2] border border-[#E4E1D8] p-6" itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                            <h3 class="text-sm sm:text-base font-bold text-[#111315] leading-snug" itemprop="name">
                                {{ $faq['question'] }}
                            </h3>
                            <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                <p class="mt-2.5 text-xs sm:text-sm text-stone-600 leading-relaxed" itemprop="text">
                                    {{ $faq['answer'] }}
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-app-layout>
