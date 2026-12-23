@php
    $transaksi = $purchaseOrder->transaksi;
    $oldDetails = (array) old('details', []);

    $initialDetails = $purchaseOrder->details->values()->map(function ($detail, $idx) use ($oldDetails) {
        $old = $oldDetails[$idx] ?? [];
        $oldDiscs = isset($old['ketidaksesuaian']) && is_array($old['ketidaksesuaian'])
            ? array_values($old['ketidaksesuaian'])
            : [];

        return [
            'id_detail_po' => (int) $detail->id_detail_po,
            'nama_barang' => (string) $detail->nama_barang,
            'spesifikasi' => $detail->spesifikasi,
            'jumlah_pesan' => (int) $detail->jumlah_pesan,
            'satuan' => (string) $detail->satuan,
            'jumlah_diterima' => array_key_exists('jumlah_diterima', $old) ? (int) $old['jumlah_diterima'] : (int) $detail->jumlah_pesan,
            'kondisi_barang' => (string) ($old['kondisi_barang'] ?? 'Baik'),
            'hasil_pemeriksaan' => (string) ($old['hasil_pemeriksaan'] ?? 'sesuai'),
            'catatan' => (string) ($old['catatan'] ?? ''),
            'ketidaksesuaian' => array_map(fn ($d) => [
                'jenis_ketidaksesuaian' => (string) ($d['jenis_ketidaksesuaian'] ?? 'kurang_jumlah'),
                'jumlah_bermasalah' => (int) ($d['jumlah_bermasalah'] ?? 1),
                'deskripsi' => (string) ($d['deskripsi'] ?? ''),
            ], $oldDiscs),
        ];
    })->all();
@endphp

<x-app-layout title="Catat Penerimaan Barang" :description="'Pemeriksaan barang untuk PO '.$purchaseOrder->nomor_po.' - '.($purchaseOrder->vendor?->nama_vendor ?: '-')">
    <x-slot:actions>
        <x-button :href="route('purchase-order.show', $purchaseOrder)" variant="secondary">Kembali ke PO</x-button>
    </x-slot:actions>

    <x-validation-errors />

    <x-card title="Informasi Operasional PO">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PO</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ $purchaseOrder->nomor_po }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal PO</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $purchaseOrder->tanggal_po?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Vendor</dt>
                <dd class="mt-1 text-sm text-ink">{{ $purchaseOrder->vendor?->nama_vendor ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Proyek</dt>
                <dd class="mt-1 text-sm text-ink">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card
        title="Formulir Penerimaan & Pemeriksaan Barang"
        description="Seluruh detail barang pada PO dicatat dalam satu kali proses penerimaan (tanpa penerimaan parsial)."
    >
        <form
            method="POST"
            action="{{ route('lapangan.penerimaan.store', $purchaseOrder) }}"
            class="space-y-6"
            x-data="{
                details: @js($initialDetails),
                submitting: false,
                addDiscrepancy(idx) {
                    this.details[idx].ketidaksesuaian.push({
                        jenis_ketidaksesuaian: 'kurang_jumlah',
                        jumlah_bermasalah: 1,
                        deskripsi: ''
                    });
                },
                removeDiscrepancy(idx, dIdx) {
                    this.details[idx].ketidaksesuaian.splice(dIdx, 1);
                }
            }"
            x-on:submit="submitting = true"
        >
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Nomor Surat Jalan" name="nomor_surat_jalan" required hint="Maksimal 50 karakter.">
                    <input
                        id="nomor_surat_jalan"
                        name="nomor_surat_jalan"
                        type="text"
                        maxlength="50"
                        value="{{ old('nomor_surat_jalan') }}"
                        required
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Tanggal Penerimaan" name="tanggal_terima" required>
                    <input
                        id="tanggal_terima"
                        name="tanggal_terima"
                        type="date"
                        value="{{ old('tanggal_terima', now('Asia/Jakarta')->toDateString()) }}"
                        required
                        class="gfm-input tabular-nums"
                    >
                </x-form-field>
            </div>

            <x-form-field label="Catatan Pemeriksaan Umum" name="catatan_pemeriksaan" hint="Opsional. Ringkasan kondisi pengiriman secara keseluruhan.">
                <textarea
                    id="catatan_pemeriksaan"
                    name="catatan_pemeriksaan"
                    rows="2"
                    class="gfm-textarea"
                >{{ old('catatan_pemeriksaan') }}</textarea>
            </x-form-field>

            <div class="space-y-3.5">
                <h3 class="text-[13px] font-semibold text-ink">Pemeriksaan per Item Barang</h3>

                <template x-for="(item, idx) in details" :key="item.id_detail_po">
                    <div class="gfm-subpanel space-y-3.5">
                        <input type="hidden" :name="`details[${idx}][id_detail_po]`" :value="item.id_detail_po">

                        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[13px] font-semibold text-ink" x-text="item.nama_barang"></p>
                                <p class="text-xs text-muted" x-show="item.spesifikasi" x-text="item.spesifikasi"></p>
                            </div>
                            <p class="text-xs font-medium tabular-nums text-ink">
                                Pesanan: <span x-text="item.jumlah_pesan"></span> <span x-text="item.satuan"></span>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                            <div class="space-y-1">
                                <label :for="`jumlah_diterima_${idx}`" class="block text-xs font-medium text-ink">Jumlah Diterima *</label>
                                <input
                                    :id="`jumlah_diterima_${idx}`"
                                    :name="`details[${idx}][jumlah_diterima]`"
                                    type="number"
                                    min="0"
                                    :max="item.jumlah_pesan"
                                    step="1"
                                    required
                                    x-model.number="item.jumlah_diterima"
                                    class="gfm-input tabular-nums"
                                >
                            </div>

                            <div class="space-y-1">
                                <label :for="`kondisi_barang_${idx}`" class="block text-xs font-medium text-ink">Kondisi Barang *</label>
                                <input
                                    :id="`kondisi_barang_${idx}`"
                                    :name="`details[${idx}][kondisi_barang]`"
                                    type="text"
                                    maxlength="100"
                                    required
                                    x-model="item.kondisi_barang"
                                    class="gfm-input"
                                >
                            </div>

                            <div class="space-y-1">
                                <label :for="`hasil_pemeriksaan_${idx}`" class="block text-xs font-medium text-ink">Hasil Pemeriksaan *</label>
                                <select
                                    :id="`hasil_pemeriksaan_${idx}`"
                                    :name="`details[${idx}][hasil_pemeriksaan]`"
                                    required
                                    x-model="item.hasil_pemeriksaan"
                                    class="gfm-input"
                                >
                                    <option value="sesuai">Sesuai</option>
                                    <option value="tidak_sesuai">Tidak Sesuai</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label :for="`catatan_${idx}`" class="block text-xs font-medium text-muted">Catatan Item (Opsional)</label>
                            <input
                                :id="`catatan_${idx}`"
                                :name="`details[${idx}][catatan]`"
                                type="text"
                                x-model="item.catatan"
                                class="gfm-input"
                            >
                        </div>

                        <div class="space-y-3 border-t border-border pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-ink">Catatan Ketidaksesuaian</p>
                                <button
                                    type="button"
                                    x-on:click="addDiscrepancy(idx)"
                                    class="inline-flex min-h-8 items-center rounded-lg border border-gray-300 bg-surface px-2.5 py-1 text-xs font-medium text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                                >
                                    Tambah Ketidaksesuaian
                                </button>
                            </div>

                            <p class="text-xs text-muted" x-show="item.ketidaksesuaian.length === 0">
                                Wajib diisi bila jumlah diterima kurang dari pesanan (jenis Kurang Jumlah) atau hasil pemeriksaan Tidak Sesuai.
                            </p>

                            <template x-for="(disc, dIdx) in item.ketidaksesuaian" :key="dIdx">
                                <div class="space-y-3 rounded-lg border border-border bg-surface p-3.5">
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div class="space-y-1">
                                            <label :for="`disc_jenis_${idx}_${dIdx}`" class="block text-xs font-medium text-ink">Jenis *</label>
                                            <select
                                                :id="`disc_jenis_${idx}_${dIdx}`"
                                                :name="`details[${idx}][ketidaksesuaian][${dIdx}][jenis_ketidaksesuaian]`"
                                                required
                                                x-model="disc.jenis_ketidaksesuaian"
                                                class="gfm-input"
                                            >
                                                <option value="kurang_jumlah">Kurang Jumlah</option>
                                                <option value="rusak">Rusak</option>
                                                <option value="tidak_sesuai_spesifikasi">Tidak Sesuai Spesifikasi</option>
                                                <option value="lainnya">Lainnya</option>
                                            </select>
                                        </div>

                                        <div class="space-y-1">
                                            <label :for="`disc_qty_${idx}_${dIdx}`" class="block text-xs font-medium text-ink">Jumlah Bermasalah *</label>
                                            <input
                                                :id="`disc_qty_${idx}_${dIdx}`"
                                                :name="`details[${idx}][ketidaksesuaian][${dIdx}][jumlah_bermasalah]`"
                                                type="number"
                                                min="1"
                                                :max="item.jumlah_pesan"
                                                step="1"
                                                required
                                                x-model.number="disc.jumlah_bermasalah"
                                                class="gfm-input tabular-nums"
                                            >
                                        </div>

                                        <div class="flex items-end justify-end">
                                            <button
                                                type="button"
                                                x-on:click="removeDiscrepancy(idx, dIdx)"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-gray-300 bg-surface px-3 py-1.5 text-xs font-medium text-[#B91C1C] hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                                            >
                                                Hapus Baris
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <label :for="`disc_desc_${idx}_${dIdx}`" class="block text-xs font-medium text-ink">Deskripsi Masalah *</label>
                                        <textarea
                                            :id="`disc_desc_${idx}_${dIdx}`"
                                            :name="`details[${idx}][ketidaksesuaian][${dIdx}][deskripsi]`"
                                            rows="2"
                                            required
                                            x-model="disc.deskripsi"
                                            class="gfm-textarea"
                                        ></textarea>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-muted">Status penerimaan dihitung otomatis oleh sistem. Setelah disimpan, PO berubah menjadi Diterima dan catatan penerimaan bersifat permanen.</p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <x-button :href="route('purchase-order.show', $purchaseOrder)" variant="secondary">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Penerimaan</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </div>
        </form>
    </x-card>
</x-app-layout>
