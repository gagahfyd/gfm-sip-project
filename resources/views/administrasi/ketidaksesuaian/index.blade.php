@php
    $isDirector = (bool) ($isDirector ?? false);

    $jenisLabels = [
        'rusak' => 'Rusak',
        'kurang_jumlah' => 'Kurang Jumlah',
        'tidak_sesuai_spesifikasi' => 'Tidak Sesuai Spesifikasi',
        'lainnya' => 'Lainnya',
    ];

    $statusLabels = [
        'belum_ditindaklanjuti' => ['Belum Ditindaklanjuti', 'warning'],
        'dalam_proses' => ['Dalam Proses', 'info'],
        'selesai' => ['Selesai', 'success'],
    ];
@endphp

<x-app-layout title="Ketidaksesuaian Barang">
    <x-slot:actions>
        <x-button :href="route('penerimaan-barang.index')" variant="secondary">Daftar Penerimaan</x-button>
    </x-slot:actions>

    <x-card title="Daftar Ketidaksesuaian" :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('ketidaksesuaian.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Ketidaksesuaian</label>
                    <input
                        id="search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Barang, nomor PO, surat jalan, vendor, atau deskripsi..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="w-full sm:w-52">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="{{ \App\Models\Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI }}" @selected($status === \App\Models\Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI)>Belum Ditindaklanjuti</option>
                        <option value="{{ \App\Models\Ketidaksesuaian::STATUS_DALAM_PROSES }}" @selected($status === \App\Models\Ketidaksesuaian::STATUS_DALAM_PROSES)>Dalam Proses</option>
                        <option value="{{ \App\Models\Ketidaksesuaian::STATUS_SELESAI }}" @selected($status === \App\Models\Ketidaksesuaian::STATUS_SELESAI)>Selesai</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Terapkan</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('ketidaksesuaian.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($discrepancies->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada catatan ketidaksesuaian"
                    :description="$search !== '' || $status !== ''
                        ? 'Tidak ditemukan ketidaksesuaian yang sesuai dengan filter pencarian.'
                        : 'Seluruh penerimaan barang saat ini tidak memiliki catatan ketidaksesuaian.'"
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">PO &amp; Surat Jalan</th>
                            <th scope="col">Barang</th>
                            <th scope="col">Jenis</th>
                            <th scope="col" class="text-center">Bermasalah</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($discrepancies as $disc)
                            @php
                                $detail = $disc->detailPenerimaan;
                                $detailPo = $detail?->detailPurchaseOrder;
                                $penerimaan = $detail?->penerimaanBarang;
                                $po = $penerimaan?->purchaseOrder;
                                [$statusLabel, $statusTone] = $statusLabels[$disc->status] ?? [$disc->status, 'neutral'];
                                $itemName = $detailPo?->nama_barang ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap tabular-nums text-muted">
                                    {{ $disc->tanggal_catat?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td>
                                    <p class="font-semibold tabular-nums text-ink">{{ $po?->nomor_po ?: '-' }}</p>
                                    <p class="mt-0.5 max-w-[190px] truncate text-xs text-muted" title="SJ: {{ $penerimaan?->nomor_surat_jalan ?: '-' }} - {{ $po?->vendor?->nama_vendor ?: '-' }}">
                                        SJ: {{ $penerimaan?->nomor_surat_jalan ?: '-' }} &middot; {{ $po?->vendor?->nama_vendor ?: '-' }}
                                    </p>
                                </td>
                                <td>
                                    <p class="max-w-[190px] truncate font-medium text-ink" title="{{ $itemName }}">{{ $itemName }}</p>
                                </td>
                                <td class="whitespace-nowrap text-ink">
                                    {{ $jenisLabels[$disc->jenis_ketidaksesuaian] ?? $disc->jenis_ketidaksesuaian }}
                                </td>
                                <td class="whitespace-nowrap text-center font-medium tabular-nums text-ink">
                                    {{ $disc->jumlah_bermasalah }} {{ $detailPo?->satuan ?: '' }}
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button
                                        :href="route('ketidaksesuaian.show', $disc)"
                                        :variant="$isDirector ? 'secondary' : 'primary'"
                                        size="sm"
                                    >
                                        {{ $isDirector ? 'Detail' : 'Kelola' }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($discrepancies->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">
                    {{ $discrepancies->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
