<x-app-layout title="About Us">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-8">
        <div class="bg-white border border-[#E4E1D8] rounded-[28px] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-7 p-8 sm:p-12">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/brand/dse-terracotta-logo.jpg') }}" alt="Divya Shree Enterprises Mark" class="h-10 w-auto">
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Our Workshop &amp; Store</span>
                </div>
                <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-[#111315]">
                    About Divya Shree Enterprises
                </h1>
                <p class="mt-4 text-base text-stone-600 leading-relaxed">
                    <strong>Divya Shree Enterprises</strong> specializes in bench-tested used smartphones, transparent technician-repaired devices, and quality-verified mobile spare components for both retail buyers and repair workshops.
                </p>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-5 pt-8 border-t border-[#E4E1D8]">
                    <div>
                        <h2 class="font-bold text-[#111315] text-sm">Used Phones</h2>
                        <p class="mt-1.5 text-xs text-stone-600 leading-relaxed">
                            32-point hardware checklist covering display touch, battery capacity, biometrics, and 4G/5G baseband.
                        </p>
                    </div>
                    <div>
                        <h2 class="font-bold text-[#111315] text-sm">Repaired Phones</h2>
                        <p class="mt-1.5 text-xs text-stone-600 leading-relaxed">
                            Full disclosure of every replaced component (OLED, battery, charging flex) backed by shop warranty.
                        </p>
                    </div>
                    <div>
                        <h2 class="font-bold text-[#111315] text-sm">Mobile Components</h2>
                        <p class="mt-1.5 text-xs text-stone-600 leading-relaxed">
                            OEM &amp; original-pull displays, batteries, cameras, and sub-boards tagged with exact model codes.
                        </p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 relative min-h-[280px] bg-[#111315]">
                <img src="{{ asset('storage/products/seed/phone-repair.jpg') }}" alt="Divya Shree Repair Bench" class="w-full h-full object-cover opacity-85">
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent"></div>
                <div class="absolute bottom-6 left-6 right-6 text-white">
                    <p class="font-mono text-xs text-amber-300">TRANSPARENT HARDWARE RETAIL</p>
                    <p class="mt-1 text-lg font-bold">Direct Quotes, Zero Guesswork</p>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-3xl p-6 text-center">
            <img src="{{ asset('images/brand/dse-banner.jpg') }}" alt="Divya Shree Enterprises Pillars" class="w-full max-w-3xl mx-auto h-auto">
        </div>
    </div>
</x-app-layout>
