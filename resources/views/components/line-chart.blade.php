@props([
    'months' => [],
    'ariaLabel' => 'Grafik garis transaksi pengadaan 12 bulan terakhir',
])

@php
    $points = collect($months)->values();
    $count = $points->count();

    $maxVal = 0;
    foreach ($points as $pt) {
        $maxVal = max($maxVal, (int) ($pt['barang'] ?? 0), (int) ($pt['jasa'] ?? 0));
    }

    $step = match (true) {
        $maxVal <= 4 => 1,
        $maxVal <= 12 => 3,
        $maxVal <= 20 => 5,
        default => (int) ceil($maxVal / 4),
    };
    $tickCount = max(1, (int) ceil(max(1, $maxVal) / $step));
    $yMax = $tickCount * $step;

    $svgW = 620;
    $svgH = 152;
    $padL = 34;
    $padR = 16;
    $padT = 12;
    $padB = 24;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;

    $barangCoords = [];
    $jasaCoords = [];

    foreach ($points as $idx => $pt) {
        $x = $count > 1
            ? $padL + ($idx / ($count - 1)) * $plotW
            : $padL + ($plotW / 2);

        $barangVal = (int) ($pt['barang'] ?? 0);
        $jasaVal = (int) ($pt['jasa'] ?? 0);

        $yBarang = $padT + $plotH - (($barangVal / $yMax) * $plotH);
        $yJasa = $padT + $plotH - (($jasaVal / $yMax) * $plotH);

        $barangCoords[] = [
            'x' => round($x, 2),
            'y' => round($yBarang, 2),
            'value' => $barangVal,
            'label' => (string) ($pt['label'] ?? ''),
            'full_label' => (string) ($pt['full_label'] ?? ($pt['label'] ?? '')),
        ];

        $jasaCoords[] = [
            'x' => round($x, 2),
            'y' => round($yJasa, 2),
            'value' => $jasaVal,
            'label' => (string) ($pt['label'] ?? ''),
            'full_label' => (string) ($pt['full_label'] ?? ($pt['label'] ?? '')),
        ];
    }

    $barangPolyline = collect($barangCoords)->map(static fn (array $c): string => "{$c['x']},{$c['y']}")->implode(' ');
    $jasaPolyline = collect($jasaCoords)->map(static fn (array $c): string => "{$c['x']},{$c['y']}")->implode(' ');
@endphp

<div class="w-full">
    <svg
        viewBox="0 0 {{ $svgW }} {{ $svgH }}"
        class="h-auto w-full"
        role="img"
        aria-label="{{ $ariaLabel }}"
    >
        @for ($t = 0; $t <= $tickCount; $t++)
            @php
                $tickVal = $t * $step;
                $tickY = round($padT + $plotH - (($tickVal / $yMax) * $plotH), 2);
            @endphp
            <line
                x1="{{ $padL }}"
                y1="{{ $tickY }}"
                x2="{{ $svgW - $padR }}"
                y2="{{ $tickY }}"
                stroke="{{ $t === 0 ? '#D1D5DB' : '#E5E7EB' }}"
                stroke-width="1"
            />
            <text
                x="{{ $padL - 8 }}"
                y="{{ $tickY + 3.5 }}"
                text-anchor="end"
                class="fill-[#4B5563] text-[10px] tabular-nums"
            >{{ $tickVal }}</text>
        @endfor

        @if ($count > 1)
            <polyline
                fill="none"
                stroke="#0F172A"
                stroke-width="2.25"
                stroke-linecap="round"
                stroke-linejoin="round"
                points="{{ $barangPolyline }}"
            />
            <polyline
                fill="none"
                stroke="#D97706"
                stroke-width="2.25"
                stroke-linecap="round"
                stroke-linejoin="round"
                points="{{ $jasaPolyline }}"
            />
        @endif

        @foreach ($barangCoords as $c)
            <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="3.5" fill="#0F172A" stroke="#FFFFFF" stroke-width="1.5">
                <title>{{ $c['full_label'] }}: Barang {{ $c['value'] }}</title>
            </circle>
            <text
                x="{{ $c['x'] }}"
                y="{{ $svgH - 8 }}"
                text-anchor="middle"
                class="fill-[#4B5563] text-[10px] font-medium"
            >{{ $c['label'] }}</text>
        @endforeach

        @foreach ($jasaCoords as $c)
            <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="3.5" fill="#D97706" stroke="#FFFFFF" stroke-width="1.5">
                <title>{{ $c['full_label'] }}: Jasa {{ $c['value'] }}</title>
            </circle>
        @endforeach
    </svg>
</div>
