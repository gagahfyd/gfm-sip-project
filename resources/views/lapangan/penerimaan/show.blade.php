@php
    $po = $penerimaan->purchaseOrder;
    $transaksi = $po?->transaksi;
    $isSesuai = $penerimaan->status_penerimaan === \App\Models\PenerimaanBarang::STATUS_SESUAI;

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

    $jenisTindakLanjutLabels = [
        'retur' => 'Retur',
        'penggantian_barang' => 'Penggantian Barang',
        'pengiriman_kekurangan' => 'Pengiriman Kekurangan',
        'lainnya' => 'Lainnya',
    ];

    $allDiscrepancies = $penerimaan->details->flatMap(
        fn ($detail) => $detail->ketidaksesuaian->map(fn ($disc) => ['detail' => $detail, 'disc' => $disc])
    );
@endphp

<x-app-layout :title="'Penerimaan '.$penerimaan->nomor_surat_jalan" :description="'Hasil pemeriksaan barang untuk PO '.($po?->nomor_po ?: '-')">
    <x-slot:actions>
        <x-button :href="route('penerimaan-barang.index')" variant="secondary">Daftar Penerimaan</x-button>
        @if ($po)
            <x-button :href="route('purchase-order.show', $po)" variant="secondary">Lihat PO</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Ringkasan Penerimaan Barang">
        <x-slot:actions>
            <x-status-badge :tone="$isSesuai ? 'success' : 'warning'">
                {{ $isSesuai ? 'Sesuai' : 'Terdapat Ketidaksesuaian' }}
            </x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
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
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ $po?->nomor_po ?: '-' }}</dd>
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

    @if ($allDiscrepancies->isNotEmpty())
        <x-card title="Ketidaksesuaian dan Status Tindak Lanjut" description="Status tindak lanjut dikelola oleh Staf Administrasi dan ditampilkan secara baca-saja untuk pemantauan lapangan." :padded="false">
            <div class="divide-y divide-border/70">
                @foreach ($allDiscrepancies as $entry)
                    @php
                        $detailPo = $entry['detail']->detailPurchaseOrder;
                        $disc = $entry['disc'];
                        [$discStatusLabel, $discStatusTone] = $statusKetidaksesuaianLabels[$disc->status] ?? [$disc->status, 'neutral'];
                    @endphp
                    <div class="space-y-3 px-4 py-3.5 sm:px-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-[13px] font-semibold text-ink">
                                    {{ $detailPo?->nama_barang ?: '-' }} - {{ $jenisKetidaksesuaianLabels[$disc->jenis_ketidaksesuaian] ?? $disc->jenis_ketidaksesuaian }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    Jumlah bermasalah: <span class="font-medium tabular-nums text-ink">{{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}</span>
                                    | Dicatat: {{ $disc->tanggal_catat?->format('d/m/Y') ?: '-' }}
                                </p>
                            </div>
                            <x-status-badge :tone="$discStatusTone">{{ $discStatusLabel }}</x-status-badge>
                        </div>

                        <p class="whitespace-pre-line text-[13px] text-ink">{{ $disc->deskripsi }}</p>

                        <div class="border-t border-border/80 pt-2.5">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Tindak Lanjut</p>
                            @if ($disc->tindakLanjut->isEmpty())
                                <p class="mt-1 text-xs text-muted">Belum ada catatan tindak lanjut dari Staf Administrasi.</p>
                            @else
                                <ul class="mt-2 space-y-2">
                                    @foreach ($disc->tindakLanjut as $followUp)
                                        @php
                                            $fuSelesai = $followUp->status === \App\Models\TindakLanjut::STATUS_SELESAI;
                                        @endphp
                                        <li class="rounded-lg border border-border bg-surface-subtle px-3 py-2 text-xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-semibold text-ink">
                                                    {{ $jenisTindakLanjutLabels[$followUp->jenis_tindak_lanjut] ?? $followUp->jenis_tindak_lanjut }}
                                                </span>
                                                <x-status-badge :tone="$fuSelesai ? 'success' : 'info'">
                                                    {{ $fuSelesai ? 'Selesai' : 'Dalam Proses' }}
                                                </x-status-badge>
                                            </div>
                                            <p class="mt-1 tabular-nums text-muted">Tanggal: {{ $followUp->tanggal_tindak_lanjut?->format('d/m/Y') ?: '-' }}</p>
                                            @if ($followUp->hasil_tindak_lanjut)
                                                <p class="mt-1 text-ink">Hasil: {{ $followUp->hasil_tindak_lanjut }}</p>
                                            @endif
                                            @if ($followUp->keterangan)
                                                <p class="mt-0.5 text-muted">Keterangan: {{ $followUp->keterangan }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    <p class="text-xs text-muted">Catatan penerimaan barang bersifat permanen dan tidak dapat diubah atau dihapus.</p>
</x-app-layout>
