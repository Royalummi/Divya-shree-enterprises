<x-app-layout
    title="Book Smartphone Repair Service"
    metaDescription="Book certified smartphone repair service with live status tracking and warranty at Divya Shree Enterprises."
    :canonicalUrl="route('repairs.create')">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="rounded-[32px] bg-white border border-[#E4E1D8] shadow-bento p-6 sm:p-10">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-stone-100 pb-6">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Workshop Service Desk</span>
                    <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight text-[#111315]">Book a Repair Ticket</h1>
                    <p class="mt-1 text-sm text-stone-500">Log your handset issue online and track live technician diagnosis with transparent estimates.</p>
                </div>
                <a href="{{ route('track-repair.create') }}" class="rounded-full border border-[#D6D3C9] px-4 py-2 text-xs font-semibold text-[#111315] hover:border-[#111315] transition">
                    Track Existing Ticket &rarr;
                </a>
            </div>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('repairs.store') }}" class="mt-6 space-y-5">
                @csrf
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="rep-name" class="block text-xs font-semibold text-stone-700 mb-1.5">Full Name *</label>
                        <input id="rep-name" type="text" name="customer_name" required maxlength="120"
                               value="{{ old('customer_name', auth()->user()?->name) }}"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                    <div>
                        <label for="rep-phone" class="block text-xs font-semibold text-stone-700 mb-1.5">10-Digit Mobile *</label>
                        <input id="rep-phone" type="tel" name="customer_phone" required placeholder="9876543210"
                               value="{{ old('customer_phone', auth()->user()?->phone) }}"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                    <div>
                        <label for="rep-email" class="block text-xs font-semibold text-stone-700 mb-1.5">Email (optional)</label>
                        <input id="rep-email" type="email" name="customer_email" maxlength="160"
                               value="{{ old('customer_email', auth()->user()?->email) }}"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-stone-100">
                    <div>
                        <label for="rep-brand" class="block text-xs font-semibold text-stone-700 mb-1.5">Device Brand *</label>
                        <input id="rep-brand" type="text" name="device_brand" required maxlength="80" value="{{ old('device_brand') }}" placeholder="Apple / Samsung / OnePlus"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                    <div>
                        <label for="rep-model" class="block text-xs font-semibold text-stone-700 mb-1.5">Device Model *</label>
                        <input id="rep-model" type="text" name="device_model" required maxlength="120" value="{{ old('device_model') }}" placeholder="iPhone 13 / Galaxy S23"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                    <div>
                        <label for="rep-imei" class="block text-xs font-semibold text-stone-700 mb-1.5">IMEI / Serial (Optional)</label>
                        <input id="rep-imei" type="text" name="imei_or_serial" maxlength="40" value="{{ old('imei_or_serial') }}" placeholder="356789123456789"
                               class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm font-mono focus:border-[#EA580C] focus:bg-white focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="rep-issue" class="block text-xs font-semibold text-stone-700 mb-1.5">Issue Category *</label>
                        <select id="rep-issue" name="issue_category" required class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">
                            @foreach ($issueCategories as $cat)
                                <option value="{{ $cat }}" @selected(old('issue_category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="rep-desc" class="block text-xs font-semibold text-stone-700 mb-1.5">Problem Description *</label>
                    <textarea id="rep-desc" name="problem_description" rows="3" required maxlength="2000"
                              placeholder="Describe screen damage, battery drain, liquid contact, or charging issues..."
                              class="w-full rounded-xl border border-[#D6D3C9] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:border-[#EA580C] focus:bg-white focus:ring-0">{{ old('problem_description') }}</textarea>
                </div>

                <button type="submit" class="rounded-full bg-[#EA580C] px-7 py-3.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition shadow-sm">
                    Create Repair Ticket &rarr;
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
