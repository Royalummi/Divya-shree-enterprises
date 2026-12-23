<x-app-layout title="Saved Addresses">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Account Settings</span>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Saved Delivery Addresses</h1>
                <p class="mt-1 text-sm text-slate-600">Manage shipping addresses for fast Razorpay checkout.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-mono text-slate-600 hover:text-slate-900">&larr; Back to Account</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-7 space-y-4">
                @forelse ($addresses as $address)
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div class="text-sm space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-mono text-[11px] font-semibold text-slate-800">{{ $address->label }}</span>
                                @if ($address->is_default)
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[11px] font-semibold text-emerald-800">Default</span>
                                @endif
                            </div>
                            <p class="font-bold text-slate-900 pt-1">{{ $address->full_name }}</p>
                            <p class="text-slate-600">{{ $address->address_line_1 }}{{ $address->address_line_2 ? ', '.$address->address_line_2 : '' }}</p>
                            @if ($address->landmark)
                                <p class="text-xs text-slate-500">Landmark: {{ $address->landmark }}</p>
                            @endif
                            <p class="text-slate-700 font-medium">{{ $address->city }}, {{ $address->state }} — <span class="font-mono">{{ $address->pincode }}</span></p>
                            <p class="font-mono text-xs text-slate-500">Mobile: {{ $address->phone }}</p>
                        </div>

                        <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">Delete</button>
                        </form>
                    </div>
                @empty
                    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-sm text-slate-500">
                        No saved addresses yet. Add your primary delivery address on the right.
                    </div>
                @endforelse
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6">
                <h2 class="text-base font-bold text-slate-900">Add New Address</h2>
                <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="addr-label" class="block text-xs font-semibold text-slate-700 mb-1">Label *</label>
                            <input id="addr-label" type="text" name="label" required maxlength="40" value="{{ old('label', 'Home') }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="addr-phone" class="block text-xs font-semibold text-slate-700 mb-1">10-Digit Mobile *</label>
                            <input id="addr-phone" type="tel" name="phone" required value="{{ old('phone', auth()->user()->phone) }}"
                                   class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                            @error('phone') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="addr-name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input id="addr-name" type="text" name="full_name" required maxlength="120" value="{{ old('full_name', auth()->user()->name) }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>

                    <div>
                        <label for="addr-line1" class="block text-xs font-semibold text-slate-700 mb-1">Address Line 1 *</label>
                        <input id="addr-line1" type="text" name="address_line_1" required maxlength="200" value="{{ old('address_line_1') }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>

                    <div>
                        <label for="addr-line2" class="block text-xs font-semibold text-slate-700 mb-1">Address Line 2 / Street</label>
                        <input id="addr-line2" type="text" name="address_line_2" maxlength="200" value="{{ old('address_line_2') }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label for="addr-city" class="block text-xs font-semibold text-slate-700 mb-1">City *</label>
                            <input id="addr-city" type="text" name="city" required maxlength="100" value="{{ old('city') }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="addr-state" class="block text-xs font-semibold text-slate-700 mb-1">State *</label>
                            <input id="addr-state" type="text" name="state" required maxlength="100" value="{{ old('state', 'Karnataka') }}"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
                        </div>
                        <div>
                            <label for="addr-pin" class="block text-xs font-semibold text-slate-700 mb-1">PIN Code *</label>
                            <input id="addr-pin" type="text" name="pincode" required maxlength="6" value="{{ old('pincode') }}"
                                   class="w-full rounded-xl border-slate-300 font-mono text-sm focus:border-slate-900 focus:ring-0">
                            @error('pincode') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" checked class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                        <span>Set as default delivery address</span>
                    </label>

                    <button type="submit" class="w-full rounded-full bg-[#EA580C] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#C2410C] transition">
                        Save Address
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
