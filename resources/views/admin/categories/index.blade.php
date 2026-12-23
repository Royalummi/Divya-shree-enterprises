@extends('layouts.admin', ['title' => 'Categories'])

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Categories</h1>
                <p class="text-sm text-slate-600">Organize Used Phones, Repaired Phones, and Mobile Components.</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="rounded-full bg-[#EA580C] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                + New Category
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3">Category</th>
                        <th class="px-6 py-3">Product Type</th>
                        <th class="px-6 py-3">Products</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-6 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $category->name }}</div>
                                <div class="font-mono text-xs text-slate-400">{{ $category->slug }}</div>
                            </td>
                            <td class="px-6 py-3.5"><x-product-type-badge :type="$category->product_type" /></td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $category->products_count }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] {{ $category->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $category->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right space-x-3">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="text-xs font-semibold text-slate-700 hover:text-[#EA580C]">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No categories found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $categories->links() }}
    </div>
@endsection
