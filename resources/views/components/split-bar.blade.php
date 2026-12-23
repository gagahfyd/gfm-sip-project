@props([
    'left',
    'right',
    'leftLabel',
    'rightLabel',
    'leftColor' => '#0F172A',
    'rightColor' => '#D97706',
    'ariaLabel' => 'Perbandingan jumlah',
])

<div {{ $attributes->merge(['class' => 'space-y-2']) }} role="img" aria-label="{{ $ariaLabel }}">
    <div class="flex items-center justify-between text-xs font-semibold tabular-nums">
        <span style="color: {{ $leftColor }}">{{ $left }}</span>
        <span style="color: {{ $rightColor }}">{{ $right }}</span>
    </div>
    <div class="flex h-3.5 w-full gap-0.5 overflow-hidden rounded-full bg-gray-200">
        @if ($left > 0)
            <div class="h-full" style="flex: {{ $left }} 0 0%; background-color: {{ $leftColor }}" title="{{ $leftLabel }}: {{ $left }}"></div>
        @endif
        @if ($right > 0)
            <div class="h-full" style="flex: {{ $right }} 0 0%; background-color: {{ $rightColor }}" title="{{ $rightLabel }}: {{ $right }}"></div>
        @endif
    </div>
    <div class="flex items-center justify-between gap-3 text-xs text-muted">
        <span class="inline-flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 shrink-0 rounded-xs" style="background-color: {{ $leftColor }}" aria-hidden="true"></span>
            {{ $leftLabel }}
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 shrink-0 rounded-xs" style="background-color: {{ $rightColor }}" aria-hidden="true"></span>
            {{ $rightLabel }}
        </span>
    </div>
</div>
