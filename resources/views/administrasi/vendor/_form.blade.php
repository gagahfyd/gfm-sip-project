<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <x-form-field label="Nama Vendor" name="nama_vendor" :required="true" class="sm:col-span-2">
        <input
            id="nama_vendor"
            name="nama_vendor"
            type="text"
            maxlength="150"
            required
            value="{{ old('nama_vendor', $vendor->nama_vendor) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Nama Kontak (PIC)" name="nama_kontak">
        <input
            id="nama_kontak"
            name="nama_kontak"
            type="text"
            maxlength="100"
            value="{{ old('nama_kontak', $vendor->nama_kontak) }}"
            class="gfm-input"
        >
    </x-form-field>

    <x-form-field label="Nomor Telepon" name="nomor_telepon">
        <input
            id="nomor_telepon"
            name="nomor_telepon"
            type="text"
            maxlength="20"
            value="{{ old('nomor_telepon', $vendor->nomor_telepon) }}"
            class="gfm-input tabular-nums"
        >
    </x-form-field>

    <x-form-field label="Email" name="email" class="sm:col-span-2">
        <input
            id="email"
            name="email"
            type="email"
            maxlength="100"
            value="{{ old('email', $vendor->email) }}"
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
        >{{ old('alamat', $vendor->alamat) }}</textarea>
    </x-form-field>
</div>
