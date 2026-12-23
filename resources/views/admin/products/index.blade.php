@extends('layouts.admin', ['title' => 'Products'])

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Products Inventory</h1>
                <p class="text-sm text-slate-600">Manage used phones, repaired smartphones, and mobile spare components.</p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="rounded-full bg-[#EA580C] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                + Add Product
            </a>
        </div>

        {{-- Search & Type Filter --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search by product name or SKU..."
                   class="flex-1 min-w-[220px] rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
            <select name="product_type" class="rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                <option value="">All Types</option>
                @foreach ($productTypes as $type)
                    <option value="{{ $type->value }}" @selected($typeFilter === $type)>{{ $type->pluralLabel() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-full bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-[#EA580C] transition">
                Filter
            </button>
            @if ($search !== '' || $typeFilter)
                <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Clear</a>
            @endif
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Product</th>
                            <th class="px-5 py-3">Type</th>
                            <th class="px-5 py-3">Price</th>
                            <th class="px-5 py-3">Stock</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($products as $product)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-11 h-11 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0">
                                            @if ($product->primaryImage)
                                                <img src="{{ $product->primaryImage->url() }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 truncate max-w-xs">{{ $product->name }}</div>
                                            <div class="font-mono text-xs text-slate-500">{{ $product->brand->name }} · {{ $product->sku }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5"><x-product-type-badge :type="$product->product_type" /></td>
                                <td class="px-5 py-3.5 font-mono tabular-nums font-bold text-slate-900">{{ $product->formattedPrice() }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs font-bold {{ $product->stock_quantity <= 2 ? 'text-amber-700' : 'text-slate-700' }}">
                                    {{ $product->stock_quantity }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] {{ $product->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $product->is_active ? 'Active' : 'Hidden' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right space-x-3 whitespace-nowrap">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-xs font-semibold text-slate-800 hover:text-[#EA580C]">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">Archive</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No products found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $products->links() }}
    </div>
@endsection
