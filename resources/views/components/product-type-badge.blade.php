@props(['type'])

@php
    $classes = match ($type?->value) {
        'used_phone' => 'bg-[#111315] text-stone-50',
        'repaired_phone' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'component' => 'bg-sky-50 text-sky-800 border border-sky-200',
        default => 'bg-stone-100 text-stone-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-mono font-medium tracking-tight {$classes}"]) }}>
    {{ $type?->label() ?? 'Item' }}
</span>
