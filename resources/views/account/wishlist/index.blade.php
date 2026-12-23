<x-app-layout title="My Wishlist">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-[#6D28D9]">Customer Portal</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#0D0A2E] mt-1">Saved Wishlist</h1>
            </div>
            <a href="{{ route('products.index') }}" class="rounded-full bg-[#0D0A2E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#6D28D9] transition">
                Explore Inventory
            </a>
        </div>

        @if (session('wishlist_status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('wishlist_status') }}</div>
        @endif

        @if ($items->isEmpty())
            <div class="rounded-3xl bg-white border border-slate-200 p-12 text-center">
                <p class="text-sm text-slate-600">You have not saved any phones or spare parts yet.</p>
                <a href="{{ route('products.index') }}" class="inline-block mt-4 rounded-full bg-[#0D0A2E] px-5 py-2.5 text-xs font-semibold text-white">Browse Products</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($items as $wish)
                    @if ($wish->product)
                        <div class="space-y-2">
                            <x-product-card :product="$wish->product" />
                            <form method="POST" action="{{ route('account.wishlist.destroy', $wish) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                    Remove from Wishlist
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach
            </div>
            <div>{{ $items->links() }}</div>
        @endif
    </div>
</x-app-layout>
