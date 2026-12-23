@extends('layouts.admin', ['title' => 'Customer Reviews'])

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Verified Buyer Reviews</h1>
            <p class="text-sm text-slate-500 mt-0.5">Moderate product ratings submitted by verified customers.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Buyer</th>
                        <th class="px-4 py-3">Rating &amp; Review</th>
                        <th class="px-4 py-3">Visibility</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $review->product?->name }}</td>
                            <td class="px-4 py-3">
                                <div>{{ $review->user?->name }}</div>
                                <span class="text-[11px] font-mono text-emerald-700">{{ $review->is_verified_purchase ? 'Verified Paid Order' : 'Unverified' }}</span>
                            </td>
                            <td class="px-4 py-3 max-w-md">
                                <div class="font-mono text-xs font-bold text-amber-600">{{ $review->rating }} / 5 — {{ $review->title }}</div>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $review->comment }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $review->is_approved ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-300' }}">
                                    {{ $review->is_approved ? 'Approved' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-50">
                                        {{ $review->is_approved ? 'Hide' : 'Approve' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg text-rose-700 px-2 py-1 text-xs font-semibold hover:bg-rose-50">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No buyer reviews submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $reviews->links() }}</div>
    </div>
@endsection
