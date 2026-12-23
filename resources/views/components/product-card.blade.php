@props(['product'])

@php
    $primaryImage = $product->primaryImage;
    $savingsPercent = ($product->compare_at_price && (float) $product->compare_at_price > (float) $product->price)
        ? (int) round((((float) $product->compare_at_price - (float) $product->price) / (float) $product->compare_at_price) * 100)
        : null;
@endphp

<article class="group bg-white border border-[#E4E1D8] rounded-3xl overflow-hidden flex flex-col transition-all duration-300 hover:border-stone-400 hover:-translate-y-1 hover:shadow-[0_20px_44px_-18px_rgba(17,19,21,0.16)]">
    {{-- Clean Studio Image Stage --}}
    <a href="{{ route('products.show', $product) }}" class="relative block aspect-[4/3] bg-[#F1EFE9] overflow-hidden">
        <div class="absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-slate-950/35 to-transparent z-[5] pointer-events-none"></div>

        <div class="absolute top-3.5 left-3.5 right-3.5 z-10 flex items-center justify-between gap-2">
            <x-product-type-badge :type="$product->product_type" class="shadow-sm" />

            @if ($product->phoneSpec)
                <x-condition-badge :grade="$product->phoneSpec->condition_grade" class="shadow-sm" />
            @elseif ($product->componentSpec)
                <x-condition-badge :grade="$product->componentSpec->quality_grade" class="shadow-sm" />
            @endif
        </div>

        @if ($primaryImage)
            <img
                src="{{ $primaryImage->url() }}"
                alt="{{ $primaryImage->alt_text ?? $product->name }}"
                loading="lazy"
                class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.06]"
            >
        @else
            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-6 pt-10">
                <span class="font-mono text-xs uppercase tracking-wider">{{ $product->brand->name }} · {{ $product->sku }}</span>
            </div>
        @endif

        @if ($savingsPercent)
            <span class="absolute bottom-3 left-3.5 z-10 px-2.5 py-1 rounded-full bg-emerald-600 text-white font-mono text-[11px] font-bold shadow-sm">
                Save {{ $savingsPercent }}%
            </span>
        @endif
    </a>

    {{-- Card Body --}}
    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-center justify-between gap-2 text-[11px] font-mono">
            <span class="uppercase tracking-wider font-semibold text-slate-500">{{ $product->brand->name }}</span>
            <span class="inline-flex items-center gap-1.5 font-semibold {{ $product->isInStock() ? 'text-emerald-700' : 'text-amber-700' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $product->isInStock() ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $product->isInStock() ? 'In Stock ('.$product->stock_quantity.')' : 'On Request' }}
            </span>
        </div>

        <h3 class="mt-2 text-base font-bold text-slate-900 leading-snug line-clamp-2 group-hover:text-[#EA580C] transition-colors">
            <a href="{{ route('products.show', $product) }}">
                {{ $product->name }}
            </a>
        </h3>

        {{-- Swappie/Back-Market Style Spec Pills --}}
        <div class="mt-3 flex flex-wrap items-center gap-1.5 font-mono text-[11px] text-slate-600">
            @if ($product->phoneSpec)
                @if ($product->phoneSpec->storage_gb)
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-medium">{{ $product->phoneSpec->storage_gb }}GB</span>
                @endif
                @if ($product->phoneSpec->battery_health_percent)
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">{{ $product->phoneSpec->battery_health_percent }}% Batt</span>
                @endif
                @if ($product->phoneSpec->network_type)
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">{{ $product->phoneSpec->network_type }}</span>
                @endif
            @elseif ($product->componentSpec)
                <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-800 border border-sky-200">{{ $product->componentSpec->component_type->label() }}</span>
            @endif
            @if ($product->warranty_days > 0)
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">{{ $product->warrantyLabel() }}</span>
            @endif
        </div>

        {{-- Pricing + Dual Actions --}}
        <div class="mt-auto pt-4 mt-4 border-t border-stone-100 space-y-3">
            <div class="flex items-baseline justify-between gap-2">
                <div class="flex items-baseline gap-2 min-w-0">
                    <span class="font-mono tabular-nums text-lg font-extrabold text-[#111315]">
                        {{ $product->formattedPrice() }}
                    </span>
                    @if ($savingsPercent)
                        <span class="font-mono text-xs text-stone-400 line-through tabular-nums">
                            ₹{{ number_format((float) $product->compare_at_price, 0) }}
                        </span>
                    @endif
                </div>
                <span class="text-[10px] font-mono shrink-0 {{ $product->allow_direct_checkout && $product->isInStock() ? 'text-emerald-700 font-semibold' : 'text-stone-400' }}">
                    {{ $product->allow_direct_checkout && $product->isInStock() ? 'Incl. GST' : 'Quote only' }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <form method="POST" action="{{ route('enquiry-cart.store') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit"
                            title="Add to Cart"
                            class="w-full inline-flex items-center justify-center rounded-full border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-xs font-semibold text-[#111315] hover:border-[#111315] transition whitespace-nowrap">
                        + Cart
                    </button>
                </form>

                @if ($product->allow_direct_checkout && $product->isInStock())
                    <form method="POST" action="{{ route('enquiry-cart.store') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="redirect_to" value="checkout">
                        <button type="submit"
                                title="Buy Now via Razorpay"
                                class="w-full inline-flex items-center justify-center rounded-full bg-[#EA580C] px-3 py-2 text-xs font-semibold text-white hover:bg-[#C2410C] transition shadow-xs whitespace-nowrap">
                            Buy Now
                        </button>
                    </form>
                @else
                    <a href="{{ route('products.show', $product) }}"
                       class="w-full inline-flex items-center justify-center rounded-full bg-[#111315] px-3 py-2 text-xs font-semibold text-white group-hover:bg-[#EA580C] transition whitespace-nowrap">
                        View
                    </a>
                @endif
            </div>
        </div>
    </div>
</article>
