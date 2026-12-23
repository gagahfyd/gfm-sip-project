@props(['label', 'value', 'icon' => null, 'percent' => null, 'highlight' => false])

@php
    $icons = [
        'box' => '<path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="m3 7 9 5 9-5M12 12v10"/>',
        'alert' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
        'sign' => '<path d="M4 20h16M5 16l10-10 3 3-10 10H5z"/>',
        'people' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 4a4 4 0 0 1 0 8M18 15c3 .5 4 2.5 4 6"/>',
    ];
@endphp

<div {{ $attributes->class(['flex flex-col p-4', 'bg-amber-50' => $highlight, 'bg-surface' => ! $highlight]) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-medium text-muted">{{ $label }}</p>
        @if ($percent !== null)
            <span class="text-xs font-semibold tabular-nums text-navy">{{ $percent }}%</span>
        @elseif ($icon)
            <svg class="h-5 w-5 shrink-0 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
        @endif
    </div>
    <p class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $value }}</p>
    <div class="mt-auto pt-3 text-[11px] text-muted">{{ $slot }}</div>
</div>
