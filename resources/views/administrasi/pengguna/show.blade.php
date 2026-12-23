@php
    $isSelf = auth()->user()?->id_pengguna === $pengguna->id_pengguna;
@endphp

<x-app-layout :title="$pengguna->nama">
    <x-slot:actions>
        <x-button :href="route('administrasi.pengguna.index')" variant="secondary">Daftar Pengguna</x-button>
        <x-button :href="route('administrasi.pengguna.edit', $pengguna)">Edit</x-button>
    </x-slot:actions>

    <x-card title="Informasi Akun">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-muted">Nama Lengkap</dt>
                <dd class="mt-1 text-sm font-semibold text-ink">{{ $pengguna->nama }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Username</dt>
                <dd class="mt-1 text-sm text-ink">{{ $pengguna->username }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Role</dt>
                <dd class="mt-1">
                    <x-status-badge tone="info">{{ $pengguna->role->label() }}</x-status-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Status</dt>
                <dd class="mt-1">
                    <x-status-badge :tone="$pengguna->status ? 'success' : 'danger'">
                        {{ $pengguna->status ? 'Aktif' : 'Nonaktif' }}
                    </x-status-badge>
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Reset Password" description="Tetapkan password baru yang aman (minimal 8 karakter). Password lama tidak ditampilkan.">
        <form method="POST" action="{{ route('administrasi.pengguna.reset-password', $pengguna) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @method('PATCH')

            <x-form-field label="Password Baru" name="password" :required="true">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="block w-full rounded-lg border border-gray-300 bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-navy focus:outline-2 focus:outline-offset-0 focus:outline-navy"
                >
            </x-form-field>

            <x-form-field label="Konfirmasi Password Baru" name="password_confirmation" :required="true">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    class="block w-full rounded-lg border border-gray-300 bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-navy focus:outline-2 focus:outline-offset-0 focus:outline-navy"
                >
            </x-form-field>

            <div class="sm:col-span-2">
                <x-button type="submit" variant="secondary">Reset Password</x-button>
            </div>
        </form>
    </x-card>

    @if (! $isSelf)
        <x-card title="Pengelolaan Status & Penghapusan" description="Nonaktifkan akun untuk mencabut akses login tanpa menghapus riwayat transaksi.">
            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('administrasi.pengguna.toggle-status', $pengguna) }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="secondary">
                        {{ $pengguna->status ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                    </x-button>
                </form>

                <form method="POST" action="{{ route('administrasi.pengguna.destroy', $pengguna) }}" onsubmit="return confirm('Yakin ingin menghapus akun pengguna ini?')">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger">Hapus Pengguna</x-button>
                </form>
            </div>
        </x-card>
    @endif
</x-app-layout>
