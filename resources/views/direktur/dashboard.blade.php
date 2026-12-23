@php
    $kpis = $dashboard['kpis'];
    $financials = $dashboard['financials'];
    $lists = $dashboard['lists'];

    $formatRupiah = static fn (string|float|int $value): string => 'Rp'.number_format((float) $value, 2, ',', '.');

    $approvalPieSegments = [
        ['label' => 'Menunggu Persetujuan', 'value' => (int) $kpis['kontrak_menunggu_persetujuan'], 'color' => '#D97706'],
        ['label' => 'Disetujui', 'value' => (int) $kpis['kontrak_disetujui'], 'color' => '#0F172A'],
        ['label' => 'Ditolak', 'value' => (int) $kpis['kontrak_ditolak'], 'color' => '#B91C1C'],
    ];

    $transaksiTotal = (int) $kpis['transaksi_total'];
    $transaksiBarang = (int) $kpis['transaksi_barang'];
    $transaksiJasa = (int) $kpis['transaksi_jasa'];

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

    <x-finance-summary :financials="$financials" :kpis="$kpis" />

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
                <table class="gfm-table gfm-table-stack">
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
                                <td data-label="Nomor Kontrak" class="whitespace-nowrap font-semibold tabular-nums text-ink">{{ $kontrak->nomor_kontrak }}</td>
                                <td data-label="Proyek &amp; Klien">
                                    <p class="max-w-[280px] font-medium text-ink" title="{{ $kontrak->transaksi?->nama_proyek ?: '-' }}">{{ $kontrak->transaksi?->nama_proyek ?: '-' }}</p>
                                    <p class="mt-0.5 max-w-[280px] text-xs text-muted" title="{{ $kontrak->transaksi?->klien?->nama_perusahaan ?: '-' }}">{{ $kontrak->transaksi?->klien?->nama_perusahaan ?: '-' }}</p>
                                </td>
                                <td data-label="Tanggal Pengajuan" class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $kontrak->tanggal_pengajuan?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td data-label="Nilai Kontrak" class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                    {{ $formatRupiah($kontrak->transaksi?->total_harga_jual ?? 0) }}
                                </td>
                                <td data-label="Aksi" class="whitespace-nowrap text-center">
                                    <x-button :href="route('direktur.kontrak.show', $kontrak)" variant="primary" size="sm">Tinjau</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <section aria-label="Visualisasi Pemantauan" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card title="Pemantauan Persetujuan" centered>
            <x-pie-chart
                :segments="$approvalPieSegments"
                :donut="true"
                :show-total="false"
                empty-message="Belum ada kontrak dalam proses persetujuan."
                aria-label="Diagram lingkaran distribusi persetujuan kontrak"
            />
            <div class="mt-3.5 flex items-center justify-between border-t border-border/70 pt-2.5 text-xs text-muted">
                <span>Kontrak Valid</span>
                <span class="font-semibold tabular-nums text-ink">{{ $kpis['kontrak_valid'] }}</span>
            </div>
        </x-card>

        <x-card title="Transaksi Pengadaan" centered>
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
                                <div class="h-full rounded-full bg-navy" style="width: {{ (int) round(($transaksiBarang / $transaksiTotal) * 100) }}%"></div>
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
                                <div class="h-full rounded-full bg-[#D97706]" style="width: {{ (int) round(($transaksiJasa / $transaksiTotal) * 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </x-card>
    </section>

    <section aria-label="Ringkasan Operasional" class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-border bg-border sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-cell label="Purchase Order" :value="$poTotal" :percent="$poDonePct" class="sm:col-span-2 lg:col-span-1">
            @if ($poDonePct !== null)
                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200" role="progressbar" aria-valuenow="{{ $poDonePct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase PO diterima">
                    <div class="h-full bg-navy" style="width: {{ $poDonePct }}%"></div>
                </div>
                <div class="mt-1.5 flex items-center justify-between">
                    <span>Terbit: <strong class="font-semibold tabular-nums text-ink">{{ $kpis['po_diterbitkan'] }}</strong></span>
                    <span>Terima: <strong class="font-semibold tabular-nums text-ink">{{ $kpis['po_diterima'] }}</strong></span>
                </div>
            @else
                <p>Belum ada PO</p>
            @endif
        </x-stat-cell>

        <x-stat-cell label="Penerimaan Barang" :value="$kpis['penerimaan_total']" icon="box">
            <div class="flex items-center justify-between gap-2">
                <span>Riwayat pemeriksaan</span>
                <a href="{{ route('penerimaan-barang.index') }}" class="text-xs font-semibold text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4">Lihat</a>
            </div>
        </x-stat-cell>

        <x-stat-cell label="Ketidaksesuaian" :value="$kpis['ketidaksesuaian_terbuka']" icon="alert" :highlight="$kpis['ketidaksesuaian_terbuka'] > 0">
            <div class="flex items-center justify-between gap-2">
                <span>Dalam pemantauan</span>
                <a href="{{ route('ketidaksesuaian.index') }}" class="text-xs font-semibold text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4">Lihat</a>
            </div>
        </x-stat-cell>

        <x-stat-cell label="PKS Ditandatangani" :value="$kpis['pks_ditandatangani']" icon="sign">
            <div class="flex items-center justify-between gap-2">
                <span>Dokumen aktif</span>
                <a href="{{ route('pks.index') }}" class="text-xs font-semibold text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4">Lihat</a>
            </div>
        </x-stat-cell>

        <x-stat-cell label="Penempatan SDM Aktif" :value="$kpis['penempatan_berlangsung']" icon="people">
            <div class="flex items-center justify-between gap-2">
                <span>Status berlangsung</span>
                <a href="{{ route('penempatan-sdm.index') }}" class="text-xs font-semibold text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4">Lihat</a>
            </div>
        </x-stat-cell>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <x-card title="Transaksi Pengadaan Terbaru" :padded="false">
            @if ($lists['recent_transactions']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Belum ada transaksi pengadaan" description="Transaksi yang dicatat oleh Staf Administrasi akan tampil di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table gfm-table-stack">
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
                                    <td data-label="Transaksi &amp; Proyek">
                                        <a href="{{ route('direktur.transaksi-pengadaan.show', $tx) }}" class="font-semibold tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                                            {{ $tx->nomor_transaksi }}
                                        </a>
                                        <p class="mt-0.5 max-w-[280px] text-xs text-muted" title="{{ $tx->nama_proyek }} ({{ ucfirst($tx->jenis_pengadaan) }})">{{ $tx->nama_proyek }} ({{ ucfirst($tx->jenis_pengadaan) }})</p>
                                    </td>
                                    <td data-label="Kontrak" class="whitespace-nowrap text-center">
                                        @if ($tx->kontrak)
                                            <x-status-badge :tone="$kontrakTone($tx->kontrak->status_kontrak)">
                                                {{ ucfirst($tx->kontrak->status_kontrak) }}
                                            </x-status-badge>
                                        @else
                                            <span class="text-xs text-muted">Belum diajukan</span>
                                        @endif
                                    </td>
                                    <td data-label="Nilai Jual" class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                        {{ $formatRupiah($tx->total_harga_jual) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <div class="flex flex-col gap-5 [&>section]:grow">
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
                        <table class="gfm-table gfm-table-stack">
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
                                        <td data-label="Invoice">
                                            <a href="{{ route('keuangan.invoice.show', $invoice) }}" class="font-semibold tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                                                {{ $invoice->nomor_invoice }}
                                            </a>
                                            <p class="mt-0.5 max-w-[280px] text-xs text-muted" title="{{ $invoice->kontrak?->transaksi?->nama_proyek ?: '-' }}">{{ $invoice->kontrak?->transaksi?->nama_proyek ?: '-' }}</p>
                                        </td>
                                        <td data-label="Status" class="whitespace-nowrap text-center">
                                            <x-status-badge :tone="$invTone">{{ $invLabel }}</x-status-badge>
                                        </td>
                                        <td data-label="Sisa Tagihan" class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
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
                        <table class="gfm-table gfm-table-stack">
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
                                        <td data-label="Barang &amp; PO">
                                            <p class="max-w-[280px] font-medium text-ink" title="{{ $detailPo?->nama_barang ?: '-' }}">{{ $detailPo?->nama_barang ?: '-' }}</p>
                                            <p class="mt-0.5 text-xs text-muted">{{ $po?->nomor_po ?: '-' }} &middot; {{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}</p>
                                        </td>
                                        <td data-label="Status" class="whitespace-nowrap text-center">
                                            <x-status-badge :tone="$dTone">{{ $dLabel }}</x-status-badge>
                                        </td>
                                        <td data-label="Aksi" class="whitespace-nowrap text-center">
                                            <x-button :href="route('ketidaksesuaian.show', $disc)" variant="secondary" size="sm">Detail</x-button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

    </div>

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
                <table class="gfm-table gfm-table-stack">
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
                                <td data-label="Tenaga Kerja &amp; Posisi">
                                    <p class="font-medium text-ink">{{ $placement->pks?->tenagaKerja?->nama ?: '-' }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $placement->posisi_pekerjaan }} &middot; {{ $placement->pks?->nomor_pks ?: '-' }}</p>
                                </td>
                                <td data-label="Lokasi" class="text-muted">{{ $placement->lokasi_proyek }}</td>
                                <td data-label="Aksi" class="whitespace-nowrap text-center">
                                    <x-button :href="route('penempatan-sdm.show', $placement)" variant="secondary" size="sm">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>
