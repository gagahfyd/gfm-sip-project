<x-app-layout title="Tambah Pengguna">
    <x-slot:actions>
        <x-button :href="route('administrasi.pengguna.index')" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.pengguna.store') }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Nama Lengkap" name="nama" :required="true">
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        maxlength="100"
                        required
                        value="{{ old('nama') }}"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Username" name="username" :required="true" hint="Gunakan huruf, angka, tanda hubung, atau garis bawah.">
                    <input
                        id="username"
                        name="username"
                        type="text"
                        maxlength="50"
                        required
                        value="{{ old('username') }}"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Role" name="role" :required="true">
                    <select
                        id="role"
                        name="role"
                        required
                        class="gfm-input"
                    >
                        <option value="">Pilih role</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(old('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                </x-form-field>

                <x-form-field label="Password" name="password" :required="true" hint="Minimal 8 karakter.">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Konfirmasi Password" name="password_confirmation" :required="true">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Status Akun" name="status" :required="true">
                    <select
                        id="status"
                        name="status"
                        required
                        class="gfm-input"
                    >
                        <option value="1" @selected(old('status', '1') === '1')>Aktif</option>
                        <option value="0" @selected(old('status') === '0')>Nonaktif</option>
                    </select>
                </x-form-field>
            </div>

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.pengguna.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Pengguna</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
