@extends('layouts.admin', ['title' => $category->exists ? 'Edit Category' : 'New Category'])

@section('content')
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('admin.categories.index') }}" class="text-xs font-mono text-slate-500 hover:text-slate-900">&larr; Back to Categories</a>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $category->exists ? 'Edit Category' : 'Create Category' }}</h1>

        <form method="POST"
              action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
              class="mt-6 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div>
                <label for="cat-name" class="block text-xs font-semibold text-slate-700 mb-1">Category Name *</label>
                <input id="cat-name" type="text" name="name" required maxlength="120" value="{{ old('name', $category->name) }}"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                @error('name') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="cat-slug" class="block text-xs font-semibold text-slate-700 mb-1">Slug</label>
                    <input id="cat-slug" type="text" name="slug" maxlength="140" value="{{ old('slug', $category->slug) }}"
                           class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                    @error('slug') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cat-type" class="block text-xs font-semibold text-slate-700 mb-1">Product Type *</label>
                    <select id="cat-type" name="product_type" required class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        @foreach ($productTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('product_type', $category->product_type?->value) === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_type') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="cat-desc" class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
                <textarea id="cat-desc" name="description" rows="3" maxlength="1000"
                          class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">{{ old('description', $category->description) }}</textarea>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))
                       class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                <span>Active on storefront</span>
            </label>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('admin.categories.index') }}" class="rounded-full border border-slate-300 px-5 py-2 text-xs font-semibold text-slate-700">Cancel</a>
                <button type="submit" class="rounded-full bg-[#EA580C] px-6 py-2 text-xs font-semibold text-white hover:bg-[#C2410C] transition">
                    {{ $category->exists ? 'Save Category' : 'Create Category' }}
                </button>
            </div>
        </form>
    </div>
@endsection
