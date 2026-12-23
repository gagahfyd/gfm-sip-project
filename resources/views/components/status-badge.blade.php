@props([
    'tone' => 'neutral',
])

@php
    $toneClasses = match ($tone) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'danger' => 'border-red-200 bg-red-50 text-[#B91C1C]',
        'info' => 'border-sky-200 bg-sky-50 text-sky-900',
        'accent' => 'border-[#EAB308] bg-accent text-ink',
        default => 'border-border bg-surface-subtle text-ink',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-md border px-2 py-0.5 text-[11px] font-medium leading-4 {$toneClasses}"]) }}>
    {{ $slot }}
</span>
