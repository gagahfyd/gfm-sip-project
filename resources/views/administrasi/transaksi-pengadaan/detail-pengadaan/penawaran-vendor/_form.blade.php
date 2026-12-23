@php
    $vendorOptions = $vendorList->map(fn ($v) => [
        'id_vendor' => (string) $v->id_vendor,
        'nama_vendor' => (string) $v->nama_vendor,
    ])->values()->all();
@endphp

<div
    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
    x-data="{
        vendorOptions: @js($vendorOptions),
        selectedVendor: @js((string) old('id_vendor', $penawaran->id_vendor)),
        showQuickVendor: false,
        savingVendor: false,
        vendorError: '',
        vendorSuccess: '',
        quickVendor: { nama_vendor: '', alamat: '', nama_kontak: '', nomor_telepon: '', email: '' },
        async createVendorQuick() {
            this.vendorError = '';
            this.vendorSuccess = '';
            this.savingVendor = true;
            try {
                const res = await fetch('{{ route('administrasi.vendor.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify(this.quickVendor),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.vendorError = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Gagal menambah vendor.');
                    return;
                }
                const id = String(data.id_vendor);
                this.vendorOptions.push({ id_vendor: id, nama_vendor: data.nama_vendor });
                this.$nextTick(() => { this.selectedVendor = id; });
                this.vendorSuccess = `Vendor ${data.nama_vendor} berhasil ditambahkan dan dipilih.`;
                this.quickVendor = { nama_vendor: '', alamat: '', nama_kontak: '', nomor_telepon: '', email: '' };
                this.showQuickVendor = false;
            } catch (e) {
                this.vendorError = 'Terjadi kesalahan jaringan saat menyimpan vendor.';
            } finally {
                this.savingVendor = false;
            }
        },
    }"
>
    <x-form-field label="Vendor" name="id_vendor" :required="true">
        <select
            id="id_vendor"
            name="id_vendor"
            required
            x-model="selectedVendor"
            class="gfm-input"
        >
            <option value="">Pilih vendor</option>
            <template x-for="v in vendorOptions" :key="v.id_vendor">
                <option :value="v.id_vendor" :selected="selectedVendor === v.id_vendor" x-text="v.nama_vendor"></option>
            </template>
        </select>

        <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
            <span>Vendor belum terdaftar?</span>
            <button
                type="button"
                x-on:click="showQuickVendor = !showQuickVendor; vendorError = ''"
                class="rounded-sm font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                + Tambah Vendor Baru
            </button>
        </div>

        <template x-if="vendorSuccess">
            <p role="status" class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800" x-text="vendorSuccess"></p>
        </template>
    </x-form-field>

    <x-form-field label="Tanggal Penawaran" name="tanggal_penawaran" :required="true">
        <input
            id="tanggal_penawaran"
            name="tanggal_penawaran"
            type="date"
            required
            value="{{ old('tanggal_penawaran', optional($penawaran->tanggal_penawaran)->format('Y-m-d') ?? now()->toDateString()) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <div x-show="showQuickVendor" x-cloak class="gfm-subpanel space-y-3 sm:col-span-2">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold text-ink">Tambah Vendor Baru</p>
            <button type="button" x-on:click="showQuickVendor = false" class="text-xs text-muted hover:text-ink">Tutup</button>
        </div>
        <template x-if="vendorError">
            <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs text-[#B91C1C]" x-text="vendorError"></p>
        </template>
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <input type="text" x-model="quickVendor.nama_vendor" maxlength="150" placeholder="Nama Vendor *" class="gfm-input">
            <input type="text" x-model="quickVendor.alamat" placeholder="Alamat Vendor *" class="gfm-input">
            <input type="text" x-model="quickVendor.nama_kontak" maxlength="100" placeholder="Nama Kontak (Opsional)" class="gfm-input">
            <input type="text" x-model="quickVendor.nomor_telepon" maxlength="20" placeholder="No. Telepon (Opsional)" class="gfm-input tabular-nums">
            <input type="email" x-model="quickVendor.email" maxlength="100" placeholder="Email (Opsional)" class="gfm-input sm:col-span-2">
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" x-on:click="showQuickVendor = false" class="inline-flex min-h-8 items-center rounded-lg border border-gray-300 bg-surface px-3 py-1 text-xs font-medium text-ink hover:bg-gray-50">Batal</button>
            <button type="button" x-on:click="createVendorQuick()" x-bind:disabled="savingVendor" class="inline-flex min-h-8 items-center rounded-lg bg-navy px-3 py-1 text-xs font-semibold text-white hover:bg-[#1E293B] disabled:opacity-50">
                <span x-show="!savingVendor">Simpan &amp; Pilih Vendor</span>
                <span x-show="savingVendor" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </div>

    <x-form-field label="Harga Penawaran per Satuan (Rp)" name="harga_penawaran" :required="true" hint="Masukkan harga satuan, bukan total. Gunakan koma untuk desimal (maksimal 2 angka).">
        <x-rupiah-input
            name="harga_penawaran"
            :value="old('harga_penawaran', $penawaran->harga_penawaran)"
            :required="true"
        />
    </x-form-field>

    <x-form-field label="Jumlah Ditawarkan" name="jumlah_ditawarkan" :required="true" hint="Mengikuti jumlah kebutuhan detail pengadaan.">
        <input
            id="jumlah_ditawarkan"
            name="jumlah_ditawarkan"
            type="number"
            min="1"
            step="1"
            inputmode="numeric"
            readonly
            value="{{ $detail->jumlah }}"
            class="gfm-input bg-surface-subtle tabular-nums text-muted"
        >
    </x-form-field>

    <x-form-field label="Estimasi Pengiriman" name="estimasi_pengiriman" class="sm:col-span-2" hint="Contoh: 5 hari kerja setelah pesanan dikonfirmasi.">
        <input
            id="estimasi_pengiriman"
            name="estimasi_pengiriman"
            type="text"
            maxlength="100"
            value="{{ old('estimasi_pengiriman', $penawaran->estimasi_pengiriman) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Keterangan" name="keterangan" class="sm:col-span-2">
        <textarea
            id="keterangan"
            name="keterangan"
            rows="3"
            placeholder="Catatan tambahan mengenai penawaran bila diperlukan."
            class="gfm-textarea"
        >{{ old('keterangan', $penawaran->keterangan) }}</textarea>
    </x-form-field>

    @if ($penawaran->exists)
        <div class="sm:col-span-2">
            <dt class="text-xs font-medium text-muted">Status Pemilihan</dt>
            <dd class="mt-1.5">
                @if ($penawaran->isSelected())
                    <x-status-badge tone="success">Dipilih</x-status-badge>
                    <p class="mt-1.5 text-xs text-muted">Penawaran ini menjadi sumber harga beli detail. Perubahan harga akan memperbarui harga detail selama kontrak belum terkunci.</p>
                @else
                    <x-status-badge>Tidak dipilih</x-status-badge>
                @endif
            </dd>
        </div>
    @endif
</div>
