<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <x-form-field label="Nama Lengkap" name="nama" :required="true">
        <input
            id="nama"
            name="nama"
            type="text"
            maxlength="100"
            required
            value="{{ old('nama', $tenagaKerja->nama) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Nomor Telepon" name="nomor_telepon">
        <input
            id="nomor_telepon"
            name="nomor_telepon"
            type="text"
            maxlength="20"
            value="{{ old('nomor_telepon', $tenagaKerja->nomor_telepon) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Keahlian" name="keahlian" :required="true">
        <input
            id="keahlian"
            name="keahlian"
            type="text"
            maxlength="150"
            required
            value="{{ old('keahlian', $tenagaKerja->keahlian) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Status" name="status" :required="true">
        <select
            id="status"
            name="status"
            required
            class="gfm-input"
        >
            @foreach (['tersedia' => 'Tersedia', 'ditempatkan' => 'Ditempatkan', 'tidak_aktif' => 'Tidak Aktif'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $tenagaKerja->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Alamat" name="alamat" class="sm:col-span-2">
        <textarea
            id="alamat"
            name="alamat"
            rows="3"
            class="gfm-textarea"
        >{{ old('alamat', $tenagaKerja->alamat) }}</textarea>
    </x-form-field>
</div>
