@php
    $kpis = $dashboard['kpis'];
    $lists = $dashboard['lists'];

    $penerimaanTotal = (int) $kpis['penerimaan_total'];
    $penerimaanSesuai = (int) $kpis['penerimaan_sesuai'];
    $penerimaanTidakSesuai = (int) $kpis['penerimaan_ketidaksesuaian'];

    $receiptDonutSegments = [
        ['label' => 'Sesuai', 'value' => $penerimaanSesuai, 'color' => '#0F172A'],
        ['label' => 'Terdapat Ketidaksesuaian', 'value' => $penerimaanTidakSesuai, 'color' => '#D97706'],
    ];

    $poPerluDiterima = (int) $kpis['po_perlu_diterima'];
    $poSudahDiterima = (int) $kpis['po_sudah_diterima'];
    $poTotal = $poPerluDiterima + $poSudahDiterima;

    $discTerbuka = (int) $kpis['ketidaksesuaian_terbuka'];
    $discSelesai = (int) $kpis['ketidaksesuaian_selesai'];
    $discTotal = $discTerbuka + $discSelesai;

    $discStatusMap = [
        'belum_ditindaklanjuti' => ['Belum Ditindaklanjuti', 'warning'],
        'dalam_proses' => ['Dalam Proses', 'info'],
        'selesai' => ['Selesai', 'success'],
    ];

    $jenisDiscLabels = [
        'rusak' => 'Rusak',
        'kurang_jumlah' => 'Kurang Jumlah',
        'tidak_sesuai_spesifikasi' => 'Tidak Sesuai Spesifikasi',
        'lainnya' => 'Lainnya',
    ];
@endphp

<x-app-layout title="Dashboard Lapangan">
    <x-slot:actions>
        <x-button :href="route('purchase-order.index')" variant="secondary">Daftar PO</x-button>
        <x-button :href="route('penerimaan-barang.index')" variant="primary">Penerimaan Barang</x-button>
    </x-slot:actions>

    <section aria-label="Ringkasan Penerimaan Lapangan" class="flex flex-col gap-5 rounded-lg border border-border bg-surface p-5 sm:flex-row sm:items-center sm:gap-8">
        <div class="shrink-0">
            <h2 class="text-sm font-semibold text-ink">PO Perlu Diterima</h2>
            <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums text-ink sm:text-3xl">{{ $poPerluDiterima }}</p>
            <p class="mt-1 text-xs text-muted">
                <span class="font-semibold tabular-nums text-ink">{{ $poSudahDiterima }}</span> sudah diterima dari
                <span class="font-semibold tabular-nums text-ink">{{ $poTotal }}</span> PO
            </p>
        </div>

        <div class="min-w-0 flex-1">
            @if ($poTotal === 0)
                <p class="text-xs text-muted">Belum ada Purchase Order.</p>
            @else
                <x-split-bar
                    :left="$poSudahDiterima"
                    :right="$poPerluDiterima"
                    left-label="Sudah Diterima"
                    right-label="Perlu Diterima"
                    aria-label="Status PO: {{ $poSudahDiterima }} sudah diterima, {{ $poPerluDiterima }} perlu diterima"
                />
            @endif
        </div>

        <span class="hidden h-14 w-14 shrink-0 place-items-center rounded-lg bg-accent text-navy sm:grid" aria-hidden="true">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2 3 7v10l9 5 9-5V7z" />
                <path d="m3 7 9 5 9-5M12 12v10" />
            </svg>
        </span>
    </section>

    <x-card title="Purchase Order Perlu Diterima" :padded="false">
        <x-slot:actions>
            <x-button :href="route('purchase-order.index')" variant="secondary" size="sm">Lihat Semua</x-button>
        </x-slot:actions>

        @if ($lists['pending_purchase_orders']->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state title="Tidak ada PO menunggu penerimaan" description="Seluruh Purchase Order yang diterbitkan saat ini sudah dicatat penerimaannya." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table gfm-table-stack">
                    <thead>
                        <tr>
                            <th scope="col">Nomor PO</th>
                            <th scope="col">Vendor</th>
                            <th scope="col">Proyek</th>
                            <th scope="col" class="text-center">Jumlah Item</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lists['pending_purchase_orders'] as $po)
                            <tr>
                                <td data-label="Nomor PO" class="whitespace-nowrap">
                                    <p class="font-semibold tabular-nums text-ink">{{ $po->nomor_po }}</p>
                                    <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $po->tanggal_po?->format('d/m/Y') ?: '-' }}</p>
                                </td>
                                <td data-label="Vendor" class="text-ink">
                                    <span class="block max-w-[280px]" title="{{ $po->vendor?->nama_vendor ?: '-' }}">{{ $po->vendor?->nama_vendor ?: '-' }}</span>
                                </td>
                                <td data-label="Proyek" class="text-muted">
                                    <span class="block max-w-[280px]" title="{{ $po->transaksi?->nama_proyek ?: '-' }}">{{ $po->transaksi?->nama_proyek ?: '-' }}</span>
                                </td>
                                <td data-label="Jumlah Item" class="whitespace-nowrap text-center tabular-nums text-ink">{{ $po->details->count() }}</td>
                                <td data-label="Aksi" class="whitespace-nowrap text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <x-button :href="route('purchase-order.show', $po)" variant="secondary" size="sm">Detail</x-button>
                                        <x-button :href="route('lapangan.penerimaan.create', $po)" variant="primary" size="sm">Catat Penerimaan</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <section aria-label="Visualisasi Penerimaan Lapangan" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-card title="Proporsi Hasil Penerimaan" centered>
            <x-pie-chart
                :segments="$receiptDonutSegments"
                :donut="true"
                center-label="penerimaan"
                empty-message="Belum ada data pemeriksaan penerimaan barang."
                aria-label="Diagram proporsi penerimaan sesuai dan tidak sesuai"
            />
        </x-card>

        <x-card title="Status Ketidaksesuaian" centered>
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs text-muted">Terbuka</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums {{ $discTerbuka > 0 ? 'text-amber-800' : 'text-ink' }}">
                        {{ $discTerbuka }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-muted">Selesai</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-ink">{{ $discSelesai }}</p>
                </div>
            </div>

            <div class="mt-4 border-t border-border/70 pt-4">
                @if ($discTotal === 0)
                    <p class="text-xs text-muted">Tidak ada catatan ketidaksesuaian.</p>
                @else
                    <x-split-bar
                        :left="$discSelesai"
                        :right="$discTerbuka"
                        left-label="Selesai"
                        right-label="Terbuka"
                        aria-label="Status ketidaksesuaian: {{ $discSelesai }} selesai, {{ $discTerbuka }} terbuka"
                    />
                @endif
            </div>
        </x-card>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <x-card title="Penerimaan Barang Terbaru" :padded="false">
            <x-slot:actions>
                <x-button :href="route('penerimaan-barang.index')" variant="secondary" size="sm">Lihat Semua</x-button>
            </x-slot:actions>

            @if ($lists['recent_receipts']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Belum ada penerimaan barang" description="Riwayat penerimaan yang telah dicatat akan muncul di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table gfm-table-stack">
                        <thead>
                            <tr>
                                <th scope="col">Surat Jalan &amp; PO</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['recent_receipts'] as $receipt)
                                @php
                                    $isSesuai = $receipt->status_penerimaan === \App\Models\PenerimaanBarang::STATUS_SESUAI;
                                @endphp
                                <tr>
                                    <td data-label="Surat Jalan &amp; PO">
                                        <p class="font-semibold tabular-nums text-ink">{{ $receipt->nomor_surat_jalan }}</p>
                                        <p class="mt-0.5 text-xs text-muted">
                                            {{ $receipt->purchaseOrder?->nomor_po ?: '-' }} &middot; {{ $receipt->tanggal_terima?->format('d/m/Y') ?: '-' }}
                                        </p>
                                    </td>
                                    <td data-label="Status" class="whitespace-nowrap text-center">
                                        <x-status-badge :tone="$isSesuai ? 'success' : 'warning'">
                                            {{ $isSesuai ? 'Sesuai' : 'Terdapat Ketidaksesuaian' }}
                                        </x-status-badge>
                                    </td>
                                    <td data-label="Aksi" class="whitespace-nowrap text-center">
                                        <x-button :href="route('penerimaan-barang.show', $receipt)" variant="secondary" size="sm">Detail</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Ketidaksesuaian Terbaru" :padded="false">
            @if ($lists['recent_discrepancies']->isEmpty())
                <div class="p-4 sm:p-5">
                    <x-empty-state title="Tidak ada catatan ketidaksesuaian" description="Catatan ketidaksesuaian dari pemeriksaan barang akan muncul di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="gfm-table gfm-table-stack">
                        <thead>
                            <tr>
                                <th scope="col">Barang &amp; Masalah</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lists['recent_discrepancies'] as $disc)
                                @php
                                    [$dLabel, $dTone] = $discStatusMap[$disc->status] ?? [$disc->status, 'neutral'];
                                    $detailPo = $disc->detailPenerimaan?->detailPurchaseOrder;
                                    $penerimaan = $disc->detailPenerimaan?->penerimaanBarang;
                                    $followUpCount = $disc->tindakLanjut->count();
                                    $doneFollowUps = $disc->tindakLanjut->where('status', \App\Models\TindakLanjut::STATUS_SELESAI)->count();
                                @endphp
                                <tr>
                                    <td data-label="Barang &amp; Masalah">
                                        @if ($penerimaan)
                                            <a href="{{ route('penerimaan-barang.show', $penerimaan) }}" class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                                                {{ $detailPo?->nama_barang ?: '-' }}
                                            </a>
                                        @else
                                            <p class="font-medium text-ink">{{ $detailPo?->nama_barang ?: '-' }}</p>
                                        @endif
                                        <p class="mt-0.5 text-xs text-muted">
                                            {{ $jenisDiscLabels[$disc->jenis_ketidaksesuaian] ?? $disc->jenis_ketidaksesuaian }}
                                            ({{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }})
                                        </p>
                                    </td>
                                    <td data-label="Status" class="whitespace-nowrap text-center">
                                        <x-status-badge :tone="$dTone">{{ $dLabel }}</x-status-badge>
                                    </td>
                                    <td data-label="Tindak Lanjut" class="whitespace-nowrap text-center text-xs tabular-nums text-muted">
                                        @if ($followUpCount > 0)
                                            {{ $doneFollowUps }}/{{ $followUpCount }} selesai
                                        @else
                                            Belum ada
                                        @endif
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
