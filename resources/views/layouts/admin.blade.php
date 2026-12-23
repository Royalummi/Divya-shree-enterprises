@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' — Admin' : 'Admin' }} — Divya Shree Enterprises</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/dse-icon.jpg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased">
    <div class="min-h-screen flex flex-col md:flex-row">
        {{-- Sidebar --}}
        <aside class="w-full md:w-64 bg-[#0B0F19] text-slate-200 flex flex-col shrink-0">
            <div class="px-5 py-5 border-b border-slate-800 flex items-center gap-3">
                <img src="{{ asset('images/brand/dse-icon.jpg') }}" alt="DSE" class="w-9 h-9 rounded-lg object-cover border border-slate-700">
                <div class="min-w-0">
                    <a href="{{ route('admin.dashboard') }}" class="block text-sm font-bold tracking-tight text-white truncate">
                        Divya Shree Enterprises
                    </a>
                    <p class="text-[11px] font-mono text-amber-300">Operations Workbench</p>
                </div>
            </div>

            <nav class="flex-1 px-3 py-5 space-y-1 text-sm font-medium">
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.analytics') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.analytics') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Analytics</span>
                </a>

                <a href="{{ route('admin.orders.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.orders.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Orders</span>
                </a>

                <a href="{{ route('admin.repairs.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.repairs.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Repairs</span>
                </a>

                <a href="{{ route('admin.inventory-units.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.inventory-units.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>IMEI Units</span>
                </a>

                <a href="{{ route('admin.suppliers.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.suppliers.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Suppliers &amp; Stock</span>
                </a>

                <a href="{{ route('admin.reviews.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.reviews.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Reviews</span>
                </a>

                <a href="{{ route('admin.enquiries.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.enquiries.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Enquiries</span>
                    @if (($pendingEnquiriesCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full font-mono text-[11px] font-bold bg-amber-400 text-slate-950">
                            {{ $pendingEnquiriesCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('admin.products.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.products.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Products</span>
                </a>

                <a href="{{ route('admin.categories.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.categories.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Categories</span>
                </a>

                <a href="{{ route('admin.brands.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.brands.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Brands</span>
                </a>

                <a href="{{ route('admin.customers.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.customers.*') ? 'bg-[#EA580C] text-white' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                    <span>Customers</span>
                </a>

                <div class="pt-4 mt-4 border-t border-slate-800">
                    <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-xs font-mono text-slate-400 hover:text-white hover:bg-slate-800/60 transition">
                        &larr; View Storefront
                    </a>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-semibold text-slate-200 truncate">{{ auth()->user()?->name }}</div>
                    <div class="font-mono text-[10px] text-slate-500 truncate">{{ auth()->user()?->email }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-rose-300 hover:bg-rose-950 hover:text-rose-200 transition">
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content --}}
        <main class="flex-1 p-5 sm:p-8 overflow-x-hidden">
            @if (session('admin_status'))
                <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-3.5 text-sm font-medium text-emerald-900">
                    {{ session('admin_status') }}
                </div>
            @endif

            @if (session('admin_error'))
                <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 px-5 py-3.5 text-sm font-medium text-rose-900">
                    {{ session('admin_error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
