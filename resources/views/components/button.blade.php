@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $baseClasses = 'inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg font-medium leading-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 [&_svg]:h-4 [&_svg]:w-4 [&_svg]:shrink-0';

    $variantClasses = match ($variant) {
        'primary' => 'bg-navy text-white hover:bg-[#1E293B] active:bg-[#020617] focus-visible:outline-navy',
        'secondary' => 'border border-gray-300 bg-surface text-ink hover:bg-surface-subtle active:bg-gray-100 focus-visible:outline-navy',
        'outline' => 'border border-navy/25 bg-transparent text-navy hover:bg-navy/5 active:bg-navy/10 focus-visible:outline-navy',
        'danger' => 'bg-[#B91C1C] text-white hover:bg-[#991B1B] active:bg-[#7F1D1D] focus-visible:outline-[#B91C1C]',
        'ghost' => 'bg-transparent text-muted hover:bg-gray-100 hover:text-ink focus-visible:outline-navy',
        default => 'bg-navy text-white hover:bg-[#1E293B] focus-visible:outline-navy',
    };

    $sizeClasses = match ($size) {
        'sm' => 'min-h-8 px-2.5 py-1.5 text-xs',
        'lg' => 'min-h-10 px-4 py-2 text-[13px]',
        default => 'min-h-9 px-3.5 py-1.5 text-[13px]',
    };

    $classes = "{$baseClasses} {$variantClasses} {$sizeClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
