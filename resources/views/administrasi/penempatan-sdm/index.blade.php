@php
    $isDirector = (bool) ($isDirector ?? false);

    $statusMap = [
        'direncanakan' => ['Direncanakan', 'info'],
        'berlangsung' => ['Berlangsung', 'warning'],
        'selesai' => ['Selesai', 'success'],
    ];
@endphp

<x-app-layout title="Penempatan SDM">
    <x-slot:actions>
        <x-button :href="route('pks.index')" variant="secondary">Daftar PKS</x-button>
        @if (! $isDirector)
            <x-button :href="route('administrasi.penempatan-sdm.create')" variant="primary">Buat Penempatan SDM</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Daftar Penempatan SDM" :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('penempatan-sdm.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Penempatan</label>
                    <input
                        id="search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Tenaga kerja, posisi, lokasi, nomor PKS, atau proyek..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="w-full sm:w-48">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status Penempatan</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="direncanakan" @selected($status === 'direncanakan')>Direncanakan</option>
                        <option value="berlangsung" @selected($status === 'berlangsung')>Berlangsung</option>
                        <option value="selesai" @selected($status === 'selesai')>Selesai</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Terapkan</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('penempatan-sdm.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($placements->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data penempatan SDM"
                    :description="$search !== '' || $status !== ''
                        ? 'Tidak ditemukan penempatan SDM yang sesuai dengan filter pencarian.'
                        : 'Buat penempatan SDM baru dari PKS yang sudah berstatus Ditandatangani.'"
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Tenaga Kerja</th>
                            <th scope="col" class="text-center">PKS &amp; Proyek</th>
                            <th scope="col" class="text-center">Posisi &amp; Lokasi</th>
                            <th scope="col" class="text-center">Periode</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($placements as $item)
                            @php
                                $pks = $item->pks;
                                $worker = $pks?->tenagaKerja;
                                $transaksi = $pks?->transaksi;
                                [$statusLabel, $statusTone] = $statusMap[$item->status_penempatan] ?? [$item->status_penempatan, 'neutral'];
                                $projectName = $transaksi?->nama_proyek ?: '-';
                            @endphp
                            <tr>
                                <td>
                                    <p class="max-w-[170px] truncate font-semibold text-ink" title="{{ $worker?->nama ?: '-' }}">{{ $worker?->nama ?: '-' }}</p>
                                    <p class="mt-0.5 max-w-[170px] truncate text-xs text-muted">{{ $worker?->keahlian ?: '-' }}</p>
                                </td>
                                <td>
                                    @if ($pks)
                                        <a
                                            href="{{ route('pks.show', $pks) }}"
                                            class="font-medium tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]"
                                        >
                                            {{ $pks->nomor_pks }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    <p class="mt-0.5 max-w-[190px] truncate text-xs text-muted" title="{{ $projectName }}">{{ $projectName }}</p>
                                </td>
                                <td class="text-center">
                                    <p class="mx-auto max-w-[180px] truncate font-medium text-ink" title="{{ $item->posisi_pekerjaan }}">{{ $item->posisi_pekerjaan }}</p>
                                    <p class="mx-auto mt-0.5 max-w-[180px] truncate text-xs text-muted" title="{{ $item->lokasi_proyek }}">{{ $item->lokasi_proyek }}</p>
                                </td>
                                <td class="whitespace-nowrap text-xs tabular-nums text-muted">
                                    <p>Mulai: <span class="text-ink">{{ $item->tanggal_mulai?->format('d/m/Y') ?: '-' }}</span></p>
                                    <p class="mt-0.5">Selesai: <span class="text-ink">{{ $item->tanggal_selesai?->format('d/m/Y') ?: '-' }}</span></p>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('penempatan-sdm.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($placements->hasPages())
                <div class="gfm-pagination">
                    {{ $placements->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
