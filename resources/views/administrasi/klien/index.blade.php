<x-app-layout title="Data Klien">
    <x-slot:actions>
        <x-button :href="route('administrasi.klien.create')">Tambah Klien</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('administrasi.klien.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Nama Perusahaan</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Ketik nama perusahaan klien..."
                        class="gfm-toolbar-input"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Cari</x-button>
                    @if ($search !== '')
                        <x-button :href="route('administrasi.klien.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($klien->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data klien"
                    :description="$search !== '' ? 'Tidak ditemukan klien yang sesuai dengan kata kunci pencarian.' : 'Tambahkan data klien terlebih dahulu sebelum membuat transaksi pengadaan.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.klien.create')">Tambah Klien</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nama Perusahaan</th>
                            <th scope="col" class="text-center">Nama Kontak</th>
                            <th scope="col" class="text-center">Telepon</th>
                            <th scope="col" class="text-center">Email</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($klien as $item)
                            <tr>
                                <td class="font-medium text-ink">
                                    <a href="{{ route('administrasi.klien.show', $item) }}" class="block max-w-[240px] truncate hover:underline" title="{{ $item->nama_perusahaan }}">
                                        {{ $item->nama_perusahaan }}
                                    </a>
                                </td>
                                <td class="text-center text-muted">
                                    <span class="mx-auto block max-w-[180px] truncate" title="{{ $item->nama_kontak ?: '-' }}">{{ $item->nama_kontak ?: '-' }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">{{ $item->nomor_telepon ?: '-' }}</td>
                                <td class="text-center text-muted">
                                    <span class="mx-auto block max-w-[200px] truncate" title="{{ $item->email ?: '-' }}">{{ $item->email ?: '-' }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <x-button :href="route('administrasi.klien.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                        <x-button :href="route('administrasi.klien.edit', $item)" variant="secondary" size="sm">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($klien->hasPages())
                <div class="gfm-pagination">
                    {{ $klien->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
