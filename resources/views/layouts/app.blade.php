@props([
    'title' => null,
    'metaDescription' => null,
    'canonicalUrl' => null,
    'robots' => null,
    'ogType' => 'website',
    'ogImage' => null,
    'schemas' => [],
])
@php
    $resolvedTitle = $title ? $title.' — Divya Shree Enterprises' : 'Divya Shree Enterprises — Used Phones, Repaired Phones & Mobile Components';
    $resolvedDesc = $metaDescription ?? 'Quality-checked used smartphones, certified repaired phones, and genuine mobile spare components with Razorpay checkout and GST invoices from Divya Shree Enterprises.';
    $resolvedCanonical = $canonicalUrl ?? url()->current();
    $isTransactional = request()->routeIs('checkout.*', 'cart.*', 'enquiry-cart.*', 'account.*', 'track-order.*', 'track-enquiry.*', 'track-repair.*', 'repairs.confirmation', 'orders.*', 'login', 'register', 'profile.*', 'dashboard');
    $resolvedRobots = $robots ?? ($isTransactional ? 'noindex, nofollow' : 'index, follow');
    $resolvedOgImage = $ogImage ?? asset('images/brand/dse-banner.jpg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $resolvedTitle }}</title>
    <meta name="description" content="{{ $resolvedDesc }}">
    <meta name="robots" content="{{ $resolvedRobots }}">
    <link rel="canonical" href="{{ $resolvedCanonical }}">
    <link rel="alternate" type="text/plain" title="AI Catalog Index" href="{{ route('seo.llms') }}">

    {{-- OpenGraph & Social Metadata --}}
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="Divya Shree Enterprises">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $resolvedTitle }}">
    <meta property="og:description" content="{{ $resolvedDesc }}">
    <meta property="og:url" content="{{ $resolvedCanonical }}">
    <meta property="og:image" content="{{ $resolvedOgImage }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $resolvedTitle }}">
    <meta name="twitter:description" content="{{ $resolvedDesc }}">
    <meta name="twitter:image" content="{{ $resolvedOgImage }}">

    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/dse-icon.jpg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach ($schemas as $schema)
        <script type="application/ld+json">@json($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES)</script>
    @endforeach
</head>
<body class="min-h-screen flex flex-col bg-[#F7F6F2] text-[#111315] font-sans antialiased selection:bg-[#EA580C] selection:text-white"
      x-data="cartDrawer"
      @keydown.escape.window="closeDrawer">

    {{-- Slim Top Obsidian Bar --}}
    <div class="bg-[#111315] text-stone-300 text-[11px] border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-8 flex items-center justify-between gap-3">
            <p class="truncate flex items-center gap-2 font-medium">
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                <span class="sm:hidden">32-Point Tested · Razorpay Prepaid · GST PDFs</span>
                <span class="hidden sm:inline">32-Point Hardware QC · Up to 90-Day Shop Warranty · Instant GST Invoices on Prepaid Orders</span>
            </p>
            <div class="hidden md:flex items-center gap-4 shrink-0 font-medium">
                <a href="{{ route('repairs.create') }}" class="text-white hover:text-amber-200 transition">Book Repair</a>
                <span class="text-white/20">|</span>
                <a href="{{ route('track-repair.create') }}" class="text-sky-300 hover:text-white transition">Track Repair</a>
                <span class="text-white/20">|</span>
                <a href="{{ route('track-order.create') }}" class="text-emerald-300 hover:text-white transition">Track Order</a>
                <span class="text-white/20">|</span>
                <a href="{{ route('track-enquiry.create') }}" class="text-amber-300 hover:text-white transition">Track Quote</a>
            </div>
        </div>
    </div>

    {{-- Hardware Atelier Sticky Navigation Header --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#E4E1D8]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-16 flex items-center justify-between gap-4">
                {{-- Brand Mark --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0" aria-label="Divya Shree Enterprises Home">
                    <img src="{{ asset('images/brand/dse-terracotta-logo.jpg') }}" alt="Divya Shree Enterprises" class="h-9 w-9 rounded-xl object-cover border border-[#E4E1D8]">
                    <div class="leading-tight hidden sm:block">
                        <span class="block text-sm font-extrabold tracking-tight text-[#111315]">Divya Shree Enterprises</span>
                        <span class="block text-[10px] font-mono text-stone-500">Phones · Repairs · OEM Parts</span>
                    </div>
                </a>

                {{-- Centered Clean Nav + Compact Search --}}
                <nav class="hidden lg:flex items-center gap-6 text-xs font-semibold text-stone-600 shrink-0">
                    <a href="{{ route('products.index') }}" class="whitespace-nowrap hover:text-[#111315] transition {{ request()->routeIs('products.index') && !request('product_type') ? 'text-[#111315] font-bold' : '' }}">Inventory</a>
                    <a href="{{ route('products.index', ['product_type' => 'used_phone']) }}" class="whitespace-nowrap hover:text-[#111315] transition {{ request('product_type') === 'used_phone' ? 'text-[#EA580C]' : '' }}">Used Phones</a>
                    <a href="{{ route('products.index', ['product_type' => 'repaired_phone']) }}" class="whitespace-nowrap hover:text-[#111315] transition {{ request('product_type') === 'repaired_phone' ? 'text-[#EA580C]' : '' }}">Repaired</a>
                    <a href="{{ route('products.index', ['product_type' => 'component']) }}" class="whitespace-nowrap hover:text-[#111315] transition {{ request('product_type') === 'component' ? 'text-[#EA580C]' : '' }}">Spare Parts</a>

                    <form action="{{ route('products.index') }}" method="GET" class="relative ml-1">
                        <input
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Search iPhone, OLED, battery..."
                            aria-label="Search catalog"
                            class="w-48 xl:w-56 rounded-full border border-[#E4E1D8] bg-[#F7F6F2] pl-3.5 pr-8 py-1.5 text-xs text-[#111315] placeholder:text-stone-400 focus:border-[#EA580C] focus:bg-white focus:ring-0 transition"
                        >
                        <button type="submit" aria-label="Submit search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-[#111315]">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        </button>
                    </form>
                </nav>

                {{-- Desktop Right Controls: Clean User Dropdown + Cart Pill --}}
                <div class="hidden md:flex items-center gap-2.5 shrink-0">
                    @auth
                        <div class="relative" x-data="userMenu" @click.outside="close" @keydown.escape.window="close">
                            <button type="button"
                                    @click="toggle"
                                    aria-label="Open account menu"
                                    class="inline-flex items-center gap-2 rounded-full border border-[#E4E1D8] bg-[#F7F6F2] px-3 py-1.5 text-xs font-semibold text-[#111315] hover:border-[#EA580C] transition whitespace-nowrap">
                                <span class="w-6 h-6 rounded-full bg-[#111315] text-white flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <span class="max-w-[110px] truncate hidden xl:inline">{{ auth()->user()->name }}</span>
                                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 class="absolute right-0 mt-2 w-60 rounded-2xl bg-white border border-[#E4E1D8] shadow-xl py-2 z-50 text-xs">
                                <div class="px-4 py-2.5 border-b border-stone-100">
                                    <p class="font-bold text-[#111315] truncate">{{ auth()->user()->name }}</p>
                                    <p class="font-mono text-[11px] text-stone-500 truncate">{{ auth()->user()->email }}</p>
                                </div>

                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-4 py-2 font-semibold text-amber-900 bg-amber-50/70 hover:bg-amber-100 transition">
                                        <span>Admin Workbench</span>
                                        <span class="font-mono text-[10px] uppercase">Panel</span>
                                    </a>
                                @endif

                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 font-semibold text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">Account Dashboard</a>
                                <a href="{{ route('account.orders.index') }}" class="block px-4 py-2 font-medium text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">My Orders &amp; Invoices</a>
                                <a href="{{ route('account.repairs.index') }}" class="block px-4 py-2 font-medium text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">My Repair Tickets</a>
                                <a href="{{ route('account.wishlist.index') }}" class="block px-4 py-2 font-medium text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">Saved Wishlist</a>
                                <a href="{{ route('account.addresses.index') }}" class="block px-4 py-2 font-medium text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">Saved Addresses</a>
                                <a href="{{ route('account.enquiries.index') }}" class="block px-4 py-2 font-medium text-stone-700 hover:bg-[#F7F6F2] hover:text-[#EA580C]">My Enquiries</a>

                                <div class="mt-1 pt-1 border-t border-stone-100">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2 font-semibold text-rose-700 hover:bg-rose-50 transition">
                                            Logout
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="whitespace-nowrap px-4 py-1.5 rounded-full border border-[#D6D3C9] text-xs font-semibold text-[#111315] hover:border-[#111315] transition">
                            Sign In
                        </a>
                    @endauth

                    <button
                        type="button"
                        @click="openDrawer"
                        class="whitespace-nowrap inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111315] text-xs font-semibold text-white hover:bg-[#EA580C] transition shadow-sm"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Cart</span>
                        <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full font-mono text-[11px] {{ ($enquiryCartCount ?? 0) > 0 ? 'bg-[#EA580C] text-white' : 'bg-white/15 text-white' }}">
                            {{ $enquiryCartCount ?? 0 }}
                        </span>
                    </button>
                </div>

                {{-- Mobile Right Actions --}}
                <div class="flex md:hidden items-center gap-2">
                    <button
                        type="button"
                        @click="openDrawer"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-full bg-[#111315] text-xs font-semibold text-white"
                        aria-label="Open Cart Drawer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span class="font-mono">{{ $enquiryCartCount ?? 0 }}</span>
                    </button>

                    <button
                        type="button"
                        @click="toggleMenu"
                        class="inline-flex items-center justify-center rounded-full border border-[#E4E1D8] bg-[#F7F6F2] p-2 text-[#111315]"
                        aria-label="Toggle navigation"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="isMenuClosed" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Search & Drawer --}}
        <div x-show="mobileMenuOpen" x-cloak class="md:hidden px-4 pb-4 space-y-3 border-t border-[#E4E1D8] bg-white pt-3">
            <form action="{{ route('products.index') }}" method="GET">
                <div class="flex gap-2">
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search phones or spare parts..."
                        class="flex-1 rounded-full border border-[#D6D3C9] bg-[#F7F6F2] px-4 py-2 text-sm"
                    >
                    <button type="submit" class="rounded-full bg-[#111315] px-4 py-2 text-sm font-semibold text-white">Go</button>
                </div>
            </form>
            <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                <a href="{{ route('products.index') }}" class="px-3.5 py-2.5 rounded-xl bg-[#F7F6F2] border border-[#E4E1D8]">All Inventory</a>
                <a href="{{ route('products.index', ['product_type' => 'used_phone']) }}" class="px-3.5 py-2.5 rounded-xl bg-[#F7F6F2] border border-[#E4E1D8]">Used Phones</a>
                <a href="{{ route('products.index', ['product_type' => 'repaired_phone']) }}" class="px-3.5 py-2.5 rounded-xl bg-[#F7F6F2] border border-[#E4E1D8]">Repaired Phones</a>
                <a href="{{ route('products.index', ['product_type' => 'component']) }}" class="px-3.5 py-2.5 rounded-xl bg-[#F7F6F2] border border-[#E4E1D8]">Components</a>
                <a href="{{ route('track-order.create') }}" class="px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">Track Order</a>
                <a href="{{ route('track-enquiry.create') }}" class="px-3.5 py-2.5 rounded-xl bg-[#F7F6F2] border border-[#E4E1D8]">Track Quote</a>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-stone-100 text-sm">
                @auth
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('account.orders.index') }}" class="font-semibold text-[#111315]">My Orders</a>
                        <a href="{{ route('account.repairs.index') }}" class="font-semibold text-[#EA580C]">Repairs</a>
                        <a href="{{ route('account.wishlist.index') }}" class="font-semibold text-stone-700">Wishlist</a>
                        <a href="{{ route('account.addresses.index') }}" class="font-semibold text-stone-700">Addresses</a>
                        <a href="{{ route('account.enquiries.index') }}" class="font-semibold text-stone-700">Enquiries</a>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-rose-700 font-medium">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="font-semibold text-[#111315]">Sign In</a>
                    <a href="{{ route('register') }}" class="px-4 py-1.5 rounded-full bg-[#EA580C] text-white font-semibold text-xs">Create Account</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Slide-Over Cart & Quote Drawer --}}
    <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true" aria-label="Shopping and Enquiry Cart Drawer">
        <div class="fixed inset-0 bg-[#111315]/50 backdrop-blur-xs transition-opacity" @click="closeDrawer"></div>
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-8">
            <div class="w-screen max-w-md bg-white shadow-2xl border-l border-[#E4E1D8] flex flex-col">
                <div class="px-6 py-5 border-b border-[#E4E1D8] flex items-center justify-between bg-[#F7F6F2]">
                    <div>
                        <span class="text-[11px] font-mono uppercase tracking-wider text-[#EA580C] font-semibold">Direct Checkout &amp; Quotes</span>
                        <h2 class="text-lg font-bold text-[#111315]">Your Cart ({{ $enquiryCartCount ?? 0 }})</h2>
                    </div>
                    <button type="button" @click="closeDrawer" class="rounded-full p-2 text-stone-500 hover:bg-white hover:text-[#111315] transition" aria-label="Close Cart Drawer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-4">
                    @forelse (($enquiryCartItems ?? collect()) as $cartItem)
                        @php $p = $cartItem->product; @endphp
                        <div class="flex gap-3.5 p-3.5 rounded-2xl border border-[#E4E1D8] bg-[#F7F6F2]">
                            <a href="{{ route('products.show', $p) }}" class="w-16 h-16 rounded-xl bg-white border border-[#E4E1D8] overflow-hidden shrink-0">
                                @if ($p->primaryImage)
                                    <img src="{{ $p->primaryImage->url() }}" alt="{{ $p->name }}" class="w-full h-full object-cover">
                                @endif
                            </a>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] font-mono text-stone-500">{{ $p->brand->name }}</p>
                                <a href="{{ route('products.show', $p) }}" class="block text-sm font-semibold text-[#111315] truncate hover:text-[#EA580C]">
                                    {{ $p->name }}
                                </a>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <span class="font-mono tabular-nums text-xs font-bold text-[#111315]">
                                        ₹{{ number_format($cartItem->lineEstimate(), 0) }}
                                    </span>

                                    <div class="flex items-center gap-2">
                                        <div class="inline-flex items-center rounded-full border border-[#D6D3C9] bg-white overflow-hidden text-xs font-mono">
                                            @if ($cartItem->quantity > 1)
                                                <form method="POST" action="{{ route('enquiry-cart.update', $cartItem) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="quantity" value="{{ $cartItem->quantity - 1 }}">
                                                    <input type="hidden" name="return_back" value="1">
                                                    <button type="submit" aria-label="Decrease quantity" class="px-2 py-0.5 hover:bg-stone-100">-</button>
                                                </form>
                                            @endif
                                            <span class="px-2 py-0.5 text-[11px] font-bold text-[#111315]">{{ $cartItem->quantity }}</span>
                                            <form method="POST" action="{{ route('enquiry-cart.update', $cartItem) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="quantity" value="{{ min(99, $cartItem->quantity + 1) }}">
                                                <input type="hidden" name="return_back" value="1">
                                                <button type="submit" aria-label="Increase quantity" class="px-2 py-0.5 hover:bg-stone-100">+</button>
                                            </form>
                                        </div>

                                        <form method="POST" action="{{ route('enquiry-cart.destroy', $cartItem) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[11px] font-medium text-rose-700 hover:underline">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-14">
                            <img src="{{ asset('images/brand/dse-terracotta-logo.jpg') }}" alt="DSE Mark" class="h-14 w-auto mx-auto opacity-85 rounded-xl">
                            <p class="mt-4 text-sm font-semibold text-[#111315]">Your Cart is empty</p>
                            <p class="mt-1 text-xs text-stone-500 max-w-xs mx-auto">
                                Add inspected phones or genuine spare parts for instant Razorpay checkout or combined quotes.
                            </p>
                        </div>
                    @endforelse
                </div>

                <div class="p-6 border-t border-[#E4E1D8] bg-[#F7F6F2] space-y-3">
                    @if (($enquiryCartCount ?? 0) > 0)
                        @php
                            $freeThresh = (float) config('store.free_shipping_threshold', 2000);
                            $cartVal = (float) ($enquiryCartEstimate ?? 0);
                            $remainingFree = max(0, $freeThresh - $cartVal);
                        @endphp
                        <div class="rounded-2xl px-3.5 py-2 text-[11px] font-medium {{ $remainingFree <= 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-900 border border-amber-200' }}">
                            @if ($remainingFree <= 0)
                                Free delivery unlocked (saves &#8377;{{ number_format((float) config('store.flat_shipping_fee', 99), 0) }}) &#10003;
                            @else
                                Add &#8377;{{ number_format($remainingFree, 0) }} more for <strong>FREE delivery</strong>
                            @endif
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <span class="font-mono text-xs uppercase text-stone-500">Cart Subtotal (Incl. GST)</span>
                            <span class="font-mono tabular-nums text-lg font-bold text-[#111315]">
                                ₹{{ number_format($cartVal, 0) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ route('checkout.index') }}"
                               class="w-full inline-flex items-center justify-center rounded-full bg-[#EA580C] px-4 py-3 text-xs font-semibold text-white shadow-sm hover:bg-[#C2410C] transition">
                                Checkout (Razorpay) &rarr;
                            </a>
                            <a href="{{ route('enquiry-cart.index') }}"
                               class="w-full inline-flex items-center justify-center rounded-full border border-[#D6D3C9] bg-white px-4 py-3 text-xs font-semibold text-[#111315] hover:bg-[#F7F6F2] transition">
                                Cart &amp; Quote
                            </a>
                        </div>
                    @else
                        <a href="{{ route('products.index') }}"
                           class="w-full inline-flex items-center justify-center rounded-full bg-[#111315] px-5 py-3 text-sm font-semibold text-white hover:bg-[#EA580C] transition">
                            Explore Catalog
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Flash Toast for Cart Actions --}}
    @if (session('cart_status'))
        <div class="bg-emerald-700 text-white text-xs sm:text-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-4">
                <span class="font-medium">{{ session('cart_status') }}</span>
                <button type="button" @click="openDrawer" class="font-mono underline text-emerald-100 hover:text-white shrink-0">
                    Open Cart ({{ $enquiryCartCount ?? 0 }}) &rarr;
                </button>
            </div>
        </div>
    @endif

    @isset($header)
        <div class="bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </div>
    @endisset

    <main class="flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    {{-- Hardware Retail Editorial Footer --}}
    <footer class="mt-20 px-4 sm:px-6 lg:px-8 pb-8">
        <div class="max-w-7xl mx-auto bg-white rounded-[36px] border border-[#E4E1D8] shadow-bento p-8 sm:p-12 lg:p-14">
            {{-- Top Contact Row --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-10 border-b border-stone-100">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#111315]">Contact Us</h2>
                <a href="mailto:{{ config('store.email', 'support@divyashree.local') }}"
                   class="text-lg sm:text-2xl font-medium text-stone-600 hover:text-[#EA580C] transition font-mono">
                    {{ config('store.email', 'support@divyashree.local') }}
                </a>
            </div>

            {{-- Middle Grid: Clean 3-Column Navigation --}}
            <div class="py-10 grid grid-cols-2 sm:grid-cols-3 gap-8 text-sm">
                <div>
                    <h3 class="text-xs font-bold text-[#111315] mb-4">Inventory</h3>
                    <ul class="space-y-2.5 text-stone-500">
                        <li><a href="{{ route('products.index') }}" class="hover:text-[#111315] transition">All Stock</a></li>
                        <li><a href="{{ route('products.index', ['product_type' => 'used_phone']) }}" class="hover:text-[#111315] transition">Used Phones</a></li>
                        <li><a href="{{ route('products.index', ['product_type' => 'repaired_phone']) }}" class="hover:text-[#111315] transition">Repaired Phones</a></li>
                        <li><a href="{{ route('products.index', ['product_type' => 'component']) }}" class="hover:text-[#111315] transition">Spare Parts</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-bold text-[#111315] mb-4">Customer Desk</h3>
                    <ul class="space-y-2.5 text-stone-500">
                        <li><a href="{{ route('cart.index') }}" class="hover:text-[#111315] transition">Shopping Cart</a></li>
                        <li><a href="{{ route('repairs.create') }}" class="hover:text-[#111315] transition">Repair Service</a></li>
                        <li><a href="{{ route('track-repair.create') }}" class="hover:text-[#111315] transition">Track Repair</a></li>
                        <li><a href="{{ route('track-order.create') }}" class="hover:text-[#111315] transition">Track Order</a></li>
                        <li><a href="{{ route('track-enquiry.create') }}" class="hover:text-[#111315] transition">Track Quote</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-bold text-[#111315] mb-4">Workshop</h3>
                    <ul class="space-y-2.5 text-stone-500">
                        <li><a href="{{ route('pages.about') }}" class="hover:text-[#111315] transition">About DSE</a></li>
                        <li><a href="{{ route('pages.contact') }}" class="hover:text-[#111315] transition">Bengaluru Desk</a></li>
                        <li><span class="font-mono text-xs text-stone-400">{{ config('store.phone', '+91 98765 43210') }}</span></li>
                    </ul>
                </div>
            </div>

            {{-- Oversized Editorial Wordmark Bottom Row --}}
            <div class="pt-8 border-t border-stone-100 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
                <div>
                    <span class="block text-4xl sm:text-6xl font-extrabold tracking-tighter text-[#111315] leading-none">
                        Divya Shree<span class="text-[#EA580C]">.</span>
                    </span>
                    <span class="mt-2 block text-xs font-mono text-stone-400">
                        Divya Shree Enterprises &middot; GSTIN {{ config('store.gstin', '29AABCD1234E1Z5') }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-5 text-xs text-stone-400 font-medium">
                    <a href="{{ route('pages.warranty') }}" class="hover:text-[#111315]">Warranty Policy</a>
                    <a href="{{ route('pages.about') }}" class="hover:text-[#111315]">About</a>
                    <span>&copy; {{ date('Y') }} Divya Shree Enterprises</span>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
