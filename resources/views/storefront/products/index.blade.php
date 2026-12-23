<x-app-layout
    :title="$activeCategory ? $activeCategory->name : 'Catalog'"
    :metaDescription="$activeCategory?->description ?? 'Browse 32-point bench-tested used phones, repaired smartphones, and OEM spare parts at Divya Shree Enterprises with Razorpay checkout and GST invoices.'"
    :canonicalUrl="$canonicalUrl ?? route('products.index')"
    :robots="$robotsDirective ?? 'index, follow'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10" x-data="togglePanel">
        {{-- Hardware Retail Catalog Header + Multi-Category Navigation --}}
        <div class="bg-white border border-[#E4E1D8] shadow-bento rounded-3xl p-6 sm:p-8 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
                <div>
                    <nav class="text-xs font-mono text-stone-500 flex items-center gap-2">
                        <a href="{{ route('home') }}" class="hover:text-[#111315]">Home</a>
                        <span>/</span>
                        <a href="{{ route('products.index') }}" class="hover:text-[#111315]">Catalog</a>
                        @if ($activeCategory)
                            <span>/</span>
                            <span class="text-[#111315] font-semibold">{{ $activeCategory->name }}</span>
                        @endif
                    </nav>
                    <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#111315]">
                        {{ $activeCategory ? $activeCategory->name : 'Hardware & Parts Inventory' }}
                    </h1>
                    <p class="mt-1.5 text-sm text-stone-600 max-w-2xl">
                        {{ $activeCategory?->description ?? 'Inspect graded used phones, certified repaired smartphones, and genuine mobile spare components.' }}
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span class="font-mono text-xs text-stone-500 font-semibold">{{ $products->total() }} matching items</span>
                    <button
                        type="button"
                        @click="toggle"
                        class="lg:hidden inline-flex items-center gap-2 rounded-full bg-[#111315] px-4 py-2 text-xs font-semibold text-white"
                    >
                        Filters
                    </button>
                </div>
            </div>

            {{-- Category Chip Bar (All Categories Visibly Browsable) --}}
            @if ($categories->isNotEmpty())
                <div class="pt-4 border-t border-stone-100">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <span class="text-[11px] font-mono uppercase tracking-wider font-semibold text-stone-400">Categories</span>
                        @if ($activeCategory || $filters['category'])
                            <a href="{{ route('products.index') }}" class="text-[11px] font-semibold text-[#EA580C] hover:underline">View All Categories</a>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        <a href="{{ route('products.index') }}"
                           class="px-3.5 py-2 rounded-full border transition {{ !$activeCategory && !$filters['category'] && !$filters['product_type'] ? 'bg-[#111315] text-white border-[#111315]' : 'bg-[#F7F6F2] text-stone-700 border-[#E4E1D8] hover:border-[#EA580C]' }}">
                            All Stock
                        </a>
                        @foreach ($categories as $cat)
                            @php
                                $isCatActive = ($activeCategory?->id === $cat->id) || ($filters['category'] === $cat->slug);
                            @endphp
                            <a href="{{ route('products.category', $cat) }}"
                               class="px-3.5 py-2 rounded-full border transition inline-flex items-center gap-1.5 {{ $isCatActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F7F6F2] text-[#111315] border-[#E4E1D8] hover:border-[#EA580C]' }}">
                                <span>{{ $cat->name }}</span>
                                <span class="font-mono text-[10px] {{ $isCatActive ? 'text-orange-100' : 'text-stone-400' }}">
                                    ({{ $cat->products_count ?? 0 }})
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Vertical Pills + SXO Popular Searches --}}
            <div class="pt-3 border-t border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                @unless ($activeCategory)
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="font-mono text-[11px] text-stone-400 mr-1">Type:</span>
                        @foreach ($productTypes as $type)
                            <a href="{{ route('products.index', ['product_type' => $type->value]) }}"
                               class="px-3 py-1 rounded-full border transition {{ $filters['product_type'] === $type->value ? 'bg-[#111315] text-white border-[#111315]' : 'bg-white text-stone-700 border-[#E4E1D8] hover:border-[#111315]' }}">
                                {{ $type->pluralLabel() }}
                            </a>
                        @endforeach
                    </div>
                @endunless

                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="font-mono text-stone-400">Popular searches:</span>
                    @foreach (['iPhone 13', 'Galaxy S23', 'OnePlus', 'OLED', 'Battery'] as $term)
                        <a href="{{ route('products.index', ['search' => $term]) }}"
                           class="px-3 py-1 rounded-full bg-[#F7F6F2] border border-[#E4E1D8] font-medium text-stone-700 hover:border-[#EA580C] hover:text-[#EA580C] transition">
                            {{ $term }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- SXO 1-Click Quick Sort & Stock Strip --}}
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-mono text-stone-400">Sort:</span>
                @foreach (['latest' => 'Latest', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low'] as $sortKey => $sortLabel)
                    <a href="{{ request()->fullUrlWithQuery(['sort' => $sortKey, 'page' => null]) }}"
                       class="px-3.5 py-1.5 rounded-full border font-semibold transition {{ $filters['sort'] === $sortKey ? 'bg-[#111315] text-white border-[#111315]' : 'bg-white text-stone-700 border-[#E4E1D8] hover:border-[#111315]' }}">
                        {{ $sortLabel }}
                    </a>
                @endforeach
            </div>
            <a href="{{ request()->fullUrlWithQuery(['in_stock' => $filters['in_stock'] ? null : 1, 'page' => null]) }}"
               class="px-3.5 py-1.5 rounded-full border text-xs font-semibold transition {{ $filters['in_stock'] ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-emerald-800 border-emerald-200 hover:bg-emerald-50' }}">
                {{ $filters['in_stock'] ? 'In-Stock Only ✓' : 'Show In-Stock Only' }}
            </a>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Faceted Filter Rail --}}
            <aside class="lg:col-span-3 hidden lg:block" :class="asideClass">
                <form action="{{ $activeCategory ? route('products.category', $activeCategory) : route('products.index') }}" method="GET"
                      class="bg-white border border-[#E4E1D8] shadow-sm rounded-3xl p-5 space-y-5 lg:sticky lg:top-24">
                    <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                        <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-[#111315]">Refine Stock</h2>
                        <a href="{{ route('products.index') }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Reset</a>
                    </div>

                    <div>
                        <label for="filter-search" class="block text-xs font-semibold text-stone-700 mb-1.5">Model, Part or SKU</label>
                        <input id="filter-search" type="search" name="search" value="{{ $filters['search'] }}"
                               placeholder="e.g. iPhone 13, Battery"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>

                    @unless ($activeCategory)
                        <div>
                            <label for="filter-category" class="block text-xs font-semibold text-stone-700 mb-1.5">Category</label>
                            <select id="filter-category" name="category" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                                <option value="">All Categories</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->slug }}" @selected($filters['category'] === $cat->slug)>
                                        {{ $cat->name }} ({{ $cat->products_count ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-type" class="block text-xs font-semibold text-stone-700 mb-1.5">Product Type</label>
                            <select id="filter-type" name="product_type" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                                <option value="">All Types</option>
                                @foreach ($productTypes as $type)
                                    <option value="{{ $type->value }}" @selected($filters['product_type'] === $type->value)>
                                        {{ $type->pluralLabel() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endunless

                    <div>
                        <label for="filter-brand" class="block text-xs font-semibold text-stone-700 mb-1.5">Brand</label>
                        <select id="filter-brand" name="brand" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                            <option value="">All Brands</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->slug }}" @selected($filters['brand'] === $brand->slug)>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-condition" class="block text-xs font-semibold text-stone-700 mb-1.5">Condition Grade</label>
                        <select id="filter-condition" name="condition_grade" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                            <option value="">Any Condition</option>
                            @foreach ($conditionGrades as $grade)
                                <option value="{{ $grade->value }}" @selected($filters['condition_grade'] === $grade->value)>
                                    {{ $grade->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-component" class="block text-xs font-semibold text-stone-700 mb-1.5">Component Type</label>
                        <select id="filter-component" name="component_type" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                            <option value="">Any Component</option>
                            @foreach ($componentTypes as $compType)
                                <option value="{{ $compType->value }}" @selected($filters['component_type'] === $compType->value)>
                                    {{ $compType->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="filter-min" class="block text-xs font-semibold text-stone-700 mb-1">Min ₹</label>
                            <input id="filter-min" type="number" min="0" name="price_min" value="{{ $filters['price_min'] }}" placeholder="0"
                                   class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm font-mono focus:border-[#EA580C] focus:ring-0">
                        </div>
                        <div>
                            <label for="filter-max" class="block text-xs font-semibold text-stone-700 mb-1">Max ₹</label>
                            <input id="filter-max" type="number" min="0" name="price_max" value="{{ $filters['price_max'] }}" placeholder="60000"
                                   class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm font-mono focus:border-[#EA580C] focus:ring-0">
                        </div>
                    </div>

                    <div>
                        <label for="filter-sort" class="block text-xs font-semibold text-stone-700 mb-1.5">Sort By</label>
                        <select id="filter-sort" name="sort" class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3 py-2 text-sm focus:border-[#EA580C] focus:ring-0">
                            <option value="latest" @selected($filters['sort'] === 'latest')>Latest Added</option>
                            <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Price: Low to High</option>
                            <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Price: High to Low</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-stone-700 cursor-pointer">
                        <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'])
                               class="rounded border-stone-300 text-[#EA580C] focus:ring-[#EA580C]">
                        <span>Ready in stock only</span>
                    </label>

                    <button type="submit" class="w-full rounded-full bg-[#EA580C] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                        Apply Filters
                    </button>
                </form>

                {{-- Category Quick Links --}}
                <div class="mt-5 bg-white border border-[#E4E1D8] shadow-sm rounded-3xl p-5">
                    <h3 class="text-xs font-mono uppercase tracking-wider font-semibold text-stone-400">All Categories</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($categories as $cat)
                            <li>
                                <a href="{{ route('products.category', $cat) }}"
                                   class="flex items-center justify-between py-1 {{ ($activeCategory?->id === $cat->id || $filters['category'] === $cat->slug) ? 'font-bold text-[#EA580C]' : 'text-stone-700 hover:text-[#111315]' }}">
                                    <span class="truncate pr-2">{{ $cat->name }}</span>
                                    <span class="text-xs font-mono text-stone-400 shrink-0">{{ $cat->products_count ?? 0 }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>

            {{-- Product Results Grid --}}
            <div class="lg:col-span-9">
                @if (filled($filters['search']) || $filters['category'] || $filters['product_type'] || $filters['brand'] || $filters['condition_grade'] || $filters['component_type'] || $filters['price_max'] || $filters['price_min'] || $filters['in_stock'])
                    <div class="mb-5 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-mono text-stone-500">Active Filters:</span>
                        @if (filled($filters['search']))
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">Search: "{{ $filters['search'] }}"</span>
                        @endif
                        @if ($filters['category'])
                            <span class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-[#EA580C] font-mono">Category: {{ $filters['category'] }}</span>
                        @endif
                        @if ($filters['product_type'])
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">Type: {{ $filters['product_type'] }}</span>
                        @endif
                        @if ($filters['brand'])
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">Brand: {{ $filters['brand'] }}</span>
                        @endif
                        @if ($filters['condition_grade'])
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">Grade: {{ $filters['condition_grade'] }}</span>
                        @endif
                        @if ($filters['component_type'])
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">Part: {{ $filters['component_type'] }}</span>
                        @endif
                        @if ($filters['price_min'] || $filters['price_max'])
                            <span class="px-3 py-1 rounded-full bg-white border border-[#D6D3C9] font-mono">
                                Price: ₹{{ $filters['price_min'] ?: '0' }}–{{ $filters['price_max'] ? '₹'.$filters['price_max'] : 'Any' }}
                            </span>
                        @endif
                        @if ($filters['in_stock'])
                            <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono">In Stock</span>
                        @endif
                    </div>
                @endif

                @if ($products->isEmpty())
                    <div class="bg-white border border-[#E4E1D8] shadow-sm rounded-3xl p-12 text-center">
                        <p class="font-mono text-xs uppercase tracking-wider text-stone-400">No Matches</p>
                        <h2 class="mt-2 text-xl font-bold text-[#111315]">No matching phones or components found</h2>
                        <p class="mt-2 text-sm text-stone-600 max-w-md mx-auto">
                            Try clearing one of your filters or search by a broader model name (e.g. "iPhone", "Samsung", "Battery").
                        </p>
                        <a href="{{ route('products.index') }}" class="mt-6 inline-flex items-center rounded-full bg-[#EA580C] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                            Reset All Filters
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="mt-10">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
