<x-app-layout title="My Account">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white border border-[#E4E1D8] rounded-3xl p-8 sm:p-10">
            <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Customer Account</span>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#111315]">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="mt-2 text-sm text-stone-600">
                Manage your submitted device &amp; component enquiries, check live quote responses, or update your contact profile.
            </p>

            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                <a href="{{ route('account.orders.index') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-emerald-700 font-semibold">01 · Prepaid Orders</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">My Orders &amp; Invoices &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">Track dispatch, courier AWB, and download GST PDF invoices.</p>
                </a>

                <a href="{{ route('account.repairs.index') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-[#6D28D9] font-semibold">02 · Workshop</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">My Repair Tickets &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">Check live bench diagnostics, quotes, and pickup readiness.</p>
                </a>

                <a href="{{ route('account.addresses.index') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-stone-500">02 · Delivery</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">Saved Addresses &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">Manage delivery addresses for 1-click Razorpay checkout.</p>
                </a>

                <a href="{{ route('account.enquiries.index') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-stone-500">03 · Quotes</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">My Enquiries &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">View quote amounts, shop notes, and status updates.</p>
                </a>

                <a href="{{ route('account.wishlist.index') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-rose-700 font-semibold">05 · Saved Items</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">My Wishlist &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">Access saved smartphones and spare components anytime.</p>
                </a>

                <a href="{{ route('profile.edit') }}" class="group p-6 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] hover:border-[#111315] transition">
                    <span class="text-xs font-mono uppercase text-stone-500">04 · Settings</span>
                    <h2 class="mt-2 text-lg font-bold text-[#111315] group-hover:text-[#EA580C]">Profile &amp; Password &rarr;</h2>
                    <p class="mt-1 text-xs text-stone-600">Update your name, email, or account security.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
