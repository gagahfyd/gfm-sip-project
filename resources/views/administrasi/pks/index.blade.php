@php
    $isDirector = (bool) ($isDirector ?? false);

    $placementStatusMap = [
        'direncanakan' => ['Direncanakan', 'info'],
        'berlangsung' => ['Berlangsung', 'warning'],
        'selesai' => ['Selesai', 'success'],
    ];
@endphp

<x-app-layout title="Perjanjian Kerja Sama (PKS)">
    <x-slot:actions>
        <x-button :href="route('penempatan-sdm.index')" variant="secondary">Penempatan SDM</x-button>
        @if (! $isDirector)
            <x-button :href="route('administrasi.pks.create')" variant="primary">Buat PKS</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Daftar PKS" :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('pks.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari PKS</label>
                    <input
                        id="search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Nomor PKS, nama tenaga kerja, nomor transaksi, atau proyek..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="w-full sm:w-52">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status PKS</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\Pks::statusLabels() as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Terapkan</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('pks.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($pksList->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data PKS"
                    :description="$search !== '' || $status !== ''
                        ? 'Tidak ditemukan PKS yang sesuai dengan filter pencarian.'
                        : 'Buat PKS baru untuk transaksi pengadaan jasa yang kontraknya sudah berstatus Valid.'"
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nomor PKS</th>
                            <th scope="col" class="text-center">Tanggal</th>
                            <th scope="col" class="text-center">Transaksi &amp; Proyek</th>
                            <th scope="col" class="text-center">Tenaga Kerja</th>
                            <th scope="col" class="text-center">Status PKS</th>
                            <th scope="col" class="text-center">Penempatan</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pksList as $item)
                            @php
                                $statusLabel = $item->statusLabel();
                                $statusTone = $item->statusTone();
                                $placement = $item->penempatanSdm;
                                $projectName = $item->transaksi?->nama_proyek ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-semibold tabular-nums text-ink">
                                    {{ $item->nomor_pks }}
                                </td>
                                <td class="whitespace-nowrap tabular-nums text-muted">
                                    {{ $item->tanggal_pembuatan?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td>
                                    <p class="font-medium tabular-nums text-ink">{{ $item->transaksi?->nomor_transaksi ?: '-' }}</p>
                                    <p class="mt-0.5 max-w-[190px] truncate text-xs text-muted" title="{{ $projectName }}">{{ $projectName }}</p>
                                </td>
                                <td class="min-w-[200px] text-center">
                                    <p class="whitespace-nowrap font-medium text-ink">{{ $item->tenagaKerja?->nama ?: '-' }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $item->tenagaKerja?->keahlian ?: '-' }}</p>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    @if ($placement)
                                        @php
                                            [$plLabel, $plTone] = $placementStatusMap[$placement->status_penempatan] ?? [$placement->status_penempatan, 'neutral'];
                                        @endphp
                                        <x-status-badge :tone="$plTone">{{ $plLabel }}</x-status-badge>
                                    @else
                                        <span class="text-xs text-muted">Belum ada</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('pks.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($pksList->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">
                    {{ $pksList->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
