@props([
    'segments' => [],
    'donut' => false,
    'centerLabel' => null,
    'showTotal' => true,
    'emptyMessage' => 'Belum ada data untuk ditampilkan.',
    'ariaLabel' => 'Grafik distribusi data',
])

@php
    $normalized = collect($segments)->map(static fn (array $item): array => [
        'label' => (string) ($item['label'] ?? ''),
        'value' => max(0, (int) ($item['value'] ?? 0)),
        'color' => (string) ($item['color'] ?? '#0F172A'),
    ])->values();

    $total = $normalized->sum('value');
    $nonZero = $normalized->filter(static fn (array $item): bool => $item['value'] > 0)->values();

    $radius = 54;
    $cx = 60;
    $cy = 60;
    $angle = -M_PI_2;
    $paths = [];

    if ($total > 0 && $nonZero->count() > 1) {
        foreach ($nonZero as $slice) {
            $fraction = $slice['value'] / $total;
            $sweep = $fraction * 2 * M_PI;
            $x1 = $cx + $radius * cos($angle);
            $y1 = $cy + $radius * sin($angle);
            $endAngle = $angle + $sweep;
            $x2 = $cx + $radius * cos($endAngle);
            $y2 = $cy + $radius * sin($endAngle);
            $largeArc = $sweep > M_PI ? 1 : 0;

            $paths[] = [
                'd' => sprintf(
                    'M %.2F %.2F L %.2F %.2F A %d %d 0 %d 1 %.2F %.2F Z',
                    $cx,
                    $cy,
                    $x1,
                    $y1,
                    $radius,
                    $radius,
                    $largeArc,
                    $x2,
                    $y2
                ),
                'color' => $slice['color'],
                'label' => $slice['label'],
                'value' => $slice['value'],
            ];

            $angle = $endAngle;
        }
    }
@endphp

@if ($total === 0)
    <div class="flex min-h-[136px] items-center justify-center rounded-lg border border-dashed border-gray-300 bg-surface-subtle px-4 py-6 text-center">
        <p class="text-xs text-muted">{{ $emptyMessage }}</p>
    </div>
@else
    <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center">
        <div class="shrink-0">
            <svg
                viewBox="0 0 120 120"
                class="h-32 w-32"
                role="img"
                aria-label="{{ $ariaLabel }}"
            >
                @if ($nonZero->count() === 1)
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $radius }}" fill="{{ $nonZero[0]['color'] }}">
                        <title>{{ $nonZero[0]['label'] }}: {{ $nonZero[0]['value'] }} (100%)</title>
                    </circle>
                @else
                    @foreach ($paths as $slice)
                        <path
                            d="{{ $slice['d'] }}"
                            fill="{{ $slice['color'] }}"
                            stroke="#FFFFFF"
                            stroke-width="1.5"
                        >
                            <title>{{ $slice['label'] }}: {{ $slice['value'] }} ({{ (int) round(($slice['value'] / $total) * 100) }}%)</title>
                        </path>
                    @endforeach
                @endif

                @if ($donut)
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="31" fill="#FFFFFF" />
                    @if ($showTotal)
                        <text
                            x="{{ $cx }}"
                            y="{{ $centerLabel ? 57 : 64 }}"
                            text-anchor="middle"
                            class="fill-[#111827] text-[16px] font-bold"
                        >{{ $total }}</text>
                        @if ($centerLabel)
                            <text
                                x="{{ $cx }}"
                                y="71"
                                text-anchor="middle"
                                class="fill-[#4B5563] text-[9px] font-medium"
                            >{{ $centerLabel }}</text>
                        @endif
                    @endif
                @endif
            </svg>
        </div>

        <ul class="w-full min-w-0 flex-1 space-y-2">
            @foreach ($normalized as $item)
                @php
                    $pct = (int) round(($item['value'] / $total) * 100);
                @endphp
                <li class="flex items-center justify-between gap-2 text-xs">
                    <span class="flex min-w-0 items-center gap-2 text-ink">
                        <span
                            class="h-2.5 w-2.5 shrink-0 rounded-xs"
                            style="background-color: {{ $item['color'] }}"
                            aria-hidden="true"
                        ></span>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </span>
                    <span class="shrink-0 whitespace-nowrap tabular-nums text-muted">
                        <strong class="font-semibold text-ink">{{ $item['value'] }}</strong>
                        <span class="ml-1 text-[11px]">({{ $pct }}%)</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
