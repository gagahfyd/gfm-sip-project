<x-app-layout title="Kontrak">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.index')" variant="secondary">Daftar Transaksi</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('administrasi.kontrak.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Kontrak</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nomor kontrak, transaksi, proyek, atau klien..."
                        class="gfm-toolbar-input"
                    >
                </div>
                <div class="sm:min-w-48">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status Kontrak</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Cari</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('administrasi.kontrak.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($kontrak->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada kontrak"
                    :description="$search !== '' || $status !== '' ? 'Tidak ditemukan kontrak yang sesuai dengan pencarian atau filter status.' : 'Buat kontrak dari halaman detail transaksi pengadaan setelah kebutuhan dan penawaran siap.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.transaksi-pengadaan.index')">Buka Transaksi Pengadaan</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Kontrak</th>
                            <th scope="col">Proyek</th>
                            <th scope="col">Klien</th>
                            <th scope="col" class="text-center">Jenis</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col">Diajukan</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kontrak as $item)
                            @php
                                $projectName = $item->transaksi?->nama_proyek ?: '-';
                                $clientName = $item->transaksi?->klien?->nama_perusahaan ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('administrasi.kontrak.show', $item) }}" class="hover:underline">
                                        {{ $item->nomor_kontrak ?: 'Draft' }}
                                    </a>
                                </td>
                                <td class="text-ink">
                                    <span class="block max-w-[200px] truncate" title="{{ $projectName }}">{{ $projectName }}</span>
                                </td>
                                <td class="text-muted">
                                    <span class="block max-w-[180px] truncate" title="{{ $clientName }}">{{ $clientName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center text-ink">{{ ucfirst($item->transaksi?->jenis_pengadaan ?? '-') }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-kontrak-status :status="$item->status_kontrak" />
                                </td>
                                <td class="whitespace-nowrap tabular-nums text-muted">{{ $item->tanggal_pengajuan?->format('d/m/Y') ?: '-' }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('administrasi.kontrak.show', $item)" variant="secondary" size="sm">Lihat</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($kontrak->hasPages())
                <div class="gfm-pagination">
                    {{ $kontrak->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
