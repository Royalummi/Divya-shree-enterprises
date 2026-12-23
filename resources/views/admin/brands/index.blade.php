@extends('layouts.admin', ['title' => 'Brands'])

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Brands</h1>
                <p class="text-sm text-slate-600">Manage smartphone and spare-part manufacturers.</p>
            </div>
            <a href="{{ route('admin.brands.create') }}" class="rounded-full bg-[#EA580C] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                + New Brand
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3">Brand</th>
                        <th class="px-6 py-3">Slug</th>
                        <th class="px-6 py-3">Products</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($brands as $brand)
                        <tr>
                            <td class="px-6 py-3.5 font-semibold text-slate-900">{{ $brand->name }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-500">{{ $brand->slug }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $brand->products_count }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] {{ $brand->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $brand->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right space-x-3">
                                <a href="{{ route('admin.brands.edit', $brand) }}" class="text-xs font-semibold text-slate-700 hover:text-[#EA580C]">Edit</a>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No brands found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $brands->links() }}
    </div>
@endsection
