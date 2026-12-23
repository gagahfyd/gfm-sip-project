<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <x-form-field label="Nama Perusahaan" name="nama_perusahaan" :required="true" class="sm:col-span-2">
        <input
            id="nama_perusahaan"
            name="nama_perusahaan"
            type="text"
            maxlength="150"
            required
            value="{{ old('nama_perusahaan', $klien->nama_perusahaan) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Nama Kontak (PIC)" name="nama_kontak">
        <input
            id="nama_kontak"
            name="nama_kontak"
            type="text"
            maxlength="100"
            value="{{ old('nama_kontak', $klien->nama_kontak) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Nomor Telepon" name="nomor_telepon">
        <input
            id="nomor_telepon"
            name="nomor_telepon"
            type="text"
            maxlength="20"
            value="{{ old('nomor_telepon', $klien->nomor_telepon) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Email" name="email" class="sm:col-span-2">
        <input
            id="email"
            name="email"
            type="email"
            maxlength="100"
            value="{{ old('email', $klien->email) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Alamat" name="alamat" :required="true" class="sm:col-span-2">
        <textarea
            id="alamat"
            name="alamat"
            rows="3"
            required
            class="gfm-textarea"
        >{{ old('alamat', $klien->alamat) }}</textarea>
    </x-form-field>
</div>
