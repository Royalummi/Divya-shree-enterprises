@props(['grade'])

@php
    $classes = match ($grade?->value) {
        'mint' => 'bg-emerald-100 text-emerald-900 border border-emerald-200',
        'good' => 'bg-teal-50 text-teal-800 border border-teal-200',
        'fair' => 'bg-amber-50 text-amber-800 border border-amber-200',
        'refurbished' => 'bg-cyan-50 text-cyan-800 border border-cyan-200',
        'oem' => 'bg-indigo-50 text-indigo-800 border border-indigo-200',
        'original_pull' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'aftermarket_a' => 'bg-stone-100 text-stone-800 border border-stone-200',
        default => 'bg-stone-100 text-stone-700 border border-stone-200',
    };
@endphp

@if ($grade)
    <span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-mono font-medium {$classes}"]) }}>
        {{ $grade->label() }}
    </span>
@endif
