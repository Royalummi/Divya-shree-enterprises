@extends('layouts.admin', ['title' => $brand->exists ? 'Edit Brand' : 'New Brand'])

@section('content')
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('admin.brands.index') }}" class="text-xs font-mono text-slate-500 hover:text-slate-900">&larr; Back to Brands</a>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $brand->exists ? 'Edit Brand' : 'Create Brand' }}</h1>

        <form method="POST"
              action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}"
              class="mt-6 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            @csrf
            @if ($brand->exists)
                @method('PUT')
            @endif

            <div>
                <label for="brand-name" class="block text-xs font-semibold text-slate-700 mb-1">Brand Name *</label>
                <input id="brand-name" type="text" name="name" required maxlength="100" value="{{ old('name', $brand->name) }}"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                @error('name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="brand-slug" class="block text-xs font-semibold text-slate-700 mb-1">Slug (auto-generated if blank)</label>
                <input id="brand-slug" type="text" name="slug" maxlength="120" value="{{ old('slug', $brand->slug) }}"
                       class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                @error('slug') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))
                       class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                <span>Active on storefront</span>
            </label>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('admin.brands.index') }}" class="rounded-full border border-slate-300 px-5 py-2 text-xs font-semibold text-slate-700">Cancel</a>
                <button type="submit" class="rounded-full bg-[#EA580C] px-6 py-2 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                    {{ $brand->exists ? 'Save Brand' : 'Create Brand' }}
                </button>
            </div>
        </form>
    </div>
@endsection
