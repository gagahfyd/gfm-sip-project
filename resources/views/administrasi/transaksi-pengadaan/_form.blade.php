@php
    $klienOptions = $klienList->map(fn ($k) => [
        'id_klien' => (string) $k->id_klien,
        'nama_perusahaan' => (string) $k->nama_perusahaan,
    ])->values()->all();
@endphp

<div
    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
    x-data="{
        klienOptions: @js($klienOptions),
        selectedKlien: @js((string) old('id_klien', $transaksi->id_klien)),
        showQuickKlien: false,
        savingKlien: false,
        klienError: '',
        klienSuccess: '',
        quickKlien: { nama_perusahaan: '', alamat: '', nama_kontak: '', nomor_telepon: '', email: '' },
        async createKlienQuick() {
            this.klienError = '';
            this.klienSuccess = '';
            this.savingKlien = true;
            try {
                const res = await fetch('{{ route('administrasi.klien.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify(this.quickKlien),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.klienError = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Gagal menambah klien.');
                    return;
                }
                const id = String(data.id_klien);
                this.klienOptions.push({ id_klien: id, nama_perusahaan: data.nama_perusahaan });
                this.$nextTick(() => { this.selectedKlien = id; });
                this.klienSuccess = `Klien ${data.nama_perusahaan} berhasil ditambahkan dan dipilih.`;
                this.quickKlien = { nama_perusahaan: '', alamat: '', nama_kontak: '', nomor_telepon: '', email: '' };
                this.showQuickKlien = false;
            } catch (e) {
                this.klienError = 'Terjadi kesalahan jaringan saat menyimpan klien.';
            } finally {
                this.savingKlien = false;
            }
        },
    }"
>
    @if ($transaksi->exists)
        <x-form-field label="Nomor Transaksi" name="nomor_transaksi">
            <div class="gfm-readonly tabular-nums">
                {{ $transaksi->nomor_transaksi }}
            </div>
        </x-form-field>
    @endif

    <x-form-field label="Tanggal Transaksi" name="tanggal_transaksi" :required="true">
        <input
            id="tanggal_transaksi"
            name="tanggal_transaksi"
            type="date"
            required
            value="{{ old('tanggal_transaksi', $transaksi->tanggal_transaksi?->format('Y-m-d')) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Klien" name="id_klien" :required="true">
        <select
            id="id_klien"
            name="id_klien"
            required
            x-model="selectedKlien"
            @class([
                'gfm-input',
                'gfm-input-error' => $errors->has('id_klien'),
            ])
        >
            <option value="">Pilih klien</option>
            <template x-for="k in klienOptions" :key="k.id_klien">
                <option :value="k.id_klien" :selected="selectedKlien === k.id_klien" x-text="k.nama_perusahaan"></option>
            </template>
        </select>

        <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
            <span>Klien belum terdaftar?</span>
            <button
                type="button"
                x-on:click="showQuickKlien = !showQuickKlien; klienError = ''"
                class="rounded-sm font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                + Tambah Klien Baru
            </button>
        </div>

        <template x-if="klienSuccess">
            <p role="status" class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800" x-text="klienSuccess"></p>
        </template>
    </x-form-field>

    <div x-show="showQuickKlien" x-cloak class="gfm-subpanel space-y-3 sm:col-span-2">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold text-ink">Tambah Klien Baru</p>
            <button type="button" x-on:click="showQuickKlien = false" class="text-xs text-muted hover:text-ink">Tutup</button>
        </div>
        <template x-if="klienError">
            <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs text-[#B91C1C]" x-text="klienError"></p>
        </template>
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <input type="text" x-model="quickKlien.nama_perusahaan" maxlength="150" placeholder="Nama Perusahaan *" class="gfm-input">
            <input type="text" x-model="quickKlien.alamat" placeholder="Alamat Perusahaan *" class="gfm-input">
            <input type="text" x-model="quickKlien.nama_kontak" maxlength="100" placeholder="Nama Kontak (Opsional)" class="gfm-input">
            <input type="text" x-model="quickKlien.nomor_telepon" maxlength="20" placeholder="No. Telepon (Opsional)" class="gfm-input tabular-nums">
            <input type="email" x-model="quickKlien.email" maxlength="100" placeholder="Email (Opsional)" class="gfm-input sm:col-span-2">
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" x-on:click="showQuickKlien = false" class="inline-flex min-h-8 items-center rounded-lg border border-gray-300 bg-surface px-3 py-1 text-xs font-medium text-ink hover:bg-gray-50">Batal</button>
            <button type="button" x-on:click="createKlienQuick()" x-bind:disabled="savingKlien" class="inline-flex min-h-8 items-center rounded-lg bg-navy px-3 py-1 text-xs font-semibold text-white hover:bg-[#1E293B] disabled:opacity-50">
                <span x-show="!savingKlien">Simpan &amp; Pilih Klien</span>
                <span x-show="savingKlien" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </div>

    <x-form-field label="Nama Proyek" name="nama_proyek" :required="true">
        <input
            id="nama_proyek"
            name="nama_proyek"
            type="text"
            maxlength="150"
            required
            value="{{ old('nama_proyek', $transaksi->nama_proyek) }}"
            placeholder="Nama proyek pengadaan"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Jenis Pengadaan" name="jenis_pengadaan" :required="true">
        <select
            id="jenis_pengadaan"
            name="jenis_pengadaan"
            required
            @class([
                'gfm-input',
                'gfm-input-error' => $errors->has('jenis_pengadaan'),
            ])
        >
            <option value="">Pilih jenis pengadaan</option>
            <option value="barang" @selected(old('jenis_pengadaan', $transaksi->jenis_pengadaan) === 'barang')>Barang</option>
            <option value="jasa" @selected(old('jenis_pengadaan', $transaksi->jenis_pengadaan) === 'jasa')>Jasa</option>
        </select>
    </x-form-field>

    @if ($transaksi->exists)
        <div class="gfm-subpanel">
            <p class="text-xs font-medium text-muted">Status Transaksi (Otomatis)</p>
            <p class="mt-0.5 text-[13px] font-semibold text-ink">{{ ucfirst($transaksi->status_transaksi ?: 'draft') }}</p>
            <p class="mt-0.5 text-xs text-muted">Status dikelola otomatis oleh sistem (Draft &rarr; Diproses &rarr; Selesai).</p>
        </div>
    @endif

    <div
        class="border-t border-border/80 pt-5 sm:col-span-2"
        x-data="{ skema: @js(old('skema_pembayaran', $transaksi->skema_pembayaran)) }"
    >
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-form-field label="Skema Pembayaran" name="skema_pembayaran" :required="true">
                <select
                    id="skema_pembayaran"
                    name="skema_pembayaran"
                    required
                    x-model="skema"
                    @class([
                        'gfm-input',
                        'gfm-input-error' => $errors->has('skema_pembayaran'),
                    ])
                >
                    <option value="" disabled @selected(blank(old('skema_pembayaran', $transaksi->skema_pembayaran)))>Pilih skema</option>
                    <option value="lunas">Lunas</option>
                    <option value="dp_lunas">DP + Lunas</option>
                </select>
            </x-form-field>

            <x-form-field label="Jatuh Tempo Pelunasan" name="tanggal_jatuh_tempo_pelunasan" :required="true">
                <input
                    id="tanggal_jatuh_tempo_pelunasan"
                    name="tanggal_jatuh_tempo_pelunasan"
                    type="date"
                    required
                    value="{{ old('tanggal_jatuh_tempo_pelunasan', $transaksi->tanggal_jatuh_tempo_pelunasan?->format('Y-m-d')) }}"
                    class="gfm-input tabular-nums"
                >
            </x-form-field>

            <x-form-field label="Persentase DP" name="persentase_dp" x-show="skema === 'dp_lunas'" x-cloak>
                <input
                    id="persentase_dp"
                    name="persentase_dp"
                    type="number"
                    min="0.01"
                    max="99.99"
                    step="0.01"
                    inputmode="decimal"
                    value="{{ old('persentase_dp', $transaksi->persentase_dp ?? '30.00') }}"
                    x-bind:disabled="skema !== 'dp_lunas'"
                    x-bind:required="skema === 'dp_lunas'"
                    class="gfm-input tabular-nums"
                >
            </x-form-field>

            <x-form-field label="Jatuh Tempo DP" name="tanggal_jatuh_tempo_dp" x-show="skema === 'dp_lunas'" x-cloak>
                <input
                    id="tanggal_jatuh_tempo_dp"
                    name="tanggal_jatuh_tempo_dp"
                    type="date"
                    value="{{ old('tanggal_jatuh_tempo_dp', $transaksi->tanggal_jatuh_tempo_dp?->format('Y-m-d')) }}"
                    x-bind:disabled="skema !== 'dp_lunas'"
                    x-bind:required="skema === 'dp_lunas'"
                    class="gfm-input tabular-nums"
                >
            </x-form-field>
        </div>

        <p class="mt-2.5 text-xs text-muted">
            Nominal DP dan sisa pelunasan dihitung dari total harga jual setelah detail kebutuhan diisi. Tanggal dan skema dikunci setelah kontrak diajukan.
        </p>
    </div>

    <x-form-field label="Deskripsi" name="deskripsi" class="sm:col-span-2">
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="3"
            class="gfm-textarea"
        >{{ old('deskripsi', $transaksi->deskripsi) }}</textarea>
    </x-form-field>
</div>
