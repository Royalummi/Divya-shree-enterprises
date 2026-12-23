<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Divya Shree Enterprises') }}</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/dse-icon.jpg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#111315] bg-[#F7F6F2] antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div class="mb-4">
                <a href="{{ route('home') }}" class="inline-flex items-center bg-white rounded-2xl px-4 py-2.5 border border-[#E4E1D8] shadow-sm">
                    <img src="{{ asset('images/brand/dse-tech-logo.jpg') }}" alt="Divya Shree Enterprises" class="h-11 w-auto object-contain">
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 px-7 py-7 bg-white border border-[#E4E1D8] shadow-[0_14px_34px_-14px_rgba(17,19,21,0.12)] overflow-hidden rounded-3xl">
                {{ $slot }}
            </div>

            <a href="{{ route('home') }}" class="mt-6 text-xs font-mono text-stone-500 hover:text-[#111315] transition">
                &larr; Back to Divya Shree Enterprises Storefront
            </a>
        </div>
    </body>
</html>
