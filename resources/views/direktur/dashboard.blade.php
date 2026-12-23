@php
    $kpis = $dashboard['kpis'];
    $financials = $dashboard['financials'];
    $lists = $dashboard['lists'];

    $formatRupiah = static fn (string|float|int $value): string => 'Rp'.number_format((float) $value, 2, ',', '.');

    $sisaPiutang = (float) $financials['sisa_piutang_invoice'];

    $invoiceLunas = (int) $kpis['invoice_lunas'];
    $invoiceBelumLunas = (int) $kpis['invoice_belum_lunas'];
    $invoiceTotalCount = $invoiceLunas + $invoiceBelumLunas;

    $approvalPieSegments = [
        ['label' => 'Menunggu Persetujuan', 'value' => (int) $kpis['kontrak_menunggu_persetujuan'], 'color' => '#D97706'],
        ['label' => 'Disetujui', 'value' => (int) $kpis['kontrak_disetujui'], 'color' => '#0F172A'],
        ['label' => 'Ditolak', 'value' => (int) $kpis['kontrak_ditolak'], 'color' => '#B91C1C'],
    ];

    $transaksiTotal = (int) $kpis['transaksi_total'];
    $transaksiBarang = (int) $kpis['transaksi_barang'];
    $transaksiJasa = (int) $kpis['transaksi_jasa'];
    $transaksiMax = max(1, $transaksiBarang, $transaksiJasa);

    $poTotal = (int) $kpis['po_diterbitkan'] + (int) $kpis['po_diterima'];
    $poDonePct = $poTotal > 0
        ? (int) round(min(100, max(0, ((int) $kpis['po_diterima'] / $poTotal) * 100)))
        : null;

    $kontrakTone = static fn (?string $status): string => match ($status) {
        'valid', 'disetujui' => 'success',
        'diajukan' => 'warning',
        'ditolak', 'dibatalkan' => 'danger',
        default => 'neutral',
    };

    $invoiceStatusMap = [
        'belum_dibayar' => ['Belum Dibayar', 'warning'],
        'dibayar_sebagian' => ['Dibayar Sebagian', 'info'],
        'lunas' => ['Lunas', 'success'],
    ];

    $discStatusMap = [
        'belum_ditindaklanjuti' => ['Belum Ditindaklanjuti', 'warning'],
        'dalam_proses' => ['Dalam Proses', 'info'],
        'selesai' => ['Selesai', 'success'],
    ];
@endphp

<x-app-layout title="Dashboard Direktur">
    <x-slot:actions>
        <x-button :href="route('keuangan.invoice.index')" variant="secondary">Daftar Invoice</x-button>
        <x-button :href="route('direktur.kontrak.index')" variant="primary">Tinjau Kontrak</x-button>
    </x-slot:actions>

    <section aria-label="Ringkasan Keuangan" class="space-y-4">
        <div class="rounded-lg border border-border bg-surface p-5 sm:p-6">
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-ink">Nilai Kontrak Valid</h2>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums text-ink sm:text-3xl">
                        {{ $formatRupiah($financials['nilai_kontrak_valid']) }}
                    </p>
                    <p class="mt-2 text-sm text-muted">
                        <span class="font-semibold tabular-nums text-ink">{{ $kpis['kontrak_valid'] }}</span> kontrak valid
                    </p>
                </div>

                <div class="shrink-0" aria-hidden="true">
                    <svg
                        class="h-12 w-12 text-accent sm:h-14 sm:w-14"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="8" cy="8" r="6" />
                        <path d="M18.09 10.37A6 6 0 1 1 10.34 18" />
                        <path d="M7 6h1v4" />
                        <path d="m16.71 13.88.7.71-2.82 2.82" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="rounded-lg border border-border bg-surface p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-ink">Total Tagihan Invoice</h2>
                <p class="mt-1.5 text-xl font-bold tracking-tight tabular-nums text-ink sm:text-2xl">
                    {{ $formatRupiah($financials['total_tagihan_invoice']) }}
                </p>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-border/70 pt-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs text-muted">Total Terbayar</p>
                    <p class="mt-0.5 text-base font-semibold tabular-nums text-ink">{{ $formatRupiah($financials['total_terbayar_invoice']) }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-muted">Sisa Piutang Invoice</p>
                    <p class="mt-0.5 text-base font-semibold tabular-nums {{ $sisaPiutang > 0 ? 'text-amber-800' : 'text-ink' }}">
                        {{ $formatRupiah($financials['sisa_piutang_invoice']) }}
                    </p>
                </div>
            </div>

            <div class="mt-4 border-t border-border/70 pt-4">
                @if ($invoiceTotalCount === 0)
                    <p class="text-xs text-muted">Belum ada invoice tercatat.</p>
                @else
                    <div class="space-y-2" role="img" aria-label="Jumlah invoice: {{ $invoiceLunas }} lunas, {{ $invoiceBelumLunas }} belum lunas">
                        <div class="flex items-center justify-between text-xs font-semibold tabular-nums">
                            <span class="text-[#15803D]">{{ $invoiceLunas }}</span>
                            <span class="text-[#B91C1C]">{{ $invoiceBelumLunas }}</span>
                        </div>
                        <div class="flex h-4 w-full overflow-hidden rounded-full bg-gray-200">
                            @if ($invoiceLunas > 0)
                                <div class="h-full bg-[#15803D]" style="flex: {{ $invoiceLunas }} 0 0%" title="Lunas: {{ $invoiceLunas }}"></div>
                            @endif
                            @if ($invoiceBelumLunas > 0)
                                <div class="h-full bg-[#B91C1C]" style="flex: {{ $invoiceBelumLunas }} 0 0%" title="Belum Lunas: {{ $invoiceBelumLunas }}"></div>
                            @endif
                        </div>
                        <div class="flex items-center justify-between text-xs text-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-xs bg-[#15803D]" aria-hidden="true"></span>
                                Lunas
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-xs bg-[#B91C1C]" aria-hidden="true"></span>
                                Belum Lunas
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section aria-label="Visualisasi Pemantauan" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card title="Pemantauan Persetujuan">
            <x-pie-chart
                :segments="$approvalPieSegments"
                :donut="false"
                empty-message="Belum ada kontrak dalam proses persetujuan."
                aria-label="Diagram lingkaran distribusi persetujuan kontrak"
            />
            <div class="mt-3.5 flex items-center justify-between border-t border-border/70 pt-2.5 text-xs text-muted">
                <span>Kontrak Valid</span>
                <span class="font-semibold tabular-nums text-ink">{{ $kpis['kontrak_valid'] }}</span>
            </div>
        </x-card>

        <x-card title="Transaksi Pengadaan">
            @if ($transaksiTotal === 0)
                <div class="flex min-h-[152px] items-center justify-center rounded-lg border border-dashed border-gray-300 bg-surface-subtle px-4 py-6 text-center">
                    <p class="text-xs text-muted">Belum ada transaksi pengadaan.</p>
                </div>
            @else
                <div class="space-y-4">
                    <div class="flex items-baseline justify-between border-b border-border/70 pb-2.5">
                        <span class="text-xs font-medium text-muted">Total Transaksi</span>
                        <span class="text-lg font-bold tabular-nums text-ink">{{ $transaksiTotal }}</span>
                    </div>

                    <div class="space-y-3" role="list" aria-label="Perbandingan transaksi barang dan jasa">
                        <div role="listitem">
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-ink">Pengadaan Barang</span>
                                <span class="tabular-nums text-muted">
                                    <strong class="font-semibold text-ink">{{ $transaksiBarang }}</strong>
                                    ({{ (int) round(($transaksiBarang / $transaksiTotal) * 100) }}%)
                                </span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200">
                                <div class="h-full rounded-full bg-navy" style="width: {{ (int) round(($transaksiBarang / $transaksiMax) * 100) }}%"></div>
                            </div>
                        </div>

                        <div role="listitem">
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-ink">Pengadaan Jasa</span>
                                <span class="tabular-nums text-muted">
                                    <strong class="font-semibold text-ink">{{ $transaksiJasa }}</strong>
                                    ({{ (int) round(($transaksiJasa / $transaksiTotal) * 100) }}%)
                                </span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200">
                                <div class="h-full rounded-full bg-[#D97706]" style="width: {{ (int) round(($transaksiJasa / $transaksiMax) * 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </x-card>
    </section>

    <section aria-label="Ringkasan Operasional" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-5">
        <div class="flex flex-col justify-between rounded-lg border border-border bg-surface p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-muted">Purchase Order</p>
                @if ($poDonePct !== null)
                    <span class="text-[11px] font-semibold tabular-nums text-navy">{{ $poDonePct }}%</span>
                @endif
            </div>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $poTotal }}</p>
            <div class="mt-2.5 border-t border-border/60 pt-2">
                @if ($poDonePct !== null)
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200" role="progressbar" aria-valuenow="{{ $poDonePct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase PO diterima">
                        <div class="h-full rounded-full bg-navy" style="width: {{ $poDonePct }}%"></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-muted">
                        <span>Terbit: <strong class="font-semibold tabular-nums text-ink">{{ $kpis['po_diterbitkan'] }}</strong></span>
                        <span>Terima: <strong class="font-semibold tabular-nums text-ink">{{ $kpis['po_diterima'] }}</strong></span>
                    </div>
                @else
                    <p class="text-[11px] text-muted">Belum ada PO</p>
                @endif
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-lg border border-border bg-surface p-4">
            <p class="text-xs font-medium text-muted">Penerimaan Barang</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $kpis['penerimaan_total'] }}</p>
            <div class="mt-2.5 flex items-center justify-between border-t border-border/60 pt-2 text-[11px]">
                <span class="text-muted">Riwayat pemeriksaan</span>
                <a href="{{ route('penerimaan-barang.index') }}" class="font-semibold text-navy hover:underline">Lihat</a>
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-lg border {{ $kpis['ketidaksesuaian_terbuka'] > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-border bg-surface' }} p-4">
            <p class="text-xs font-medium {{ $kpis['ketidaksesuaian_terbuka'] > 0 ? 'text-amber-900' : 'text-muted' }}">Ketidaksesuaian</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums {{ $kpis['ketidaksesuaian_terbuka'] > 0 ? 'text-amber-900' : 'text-ink' }}">{{ $kpis['ketidaksesuaian_terbuka'] }}</p>
            <div class="mt-2.5 flex items-center justify-between border-t border-border/60 pt-2 text-[11px]">
                <span class="text-muted">Dalam pemantauan</span>
                <a href="{{ route('ketidaksesuaian.index') }}" class="font-semibold text-navy hover:underline">Lihat</a>
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-lg border border-border bg-surface p-4">
            <p class="text-xs font-medium text-muted">PKS Ditandatangani</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $kpis['pks_ditandatangani'] }}</p>
            <div class="mt-2.5 flex items-center justify-between border-t border-border/60 pt-2 text-[11px]">
                <span class="text-muted">Dokumen aktif</span>
                <a href="{{ route('pks.index') }}" class="font-semibold text-navy hover:underline">Lihat</a>
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-lg border border-border bg-surface p-4">
            <p class="text-xs font-medium text-muted">Penempatan SDM Aktif</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ink">{{ $kpis['penempatan_berlangsung'] }}</p>
            <div class="mt-2.5 flex items-center justify-between border-t border-border/60 pt-2 text-[11px]">
                <span class="text-muted">Status berlangsung</span>
                <a href="{{ route('penempatan-sdm.index') }}" class="font-semibold text-navy hover:underline">Lihat</a>
            </div>
        </div>
    </section>

    <x-card title="Antrean Persetujuan Kontrak" :padded="false">
        <x-slot:actions>
            <x-button :href="route('direktur.kontrak.index')" variant="secondary" size="sm">Lihat Semua</x-button>
        </x-slot:actions>

        @if ($lists['pending_contract_approvals']->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state title="Tidak ada kontrak menunggu persetujuan" description="Seluruh pengajuan kontrak saat ini telah ditinjau." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Kontrak</th>
                            <th scope="col">Proyek &amp; Klien</th>
                            <th scope="col" class="text-center">Tanggal Pengajuan</th>
                            <th scope="col">Nilai Kontrak</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lists['pending_contract_approvals'] as $kontrak)
                            <tr>
                                <td class="whitespace-nowrap font-semibold tabular-nums text-ink">{{ $kontrak->nomor_kontrak }}</td>
                                <td>
                                    <p class="max-w-[240px] truncate font-medium text-ink" title="{{ $kontrak->transaksi?->nama_proyek ?: '-' }}">{{ $kontrak->transaksi?->nama_proyek ?: '-' }}</p>
                                    <p class="mt-0.5 max-w-[240px] truncate text-xs text-muted" title="{{ $kontrak->transaksi?->klien?->nama_perusahaan ?: '-' }}">{{ $kontrak->transaksi?->klien?->nama_perusahaan ?: '-' }}</p>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $kontrak->tanggal_pengajuan?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                    {{ $formatRupiah($kontrak->transaksi?->total_harga_jual ?? 0) }}
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('direktur.kontrak.show', $kontrak)" variant="primary" size="sm">Tinjau</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <x-card title="Transaksi Pengadaan Terbaru" :padded="false">
            @if ($lists['recent_transactions']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Belum ada transaksi pengadaan" description="Transaksi yang dicatat oleh Staf Administrasi akan tampil di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Transaksi &amp; Proyek</th>
                                <th scope="col" class="text-center">Kontrak</th>
                                <th scope="col">Nilai Jual</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['recent_transactions'] as $tx)
                                <tr>
                                    <td>
                                        <a href="{{ route('direktur.transaksi-pengadaan.show', $tx) }}" class="font-semibold tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                                            {{ $tx->nomor_transaksi }}
                                        </a>
                                        <p class="mt-0.5 max-w-[220px] truncate text-xs text-muted" title="{{ $tx->nama_proyek }} ({{ ucfirst($tx->jenis_pengadaan) }})">{{ $tx->nama_proyek }} ({{ ucfirst($tx->jenis_pengadaan) }})</p>
                                    </td>
                                    <td class="whitespace-nowrap text-center">
                                        @if ($tx->kontrak)
                                            <x-status-badge :tone="$kontrakTone($tx->kontrak->status_kontrak)">
                                                {{ ucfirst($tx->kontrak->status_kontrak) }}
                                            </x-status-badge>
                                        @else
                                            <span class="text-xs text-muted">Belum diajukan</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                        {{ $formatRupiah($tx->total_harga_jual) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Invoice Belum Lunas" :padded="false">
            <x-slot:actions>
                <x-button :href="route('keuangan.invoice.index')" variant="secondary" size="sm">Lihat Semua</x-button>
            </x-slot:actions>

            @if ($lists['unpaid_invoices']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Tidak ada invoice belum lunas" description="Seluruh invoice saat ini telah lunas." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Invoice</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['unpaid_invoices'] as $invoice)
                                @php
                                    [$invLabel, $invTone] = $invoiceStatusMap[$invoice->status_invoice] ?? [$invoice->status_invoice, 'neutral'];
                                    $sisa = max(0.0, (float) $invoice->total_tagihan - (float) $invoice->total_terbayar);
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('keuangan.invoice.show', $invoice) }}" class="font-semibold tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                                            {{ $invoice->nomor_invoice }}
                                        </a>
                                        <p class="mt-0.5 max-w-[220px] truncate text-xs text-muted" title="{{ $invoice->kontrak?->transaksi?->nama_proyek ?: '-' }}">{{ $invoice->kontrak?->transaksi?->nama_proyek ?: '-' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-center">
                                        <x-status-badge :tone="$invTone">{{ $invLabel }}</x-status-badge>
                                    </td>
                                    <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                        {{ $formatRupiah($sisa) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Ketidaksesuaian Terbuka" :padded="false">
            <x-slot:actions>
                <x-button :href="route('ketidaksesuaian.index')" variant="secondary" size="sm">Lihat Semua</x-button>
            </x-slot:actions>

            @if ($lists['open_discrepancies']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Tidak ada ketidaksesuaian terbuka" description="Seluruh ketidaksesuaian penerimaan barang telah selesai." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Barang &amp; PO</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['open_discrepancies'] as $disc)
                                @php
                                    [$dLabel, $dTone] = $discStatusMap[$disc->status] ?? [$disc->status, 'neutral'];
                                    $detailPo = $disc->detailPenerimaan?->detailPurchaseOrder;
                                    $po = $disc->detailPenerimaan?->penerimaanBarang?->purchaseOrder;
                                @endphp
                                <tr>
                                    <td>
                                        <p class="max-w-[200px] truncate font-medium text-ink" title="{{ $detailPo?->nama_barang ?: '-' }}">{{ $detailPo?->nama_barang ?: '-' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ $po?->nomor_po ?: '-' }} &middot; {{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-center">
                                        <x-status-badge :tone="$dTone">{{ $dLabel }}</x-status-badge>
                                    </td>
                                    <td class="whitespace-nowrap text-center">
                                        <x-button :href="route('ketidaksesuaian.show', $disc)" variant="secondary" size="sm">Detail</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Penempatan SDM Berlangsung" :padded="false">
            <x-slot:actions>
                <x-button :href="route('penempatan-sdm.index')" variant="secondary" size="sm">Lihat Semua</x-button>
            </x-slot:actions>

            @if ($lists['active_placements']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Tidak ada penempatan berlangsung" description="Penempatan tenaga kerja yang sedang berjalan akan tampil di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Tenaga Kerja &amp; Posisi</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['active_placements'] as $placement)
                                <tr>
                                    <td>
                                        <p class="font-medium text-ink">{{ $placement->pks?->tenagaKerja?->nama ?: '-' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ $placement->posisi_pekerjaan }} &middot; {{ $placement->pks?->nomor_pks ?: '-' }}</p>
                                    </td>
                                    <td class="text-muted">{{ $placement->lokasi_proyek }}</td>
                                    <td class="whitespace-nowrap text-center">
                                        <x-button :href="route('penempatan-sdm.show', $placement)" variant="secondary" size="sm">Detail</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>
