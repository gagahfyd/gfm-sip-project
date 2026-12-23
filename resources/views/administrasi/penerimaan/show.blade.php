@php
    $isDirector = (bool) ($isDirector ?? false);
    $po = $penerimaan->purchaseOrder;
    $transaksi = $po?->transaksi;
    $isSesuai = $penerimaan->status_penerimaan === \App\Models\PenerimaanBarang::STATUS_SESUAI;
    $transaksiRoute = $isDirector ? 'direktur.transaksi-pengadaan.show' : 'administrasi.transaksi-pengadaan.show';

    $jenisKetidaksesuaianLabels = [
        'rusak' => 'Rusak',
        'kurang_jumlah' => 'Kurang Jumlah',
        'tidak_sesuai_spesifikasi' => 'Tidak Sesuai Spesifikasi',
        'lainnya' => 'Lainnya',
    ];

    $statusKetidaksesuaianLabels = [
        'belum_ditindaklanjuti' => ['Belum Ditindaklanjuti', 'warning'],
        'dalam_proses' => ['Dalam Proses', 'info'],
        'selesai' => ['Selesai', 'success'],
    ];

    $totalNilaiPo = $penerimaan->details->reduce(
        fn (float $carry, $detail): float => $carry + (float) ($detail->detailPurchaseOrder?->subtotal() ?? 0),
        0.0
    );

    $allDiscrepancies = $penerimaan->details->flatMap(
        fn ($detail) => $detail->ketidaksesuaian->map(fn ($disc) => ['detail' => $detail, 'disc' => $disc])
    );
@endphp

<x-app-layout
    :title="'Penerimaan '.$penerimaan->nomor_surat_jalan"
    :description="'Hasil pemeriksaan barang untuk PO '.($po?->nomor_po ?: '-')"
>
    <x-slot:actions>
        <x-button :href="route('penerimaan-barang.index')" variant="secondary">Daftar Penerimaan</x-button>
        @if ($po)
            <x-button :href="route('purchase-order.show', $po)" variant="secondary">Lihat PO</x-button>
        @endif
        @if ($transaksi && Route::has($transaksiRoute))
            <x-button :href="route($transaksiRoute, $transaksi)" variant="secondary">Lihat Transaksi</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Ringkasan Penerimaan Barang">
        <x-slot:actions>
            <x-status-badge :tone="$isSesuai ? 'success' : 'warning'">
                {{ $isSesuai ? 'Sesuai' : 'Terdapat Ketidaksesuaian' }}
            </x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Surat Jalan</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $penerimaan->nomor_surat_jalan }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Terima</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $penerimaan->tanggal_terima?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PO</dt>
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">
                    @if ($po)
                        <a
                            href="{{ route('purchase-order.show', $po) }}"
                            class="text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]"
                        >
                            {{ $po->nomor_po }}
                        </a>
                    @else
                        -
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Nilai PO</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp{{ number_format($totalNilaiPo, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Vendor</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $po?->vendor?->nama_vendor ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Proyek</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Klien</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->klien?->nama_perusahaan ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Petugas Penerima</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $penerimaan->pengguna?->nama ?: '-' }}</dd>
            </div>
        </dl>

        @if ($penerimaan->catatan_pemeriksaan)
            <div class="mt-4 border-t border-border/80 pt-3.5">
                <p class="text-xs font-medium text-muted">Catatan Pemeriksaan</p>
                <p class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $penerimaan->catatan_pemeriksaan }}</p>
            </div>
        @endif
    </x-card>

    <x-card title="Rincian Pemeriksaan Barang" :padded="false">
        <div class="overflow-x-auto">
            <table class="gfm-table">
                <thead>
                    <tr>
                        <th scope="col">Barang &amp; Spesifikasi</th>
                        <th scope="col" class="text-center">Pesanan</th>
                        <th scope="col" class="text-center">Diterima</th>
                        <th scope="col">Harga Beli</th>
                        <th scope="col">Subtotal PO</th>
                        <th scope="col">Kondisi</th>
                        <th scope="col" class="text-center">Hasil</th>
                        <th scope="col">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penerimaan->details as $detail)
                        @php
                            $detailPo = $detail->detailPurchaseOrder;
                            $detailSesuai = $detail->hasil_pemeriksaan === \App\Models\DetailPenerimaan::HASIL_SESUAI;
                        @endphp
                        <tr class="align-top">
                            <td>
                                <p class="font-medium text-ink">{{ $detailPo?->nama_barang ?: '-' }}</p>
                                @if ($detailPo?->spesifikasi)
                                    <p class="mt-0.5 text-xs text-muted">{{ $detailPo->spesifikasi }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                {{ $detailPo?->jumlah_pesan ?? '-' }} {{ $detailPo?->satuan ?: '' }}
                            </td>
                            <td class="whitespace-nowrap text-center font-medium tabular-nums text-ink">
                                {{ $detail->jumlah_diterima }} {{ $detailPo?->satuan ?: '' }}
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">
                                Rp{{ number_format((float) ($detailPo?->harga_beli ?? 0), 2, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                Rp{{ number_format((float) ($detailPo?->subtotal() ?? 0), 2, ',', '.') }}
                            </td>
                            <td class="text-ink">{{ $detail->kondisi_barang }}</td>
                            <td class="whitespace-nowrap text-center">
                                <x-status-badge :tone="$detailSesuai ? 'success' : 'warning'">
                                    {{ $detailSesuai ? 'Sesuai' : 'Tidak Sesuai' }}
                                </x-status-badge>
                            </td>
                            <td class="text-muted">{{ $detail->catatan ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card
        title="Catatan Ketidaksesuaian"
        :description="$isDirector
            ? 'Ringkasan ketidaksesuaian yang tercatat pada penerimaan ini (mode baca saja).'
            : 'Pilih ketidaksesuaian untuk mengelola catatan tindak lanjut dan penyelesaian.'"
        :padded="$allDiscrepancies->isEmpty()"
    >
        @if ($allDiscrepancies->isEmpty())
            <p class="text-[13px] text-muted">Tidak ada ketidaksesuaian yang tercatat pada penerimaan barang ini.</p>
        @else
            <div class="divide-y divide-border/70">
                @foreach ($allDiscrepancies as $entry)
                    @php
                        $detail = $entry['detail'];
                        $disc = $entry['disc'];
                        $detailPo = $detail->detailPurchaseOrder;
                        [$discStatusLabel, $discStatusTone] = $statusKetidaksesuaianLabels[$disc->status] ?? [$disc->status, 'neutral'];
                    @endphp
                    <div class="flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-start sm:justify-between sm:px-5">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-[13px] font-semibold text-ink">{{ $detailPo?->nama_barang ?: '-' }}</p>
                                <x-status-badge :tone="$discStatusTone">{{ $discStatusLabel }}</x-status-badge>
                                <span class="font-mono text-[11px] text-muted">{{ $disc->status }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-muted">
                                Jenis: <span class="font-medium text-ink">{{ $jenisKetidaksesuaianLabels[$disc->jenis_ketidaksesuaian] ?? $disc->jenis_ketidaksesuaian }}</span>
                                &middot; Bermasalah: <span class="font-medium tabular-nums text-ink">{{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}</span>
                                &middot; Tindak Lanjut: <span class="font-medium tabular-nums text-ink">{{ $disc->tindakLanjut->count() }}</span>
                            </p>
                            <p class="mt-1.5 text-[13px] text-ink">{{ $disc->deskripsi }}</p>
                        </div>

                        <div class="shrink-0">
                            <x-button
                                :href="route('ketidaksesuaian.show', $disc)"
                                :variant="$isDirector ? 'secondary' : 'primary'"
                                size="sm"
                            >
                                {{ $isDirector ? 'Lihat Detail' : 'Kelola Tindak Lanjut' }}
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
</x-app-layout>
