<x-app-layout title="Transaksi Pengadaan">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.create')">Tambah Transaksi</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('administrasi.transaksi-pengadaan.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Transaksi</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nomor transaksi, nama proyek, atau klien..."
                        class="gfm-toolbar-input"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Cari</x-button>
                    @if ($search !== '')
                        <x-button :href="route('administrasi.transaksi-pengadaan.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($transaksi->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada transaksi pengadaan"
                    :description="$search !== '' ? 'Tidak ditemukan transaksi yang sesuai dengan kata kunci pencarian.' : 'Tambahkan transaksi pengadaan pertama untuk mulai mencatat kebutuhan klien.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.transaksi-pengadaan.create')">Tambah Transaksi</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nomor Transaksi</th>
                            <th scope="col" class="text-center">Proyek &amp; Klien</th>
                            <th scope="col" class="text-center">Tanggal</th>
                            <th scope="col" class="text-center">Jenis</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi as $item)
                            @php
                                $tone = match ($item->status_transaksi) {
                                    'selesai' => 'success',
                                    'diproses', 'berjalan' => 'info',
                                    'dibatalkan' => 'danger',
                                    default => 'neutral',
                                };
                                $isLocked = $item->kontrak?->isLocked() ?? false;
                                $clientName = $item->klien?->nama_perusahaan ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('administrasi.transaksi-pengadaan.show', $item) }}" class="hover:underline">
                                        {{ $item->nomor_transaksi }}
                                    </a>
                                </td>
                                <td>
                                    <span class="block max-w-[240px] truncate font-medium text-ink" title="{{ $item->nama_proyek }}">{{ $item->nama_proyek }}</span>
                                    <span class="mt-0.5 block max-w-[240px] truncate text-xs text-muted" title="{{ $clientName }}">{{ $clientName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">{{ $item->tanggal_transaksi?->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap text-center text-muted">{{ ucfirst($item->jenis_pengadaan) }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$tone">{{ ucfirst($item->status_transaksi) }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <x-button :href="route('administrasi.transaksi-pengadaan.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                        @if (! $isLocked)
                                            <x-button :href="route('administrasi.transaksi-pengadaan.edit', $item)" variant="secondary" size="sm">Edit</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($transaksi->hasPages())
                <div class="gfm-pagination">
                    {{ $transaksi->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
