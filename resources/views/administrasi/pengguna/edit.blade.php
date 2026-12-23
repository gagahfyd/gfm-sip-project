@php
    $isSelf = auth()->user()?->id_pengguna === $pengguna->id_pengguna;
@endphp

<x-app-layout title="Edit Pengguna">
    <x-slot:actions>
        <x-button :href="route('administrasi.pengguna.show', $pengguna)" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.pengguna.update', $pengguna) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Nama Lengkap" name="nama" :required="true">
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        maxlength="100"
                        required
                        value="{{ old('nama', $pengguna->nama) }}"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Username" name="username" :required="true">
                    <input
                        id="username"
                        name="username"
                        type="text"
                        maxlength="50"
                        required
                        value="{{ old('username', $pengguna->username) }}"
                        class="gfm-input"
                    >
                </x-form-field>

                <x-form-field label="Role" name="role" :required="true" :hint="$isSelf ? 'Role akun sendiri tidak dapat diubah.' : null">
                    @if ($isSelf)
                        <input type="hidden" name="role" value="{{ $pengguna->role->value }}">
                    @endif
                    <select
                        id="role"
                        @if (! $isSelf) name="role" @endif
                        @disabled($isSelf)
                        required
                        class="gfm-input"
                    >
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(old('role', $pengguna->role->value) === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                </x-form-field>

                <x-form-field label="Status Akun" name="status" :required="true" :hint="$isSelf ? 'Status akun sendiri tidak dapat diubah.' : null">
                    @if ($isSelf)
                        <input type="hidden" name="status" value="{{ $pengguna->status ? '1' : '0' }}">
                    @endif
                    <select
                        id="status"
                        @if (! $isSelf) name="status" @endif
                        @disabled($isSelf)
                        required
                        class="gfm-input"
                    >
                        <option value="1" @selected(old('status', $pengguna->status ? '1' : '0') === '1')>Aktif</option>
                        <option value="0" @selected(old('status', $pengguna->status ? '1' : '0') === '0')>Nonaktif</option>
                    </select>
                </x-form-field>
            </div>

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.pengguna.show', $pengguna)" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
