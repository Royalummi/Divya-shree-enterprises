@extends('layouts.admin', ['title' => $product->exists ? 'Edit Product' : 'Add Product'])

@section('content')
    @php
        $initialType = old('product_type', $product->product_type?->value ?? 'used_phone');
    @endphp

    <div class="max-w-5xl mx-auto space-y-6" x-data="productTypeForm" data-initial-type="{{ $initialType }}">
        <div class="flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-mono text-slate-500 hover:text-slate-900">&larr; Back to Products</a>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900">
                    {{ $product->exists ? 'Edit: '.$product->name : 'Add New Product' }}
                </h1>
            </div>
            @if ($product->exists && $product->is_active)
                <a href="{{ route('products.show', $product) }}" target="_blank" class="rounded-full border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:border-slate-900">
                    View on Storefront &rarr;
                </a>
            @endif
        </div>

        <form method="POST"
              action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            {{-- Core Commercial Details --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">1. Core Catalog Details</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="prod-type" class="block text-xs font-semibold text-slate-700 mb-1">Product Type *</label>
                        <select id="prod-type" name="product_type" required @change="onTypeChange"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($productTypes as $type)
                                <option value="{{ $type->value }}" @selected($initialType === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('product_type') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="prod-brand" class="block text-xs font-semibold text-slate-700 mb-1">Brand *</label>
                        <select id="prod-brand" name="brand_id" required class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                        @error('brand_id') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="prod-category" class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                        <select id="prod-category" name="category_id" required class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('category_id', $product->category_id) === $cat->id)>
                                    {{ $cat->name }} ({{ $cat->product_type->label() }})
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="prod-name" class="block text-xs font-semibold text-slate-700 mb-1">Product Title *</label>
                        <input id="prod-name" type="text" name="name" required maxlength="200" value="{{ old('name', $product->name) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        @error('name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-sku" class="block text-xs font-semibold text-slate-700 mb-1">SKU *</label>
                        <input id="prod-sku" type="text" name="sku" required maxlength="64" value="{{ old('sku', $product->sku) }}"
                               placeholder="DSE-UP-IP13-01"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm uppercase focus:border-slate-900 focus:ring-0">
                        @error('sku') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="prod-price" class="block text-xs font-semibold text-slate-700 mb-1">Indicative Price (₹) *</label>
                        <input id="prod-price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $product->price) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                        @error('price') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-compare" class="block text-xs font-semibold text-slate-700 mb-1">Compare-At Price (₹)</label>
                        <input id="prod-compare" type="number" step="0.01" min="0" name="compare_at_price" value="{{ old('compare_at_price', $product->compare_at_price) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                    <div>
                        <label for="prod-stock" class="block text-xs font-semibold text-slate-700 mb-1">Stock Qty *</label>
                        <input id="prod-stock" type="number" min="0" name="stock_quantity" required value="{{ old('stock_quantity', $product->stock_quantity) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                    <div>
                        <label for="prod-warranty" class="block text-xs font-semibold text-slate-700 mb-1">Warranty (Days) *</label>
                        <input id="prod-warranty" type="number" min="0" name="warranty_days" required value="{{ old('warranty_days', $product->warranty_days) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="prod-slug" class="block text-xs font-semibold text-slate-700 mb-1">URL Slug (auto if blank)</label>
                        <input id="prod-slug" type="text" name="slug" maxlength="220" value="{{ old('slug', $product->slug) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                        @error('slug') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-short" class="block text-xs font-semibold text-slate-700 mb-1">Short Summary</label>
                        <input id="prod-short" type="text" name="short_description" maxlength="300" value="{{ old('short_description', $product->short_description) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                </div>

                <div>
                    <label for="prod-desc" class="block text-xs font-semibold text-slate-700 mb-1">Full Description / Notes</label>
                    <textarea id="prod-desc" name="description" rows="3" maxlength="5000"
                              class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="prod-hsn" class="block text-xs font-semibold text-slate-700 mb-1">HSN / SAC Code (for GST Invoice)</label>
                        <input id="prod-hsn" type="text" name="hsn_code" maxlength="16" value="{{ old('hsn_code', $product->hsn_code ?: '85171300') }}"
                               placeholder="85171300"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm uppercase focus:border-slate-900 focus:ring-0">
                        @error('hsn_code') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-gst" class="block text-xs font-semibold text-slate-700 mb-1">GST Rate (%)</label>
                        <input id="prod-gst" type="number" step="0.01" min="0" max="28" name="gst_rate" value="{{ old('gst_rate', $product->gst_rate ?? 18.00) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                        @error('gst_rate') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prod-low-stock" class="block text-xs font-semibold text-slate-700 mb-1">Low-Stock Alert Threshold</label>
                        <input id="prod-low-stock" type="number" min="0" max="500" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 2) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                        @error('low_stock_threshold') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))
                               class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                        <span>Visible on storefront</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="allow_direct_checkout" value="0">
                        <input type="checkbox" name="allow_direct_checkout" value="1" @checked(old('allow_direct_checkout', $product->allow_direct_checkout ?? true))
                               class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                        <span>Allow direct Razorpay checkout</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))
                               class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                        <span>Featured on Home hero / top picks</span>
                    </label>
                </div>
            </div>

            {{-- Dynamic Phone Specifications --}}
            <div x-show="isPhone" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">2. Smartphone Inspection Specifications</h2>
                @php $ps = $product->phoneSpec; @endphp

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="ps-model" class="block text-xs font-semibold text-slate-700 mb-1">Model Name *</label>
                        <input id="ps-model" type="text" name="model_name" maxlength="120" value="{{ old('model_name', $ps?->model_name) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        @error('model_name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ps-grade" class="block text-xs font-semibold text-slate-700 mb-1">Condition Grade *</label>
                        <select id="ps-grade" name="condition_grade" class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($conditionGrades as $grade)
                                <option value="{{ $grade->value }}" @selected(old('condition_grade', $ps?->condition_grade?->value) === $grade->value)>
                                    {{ $grade->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('condition_grade') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ps-color" class="block text-xs font-semibold text-slate-700 mb-1">Color</label>
                        <input id="ps-color" type="text" name="color" maxlength="60" value="{{ old('color', $ps?->color) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                    <div>
                        <label for="ps-storage" class="block text-xs font-semibold text-slate-700 mb-1">Storage (GB)</label>
                        <input id="ps-storage" type="number" name="storage_gb" min="4" max="4096" value="{{ old('storage_gb', $ps?->storage_gb) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                    <div>
                        <label for="ps-ram" class="block text-xs font-semibold text-slate-700 mb-1">RAM (GB)</label>
                        <input id="ps-ram" type="number" name="ram_gb" min="1" max="64" value="{{ old('ram_gb', $ps?->ram_gb) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                    <div>
                        <label for="ps-batt" class="block text-xs font-semibold text-slate-700 mb-1">Battery %</label>
                        <input id="ps-batt" type="number" name="battery_health_percent" min="1" max="100" value="{{ old('battery_health_percent', $ps?->battery_health_percent) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                    <div>
                        <label for="ps-net" class="block text-xs font-semibold text-slate-700 mb-1">Network</label>
                        <select id="ps-net" name="network_type" class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            <option value="">--</option>
                            <option value="5G" @selected(old('network_type', $ps?->network_type) === '5G')>5G</option>
                            <option value="4G" @selected(old('network_type', $ps?->network_type) === '4G')>4G</option>
                        </select>
                    </div>
                    <div>
                        <label for="ps-imei" class="block text-xs font-semibold text-slate-700 mb-1">IMEI Last 4</label>
                        <input id="ps-imei" type="text" name="imei_last_4" maxlength="4" value="{{ old('imei_last_4', $ps?->imei_last_4) }}"
                               placeholder="4821" class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                        @error('imei_last_4') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="ps-acc" class="block text-xs font-semibold text-slate-700 mb-1">Included Accessories</label>
                    <input id="ps-acc" type="text" name="included_accessories" maxlength="255" value="{{ old('included_accessories', $ps?->included_accessories) }}"
                           class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                </div>

                <div x-show="isRepaired" x-cloak>
                    <label for="ps-repair" class="block text-xs font-semibold text-emerald-800 mb-1">Technician Repair Summary (Shown on Storefront)</label>
                    <textarea id="ps-repair" name="repair_summary" rows="2" maxlength="2000"
                              placeholder="List replaced display, battery, or charging flex..."
                              class="w-full rounded-xl border-emerald-300 bg-emerald-50/40 text-sm focus:border-emerald-700 focus:ring-0">{{ old('repair_summary', $ps?->repair_summary) }}</textarea>
                </div>
            </div>

            {{-- Dynamic Component Specifications --}}
            <div x-show="isComponent" x-cloak class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">2. Mobile Component Specifications</h2>
                @php $cs = $product->componentSpec; @endphp

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="cs-type" class="block text-xs font-semibold text-slate-700 mb-1">Component Type *</label>
                        <select id="cs-type" name="component_type" class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($componentTypes as $cType)
                                <option value="{{ $cType->value }}" @selected(old('component_type', $cs?->component_type?->value) === $cType->value)>
                                    {{ $cType->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('component_type') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="cs-grade" class="block text-xs font-semibold text-slate-700 mb-1">Quality Grade *</label>
                        <select id="cs-grade" name="quality_grade" class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                            @foreach ($qualityGrades as $qGrade)
                                <option value="{{ $qGrade->value }}" @selected(old('quality_grade', $cs?->quality_grade?->value) === $qGrade->value)>
                                    {{ $qGrade->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('quality_grade') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="cs-part" class="block text-xs font-semibold text-slate-700 mb-1">Part Number</label>
                        <input id="cs-part" type="text" name="part_number" maxlength="100" value="{{ old('part_number', $cs?->part_number) }}"
                               class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    </div>
                </div>

                <div>
                    <label for="cs-models" class="block text-xs font-semibold text-slate-700 mb-1">Compatible Models (comma separated) *</label>
                    <textarea id="cs-models" name="compatible_models" rows="2" maxlength="2000"
                              placeholder="Apple iPhone 13 (A2633, A2482)"
                              class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">{{ old('compatible_models', $cs?->compatible_models) }}</textarea>
                    @error('compatible_models') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Secure Image Upload --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3">3. Upload Product Photos (JPG / PNG / WEBP, max 2MB each)</h2>
                <input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp"
                       class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-[#EA580C]">
                @error('images') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                @error('images.*') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.products.index') }}" class="rounded-full border border-slate-300 bg-white px-6 py-2.5 text-xs font-semibold text-slate-700">Cancel</a>
                <button type="submit" class="rounded-full bg-[#EA580C] px-7 py-2.5 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                    {{ $product->exists ? 'Save Product Changes' : 'Create Product' }}
                </button>
            </div>
        </form>

        {{-- Existing Images Gallery (Separate non-nested forms) --}}
        @if ($product->exists && $product->images->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Uploaded Photos ({{ $product->images->count() }})</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach ($product->images as $img)
                        <div class="rounded-xl border border-slate-200 p-2 bg-slate-50 space-y-2">
                            <img src="{{ $img->url() }}" alt="{{ $img->alt_text }}" class="w-full aspect-square object-cover rounded-lg">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                @if ($img->is_primary)
                                    <span class="font-mono font-bold text-emerald-700">Primary</span>
                                @else
                                    <form method="POST" action="{{ route('admin.products.images.primary', [$product, $img]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="font-semibold text-slate-700 hover:text-[#EA580C]">Set Primary</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $img]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-rose-700 hover:underline">Delete</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Bulk B2B Pricing Tiers (Separate non-nested forms) --}}
        @if ($product->exists)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Bulk B2B Quantity Pricing Tiers (Optional)</h2>
                    <p class="text-xs text-slate-500">Automatically applies lower unit pricing when buyers order or enquire at wholesale quantities.</p>
                </div>

                <form method="POST" action="{{ route('admin.products.bulk-tiers.store', $product) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Min Quantity (&#8805; 2)</label>
                        <input type="number" min="2" max="5000" name="min_quantity" required placeholder="5" class="w-full rounded-xl border-slate-300 font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tier Unit Price (&#8377;)</label>
                        <input type="number" step="0.01" min="1" name="unit_price" required placeholder="5800.00" class="w-full rounded-xl border-slate-300 font-mono text-sm">
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#EA580C]">
                        + Add Bulk Tier
                    </button>
                </form>

                @if ($product->bulkPricingTiers->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-2">
                        @foreach ($product->bulkPricingTiers as $tier)
                            <div class="inline-flex items-center gap-3 rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs font-mono">
                                <span><strong>{{ $tier->min_quantity }}+ units:</strong> &#8377;{{ number_format((float) $tier->unit_price, 2) }}/unit</span>
                                <form method="POST" action="{{ route('admin.products.bulk-tiers.destroy', [$product, $tier]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-700 font-bold hover:underline">&times;</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
