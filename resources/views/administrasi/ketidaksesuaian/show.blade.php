@php
    $isDirector = (bool) ($isDirector ?? false);
    $detail = $discrepancy->detailPenerimaan;
    $detailPo = $detail?->detailPurchaseOrder;
    $penerimaan = $detail?->penerimaanBarang;
    $po = $penerimaan?->purchaseOrder;
    $transaksi = $po?->transaksi;
    $followUps = $discrepancy->tindakLanjut;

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

    [$statusLabel, $statusTone] = $statusKetidaksesuaianLabels[$discrepancy->status] ?? [$discrepancy->status, 'neutral'];
    $isResolved = $discrepancy->status === \App\Models\Ketidaksesuaian::STATUS_SELESAI;
    $hasFollowUps = $followUps->isNotEmpty();
    $allFollowUpsCompleted = $hasFollowUps && $followUps->every(
        fn ($fu): bool => $fu->status === \App\Models\TindakLanjut::STATUS_SELESAI
    );
    $canComplete = ! $isDirector && ! $isResolved && $allFollowUpsCompleted;
@endphp

<x-app-layout
    :title="'Ketidaksesuaian #'.$discrepancy->id_ketidaksesuaian"
    :description="($detailPo?->nama_barang ?: 'Barang').' pada PO '.($po?->nomor_po ?: '-')"
>
    <x-slot:actions>
        <x-button :href="route('ketidaksesuaian.index')" variant="secondary">Daftar Ketidaksesuaian</x-button>
        @if ($penerimaan)
            <x-button :href="route('penerimaan-barang.show', $penerimaan)" variant="secondary">Lihat Penerimaan</x-button>
        @endif
        @if ($po)
            <x-button :href="route('purchase-order.show', $po)" variant="secondary">Lihat PO</x-button>
        @endif
    </x-slot:actions>

    <x-validation-errors title="Tindakan tidak dapat diproses:" />

    <x-card title="Ringkasan Ketidaksesuaian">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                <span class="font-mono text-[11px] text-muted">{{ $discrepancy->status }}</span>
            </div>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Barang</dt>
                <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $detailPo?->nama_barang ?: '-' }}</dd>
                @if ($detailPo?->spesifikasi)
                    <dd class="mt-0.5 text-xs text-muted">{{ $detailPo->spesifikasi }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Jenis Ketidaksesuaian</dt>
                <dd class="mt-0.5 text-[13px] font-medium text-ink">
                    {{ $jenisKetidaksesuaianLabels[$discrepancy->jenis_ketidaksesuaian] ?? $discrepancy->jenis_ketidaksesuaian }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Jumlah Bermasalah</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">
                    {{ $discrepancy->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}
                </dd>
                <dd class="mt-0.5 text-xs tabular-nums text-muted">
                    Diterima {{ $detail?->jumlah_diterima ?? '-' }} dari {{ $detailPo?->jumlah_pesan ?? '-' }} {{ $detailPo?->satuan ?: '' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Harga Beli Satuan</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">
                    Rp{{ number_format((float) ($detailPo?->harga_beli ?? 0), 2, ',', '.') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PO</dt>
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ $po?->nomor_po ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Surat Jalan</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $penerimaan?->nomor_surat_jalan ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Vendor</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $po?->vendor?->nama_vendor ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Catat &amp; Petugas</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $discrepancy->tanggal_catat?->format('d/m/Y') ?: '-' }}</dd>
                <dd class="mt-0.5 text-xs text-muted">{{ $discrepancy->pengguna?->nama ?: '-' }}</dd>
            </div>
        </dl>

        <div class="mt-4 border-t border-border/80 pt-3.5">
            <p class="text-xs font-medium text-muted">Deskripsi Ketidaksesuaian</p>
            <p class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $discrepancy->deskripsi }}</p>
            @if ($transaksi?->nama_proyek)
                <p class="mt-1.5 text-xs text-muted">Proyek: {{ $transaksi->nama_proyek }}</p>
            @endif
        </div>
    </x-card>

    <x-card
        title="Riwayat Tindak Lanjut"
        :description="$isDirector
            ? 'Seluruh catatan tindak lanjut yang telah dilakukan oleh Admin (mode baca saja).'
            : 'Satu ketidaksesuaian dapat memiliki beberapa tindak lanjut. Status tindak lanjut hanya bergerak satu arah dari dalam_proses ke selesai.'"
        :padded="$followUps->isEmpty()"
    >
        @if ($followUps->isEmpty())
            <p class="text-[13px] text-muted">Belum ada catatan tindak lanjut untuk ketidaksesuaian ini.</p>
        @else
            <div class="divide-y divide-border/70">
                @foreach ($followUps as $fu)
                    @php
                        $fuDone = $fu->status === \App\Models\TindakLanjut::STATUS_SELESAI;
                    @endphp
                    <div class="px-4 py-3.5 sm:px-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[13px] font-semibold text-ink">
                                        {{ $jenisTindakLanjutLabels[$fu->jenis_tindak_lanjut] ?? $fu->jenis_tindak_lanjut }}
                                    </p>
                                    <x-status-badge :tone="$fuDone ? 'success' : 'info'">
                                        {{ $fuDone ? 'Selesai' : 'Dalam Proses' }}
                                    </x-status-badge>
                                    <span class="font-mono text-[11px] text-muted">{{ $fu->status }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">
                                    Tanggal: <span class="tabular-nums text-ink">{{ $fu->tanggal_tindak_lanjut?->format('d/m/Y') ?: '-' }}</span>
                                    &middot; Dicatat oleh: <span class="text-ink">{{ $fu->pengguna?->nama ?: '-' }}</span>
                                </p>
                            </div>
                        </div>

                        <dl class="mt-2.5 grid grid-cols-1 gap-x-6 gap-y-2.5 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium text-muted">Hasil Tindak Lanjut</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $fu->hasil_tindak_lanjut ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-muted">Keterangan</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $fu->keterangan ?: '-' }}</dd>
                            </div>
                        </dl>

                        @if (! $isDirector && ! $fuDone)
                            <form
                                method="POST"
                                action="{{ route('administrasi.tindak-lanjut.update-status', $fu) }}"
                                class="gfm-subpanel mt-3.5"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ \App\Models\TindakLanjut::STATUS_SELESAI }}">

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="space-y-1">
                                        <label for="hasil_{{ $fu->id_tindak_lanjut }}" class="block text-xs font-medium text-muted">
                                            Hasil Tindak Lanjut (opsional)
                                        </label>
                                        <input
                                            id="hasil_{{ $fu->id_tindak_lanjut }}"
                                            type="text"
                                            name="hasil_tindak_lanjut"
                                            value="{{ $fu->hasil_tindak_lanjut }}"
                                            placeholder="Ringkasan hasil penyelesaian..."
                                            class="gfm-input"
                                        >
                                    </div>
                                    <div class="space-y-1">
                                        <label for="ket_{{ $fu->id_tindak_lanjut }}" class="block text-xs font-medium text-muted">
                                            Keterangan (opsional)
                                        </label>
                                        <input
                                            id="ket_{{ $fu->id_tindak_lanjut }}"
                                            type="text"
                                            name="keterangan"
                                            value="{{ $fu->keterangan }}"
                                            placeholder="Catatan tambahan..."
                                            class="gfm-input"
                                        >
                                    </div>
                                </div>

                                <div class="mt-3 flex justify-end">
                                    <x-button type="submit" variant="primary" size="sm">Tandai Tindak Lanjut Selesai</x-button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    @if ($isDirector)
        <x-card>
            <p class="text-xs text-muted">
                Mode baca saja: Direktur dapat memantau detail ketidaksesuaian dan riwayat tindak lanjut tanpa membuat, mengubah, atau menyelesaikan tindak lanjut.
            </p>
        </x-card>
    @elseif ($isResolved)
        <x-card>
            <p class="text-[13px] font-medium text-emerald-800">
                Ketidaksesuaian ini telah berstatus Selesai (<span class="font-mono text-xs">selesai</span>) dan tidak dapat ditambah tindak lanjut baru.
            </p>
        </x-card>
    @else
        <x-card
            title="Catat Tindak Lanjut Baru"
            description="Menambahkan tindak lanjut baru akan mengubah status ketidaksesuaian menjadi dalam_proses."
        >
            <form method="POST" action="{{ route('administrasi.tindak-lanjut.store', $discrepancy) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form-field label="Jenis Tindak Lanjut" name="jenis_tindak_lanjut" :required="true">
                        <select
                            id="jenis_tindak_lanjut"
                            name="jenis_tindak_lanjut"
                            required
                            class="gfm-input"
                        >
                            @foreach ($jenisTindakLanjutLabels as $value => $label)
                                <option value="{{ $value }}" @selected(old('jenis_tindak_lanjut') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-form-field label="Tanggal Tindak Lanjut" name="tanggal_tindak_lanjut" :required="true">
                        <input
                            id="tanggal_tindak_lanjut"
                            type="date"
                            name="tanggal_tindak_lanjut"
                            value="{{ old('tanggal_tindak_lanjut', now()->toDateString()) }}"
                            required
                            class="gfm-input tabular-nums"
                        >
                    </x-form-field>

                    <x-form-field label="Hasil Tindak Lanjut (opsional)" name="hasil_tindak_lanjut">
                        <textarea
                            id="hasil_tindak_lanjut"
                            name="hasil_tindak_lanjut"
                            rows="2"
                            placeholder="Catatan hasil koordinasi dengan vendor..."
                            class="gfm-textarea"
                        >{{ old('hasil_tindak_lanjut') }}</textarea>
                    </x-form-field>

                    <x-form-field label="Keterangan (opsional)" name="keterangan">
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="2"
                            placeholder="Informasi pendukung tindak lanjut..."
                            class="gfm-textarea"
                        >{{ old('keterangan') }}</textarea>
                    </x-form-field>
                </div>

                <div class="gfm-form-footer">
                    <x-button type="submit" variant="primary">Simpan Tindak Lanjut</x-button>
                </div>
            </form>
        </x-card>

        <x-card
            title="Penyelesaian Ketidaksesuaian"
            description="Ketidaksesuaian hanya dapat diselesaikan secara eksplisit oleh Admin setelah minimal satu tindak lanjut tercatat dan seluruh tindak lanjut berstatus selesai."
        >
            @if ($canComplete)
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[13px] text-ink">
                        Seluruh {{ $followUps->count() }} catatan tindak lanjut sudah berstatus Selesai. Anda dapat menutup ketidaksesuaian ini.
                    </p>
                    <form method="POST" action="{{ route('administrasi.ketidaksesuaian.selesai', $discrepancy) }}">
                        @csrf
                        @method('PATCH')
                        <x-button type="submit" variant="primary">Selesaikan Ketidaksesuaian</x-button>
                    </form>
                </div>
            @elseif (! $hasFollowUps)
                <p class="text-[13px] text-muted">
                    Belum dapat diselesaikan: catat minimal satu tindak lanjut terlebih dahulu.
                </p>
            @else
                <p class="text-[13px] text-muted">
                    Belum dapat diselesaikan: masih terdapat tindak lanjut yang berstatus Dalam Proses (<span class="font-mono text-xs">dalam_proses</span>).
                </p>
            @endif
        </x-card>
    @endif
</x-app-layout>
