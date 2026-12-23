<x-app-layout title="Data Pengguna">
    <x-slot:actions>
        <x-button :href="route('administrasi.pengguna.create')">Tambah Pengguna</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('administrasi.pengguna.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Nama atau Username</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Ketik nama atau username..."
                        class="gfm-toolbar-input"
                    >
                </div>
                <div class="sm:min-w-44">
                    <label for="role" class="mb-1 block text-xs font-medium text-muted">Role</label>
                    <select id="role" name="role" class="gfm-toolbar-input">
                        <option value="">Semua Role</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected($role === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:min-w-36">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="1" @selected($status === '1')>Aktif</option>
                        <option value="0" @selected($status === '0')>Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Filter</x-button>
                    @if ($search !== '' || $role !== '' || $status !== '')
                        <x-button :href="route('administrasi.pengguna.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($pengguna->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data pengguna"
                    :description="($search !== '' || $role !== '' || $status !== '') ? 'Tidak ditemukan pengguna yang sesuai dengan filter.' : 'Tambahkan akun pengguna internal sesuai peran.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.pengguna.create')">Tambah Pengguna</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nama</th>
                            <th scope="col" class="text-center">Username</th>
                            <th scope="col" class="text-center">Role</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengguna as $item)
                            <tr>
                                <td class="font-medium text-ink">
                                    <a href="{{ route('administrasi.pengguna.show', $item) }}" class="block max-w-[210px] truncate hover:underline" title="{{ $item->nama }}">
                                        {{ $item->nama }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap text-center text-muted">{{ $item->username }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge tone="info">{{ $item->role->label() }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$item->status ? 'success' : 'danger'">
                                        {{ $item->status ? 'Aktif' : 'Nonaktif' }}
                                    </x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <x-button :href="route('administrasi.pengguna.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                        <x-button :href="route('administrasi.pengguna.edit', $item)" variant="secondary" size="sm">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($pengguna->hasPages())
                <div class="gfm-pagination">
                    {{ $pengguna->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
