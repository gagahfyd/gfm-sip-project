@props(['financials', 'kpis'])

@php
    $formatRupiah = static fn (string|float|int $value): string => 'Rp'.number_format((float) $value, 2, ',', '.');
    $sisaPiutang = (float) $financials['sisa_piutang_invoice'];
    $lunas = (int) $kpis['invoice_lunas'];
    $belumLunas = (int) $kpis['invoice_belum_lunas'];
@endphp

<section aria-label="Ringkasan Keuangan" class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)]">
    <div class="flex flex-col justify-center rounded-lg border border-border bg-surface p-5">
        <span class="grid h-9 w-9 place-items-center rounded-lg bg-accent text-navy" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="8" r="6" />
                <path d="M18.09 10.37A6 6 0 1 1 10.34 18" />
                <path d="M7 6h1v4" />
                <path d="m16.71 13.88.7.71-2.82 2.82" />
            </svg>
        </span>
        <h2 class="mt-3 text-sm font-semibold text-ink">Nilai Kontrak Valid</h2>
        <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums text-ink sm:text-3xl">
            {{ $formatRupiah($financials['nilai_kontrak_valid']) }}
        </p>
        <p class="mt-1 text-xs text-muted">
            <span class="font-semibold tabular-nums text-ink">{{ $kpis['kontrak_valid'] }}</span> kontrak valid
        </p>
    </div>

    <div class="flex flex-col justify-center rounded-lg border border-border bg-surface p-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-xs text-muted">Total Tagihan Invoice</h2>
                <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums text-ink">{{ $formatRupiah($financials['total_tagihan_invoice']) }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">Total Terbayar</p>
                <p class="mt-1 text-lg font-bold tabular-nums text-ink">{{ $formatRupiah($financials['total_terbayar_invoice']) }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">Sisa Piutang Invoice</p>
                <p class="mt-1 text-lg font-bold tabular-nums {{ $sisaPiutang > 0 ? 'text-amber-800' : 'text-ink' }}">{{ $formatRupiah($financials['sisa_piutang_invoice']) }}</p>
            </div>
        </div>

        <div class="mt-4">
            @if ($lunas + $belumLunas === 0)
                <p class="text-xs text-muted">Belum ada invoice tercatat.</p>
            @else
                <x-split-bar
                    :left="$lunas"
                    :right="$belumLunas"
                    left-label="Lunas"
                    right-label="Belum Lunas"
                    left-color="#15803D"
                    right-color="#B91C1C"
                    aria-label="Jumlah invoice: {{ $lunas }} lunas, {{ $belumLunas }} belum lunas"
                />
            @endif
        </div>
    </div>
</section>
