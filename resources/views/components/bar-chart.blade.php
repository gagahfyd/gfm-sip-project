@props([
    'months' => [],
    'ariaLabel' => 'Grafik batang transaksi pengadaan 12 bulan terakhir',
])

@php
    $points = collect($months)->values();
    $maxVal = (int) $points->max(static fn (array $pt): int => max((int) ($pt['barang'] ?? 0), (int) ($pt['jasa'] ?? 0)));

    $step = match (true) {
        $maxVal <= 4 => 1,
        $maxVal <= 12 => 3,
        $maxVal <= 20 => 5,
        default => (int) ceil($maxVal / 4),
    };
    $tickCount = max(1, (int) ceil(max(1, $maxVal) / $step));
    $yMax = $tickCount * $step;

    $series = ['barang' => ['Barang', '#0F172A'], 'jasa' => ['Jasa', '#D97706']];
@endphp

<div class="flex w-full gap-2.5" role="img" aria-label="{{ $ariaLabel }}">
    <div class="flex h-40 flex-col justify-between text-[11px] leading-none tabular-nums text-muted" aria-hidden="true">
        @for ($t = $tickCount; $t >= 0; $t--)
            <span>{{ $t * $step }}</span>
        @endfor
    </div>

    <div class="grid min-w-0 flex-1 grid-cols-12 gap-px sm:gap-1">
        @foreach ($points as $pt)
            <div class="text-center">
                <div class="flex h-40 items-end justify-center gap-px border-b border-gray-300 sm:gap-0.5">
                    @foreach ($series as $key => [$name, $color])
                        @php $value = (int) ($pt[$key] ?? 0); @endphp
                        <div
                            class="w-2/5 max-w-4 rounded-t"
                            style="height: {{ round(($value / $yMax) * 100, 2) }}%; background-color: {{ $color }}"
                            title="{{ $pt['full_label'] ?? $pt['label'] ?? '' }}: {{ $name }} {{ $value }}"
                        ></div>
                    @endforeach
                </div>
                <span class="text-[9px] font-medium text-muted sm:text-[11px]">{{ $pt['label'] ?? '' }}</span>
            </div>
        @endforeach
    </div>
</div>
