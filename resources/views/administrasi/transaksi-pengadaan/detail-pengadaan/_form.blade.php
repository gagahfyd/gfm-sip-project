@php
    $isJasa = $transaksi->jenis_pengadaan === 'jasa';
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <x-form-field label="Nama Kebutuhan" name="nama_kebutuhan" :required="true" class="sm:col-span-2">
        <input
            id="nama_kebutuhan"
            name="nama_kebutuhan"
            type="text"
            maxlength="150"
            required
            value="{{ old('nama_kebutuhan', $detail->nama_kebutuhan) }}"
            placeholder="Contoh: Batu bata merah"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Spesifikasi" name="spesifikasi" class="sm:col-span-2">
        <textarea
            id="spesifikasi"
            name="spesifikasi"
            rows="3"
            placeholder="{{ $isJasa ? 'Lingkup pekerjaan, kompetensi, atau spesifikasi jasa.' : 'Ukuran, bahan, atau spesifikasi teknis bila diperlukan.' }}"
            class="gfm-textarea"
        >{{ old('spesifikasi', $detail->spesifikasi) }}</textarea>
    </x-form-field>

    @if ($isJasa)
        <x-form-field label="Posisi/Kebutuhan Tenaga Kerja" name="posisi_tenaga_kerja" :required="true" class="sm:col-span-2" hint="Satu detail mewakili satu posisi atau kebutuhan tenaga kerja.">
            <input
                id="posisi_tenaga_kerja"
                name="posisi_tenaga_kerja"
                type="text"
                maxlength="100"
                required
                value="{{ old('posisi_tenaga_kerja', $detail->posisi_tenaga_kerja) }}"
                placeholder="Contoh: Supervisor lapangan"
                class="gfm-input"
            >
        </x-form-field>
    @endif

    <x-form-field label="{{ $isJasa ? 'Jumlah Tenaga Kerja' : 'Jumlah' }}" name="jumlah" :required="true">
        <input
            id="jumlah"
            name="jumlah"
            type="number"
            min="1"
            step="1"
            required
            value="{{ old('jumlah', $detail->jumlah ?? 1) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Satuan" name="satuan" :required="true">
        <input
            id="satuan"
            name="satuan"
            type="text"
            maxlength="30"
            required
            value="{{ old('satuan', $detail->satuan) }}"
            placeholder="{{ $isJasa ? 'Contoh: orang atau orang/bulan' : 'Contoh: pcs, unit, m2' }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field
        label="Harga Beli per Satuan"
        name="harga_beli"
        :required="true"
        hint="{{ $isJasa ? 'Harga beli per satuan untuk perhitungan harga jual dan total transaksi.' : 'Diperbarui otomatis dari penawaran vendor yang dipilih.' }}"
    >
        <x-rupiah-input
            name="harga_beli"
            :value="old('harga_beli', $detail->harga_beli ?? '0')"
            :required="true"
        />
    </x-form-field>

    <x-form-field label="Persentase Markup (%)" name="persentase_markup" :required="true" hint="Markup khusus detail ini. Default 10%; dapat diubah selama kontrak masih Draft.">
        <input
            id="persentase_markup"
            name="persentase_markup"
            type="number"
            min="0"
            max="100"
            step="0.01"
            required
            value="{{ old('persentase_markup', $detail->persentase_markup ?? \App\Models\DetailPengadaan::DEFAULT_MARKUP) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Keterangan" name="keterangan" class="sm:col-span-2">
        <textarea
            id="keterangan"
            name="keterangan"
            rows="3"
            placeholder="Catatan tambahan bila diperlukan."
            class="gfm-textarea"
        >{{ old('keterangan', $detail->keterangan) }}</textarea>
    </x-form-field>
</div>
