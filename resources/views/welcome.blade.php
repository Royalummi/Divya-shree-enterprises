<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Divya Shree Enterprises — Used Phones, Repaired Phones &amp; Mobile Components</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="text-xl font-bold text-indigo-700 tracking-tight">
                Divya Shree Enterprises
            </a>
            <nav class="flex items-center gap-4 text-sm font-medium">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="text-indigo-700 hover:underline">Admin Panel</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="text-slate-700 hover:text-indigo-700">My Account</a>
                @else
                    <a href="{{ route('login') }}" class="text-slate-700 hover:text-indigo-700">Login</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                        Register
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 md:p-12">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                Phase 1 — Enquiry Platform Ready
            </span>
            <h1 class="mt-4 text-3xl md:text-4xl font-bold text-slate-900">
                Divya Shree Enterprises
            </h1>
            <p class="mt-3 text-lg text-slate-600 max-w-2xl">
                Quality-checked <strong>Used Phones</strong>, certified <strong>Repaired Phones</strong>, and genuine <strong>Mobile Components &amp; Spare Parts</strong>.
            </p>
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200">
                    <h2 class="font-semibold text-slate-900">Used Phones</h2>
                    <p class="mt-1 text-sm text-slate-600">Graded pre-owned smartphones with verified battery health and warranty options.</p>
                </div>
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200">
                    <h2 class="font-semibold text-slate-900">Repaired Phones</h2>
                    <p class="mt-1 text-sm text-slate-600">Professionally serviced devices with transparent repair summaries.</p>
                </div>
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200">
                    <h2 class="font-semibold text-slate-900">Mobile Components</h2>
                    <p class="mt-1 text-sm text-slate-600">Displays, batteries, charging ports, and spare parts matched by compatible models.</p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
