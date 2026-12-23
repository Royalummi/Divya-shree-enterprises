<x-app-layout title="Contact Us">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-8">
        <div class="bg-white border border-[#E4E1D8] rounded-[28px] p-8 sm:p-12">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Direct Enquiry Desk</span>
                    <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#111315]">Contact Divya Shree Enterprises</h1>
                </div>
                <img src="{{ asset('images/brand/dse-terracotta-logo.jpg') }}" alt="DSE Monogram" class="h-12 w-auto">
            </div>

            <p class="mt-4 text-base text-stone-600 max-w-2xl leading-relaxed">
                Looking for unit availability, bulk spare-part pricing, or live condition photos? Browse any product to submit a Quick Enquiry or build a multi-item Enquiry Cart.
            </p>

            @if (request('item'))
                <div class="mt-6 p-4 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8] font-mono text-xs text-[#111315]">
                    Selected Item Reference: <strong>{{ request('item') }}</strong>
                </div>
            @endif

            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-5 pt-8 border-t border-[#E4E1D8] text-sm">
                <div class="p-5 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <p class="font-mono text-xs uppercase text-stone-500">Store Hours</p>
                    <p class="mt-2 font-bold text-[#111315]">Mon – Sat, 10:00 AM – 8:00 PM</p>
                </div>
                <div class="p-5 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <p class="font-mono text-xs uppercase text-stone-500">Enquiry Support</p>
                    <p class="mt-2 font-bold text-[#111315]">Phone, WhatsApp &amp; Email</p>
                </div>
                <div class="p-5 rounded-2xl bg-[#F7F6F2] border border-[#E4E1D8]">
                    <p class="font-mono text-xs uppercase text-stone-500">Pricing Currency</p>
                    <p class="mt-2 font-bold text-[#111315]">Indian Rupee (INR ₹)</p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('products.index') }}" class="rounded-full bg-[#EA580C] px-6 py-3 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                    Browse Catalog &amp; Enquire
                </a>
                <a href="{{ route('track-enquiry.create') }}" class="rounded-full border border-[#D6D3C9] bg-white px-6 py-3 text-sm font-semibold text-[#111315] hover:bg-[#F7F6F2] transition">
                    Track Existing Enquiry
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
