@php
    $isDirector = (bool) ($isDirector ?? false);
@endphp

<x-app-layout title="Penerimaan Barang">
    <x-slot:actions>
        <x-button :href="route('ketidaksesuaian.index')" variant="secondary">Daftar Ketidaksesuaian</x-button>
    </x-slot:actions>

    <x-card title="Riwayat Penerimaan Barang" :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('penerimaan-barang.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Penerimaan</label>
                    <input
                        id="search"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Nomor surat jalan, nomor PO, vendor, atau proyek..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="w-full sm:w-52">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status Penerimaan</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="{{ \App\Models\PenerimaanBarang::STATUS_SESUAI }}" @selected($status === \App\Models\PenerimaanBarang::STATUS_SESUAI)>Sesuai</option>
                        <option value="{{ \App\Models\PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN }}" @selected($status === \App\Models\PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN)>Terdapat Ketidaksesuaian</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Terapkan</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('penerimaan-barang.index')" variant="ghost">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($penerimaanList->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data penerimaan barang"
                    :description="$search !== '' || $status !== ''
                        ? 'Tidak ditemukan penerimaan barang yang sesuai dengan filter pencarian.'
                        : 'Data penerimaan barang akan muncul setelah Staf Lapangan mencatat penerimaan PO.'"
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Surat Jalan</th>
                            <th scope="col" class="text-center">Tanggal</th>
                            <th scope="col" class="text-center">PO &amp; Vendor</th>
                            <th scope="col" class="text-center">Proyek</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penerimaanList as $item)
                            @php
                                $po = $item->purchaseOrder;
                                $isSesuai = $item->status_penerimaan === \App\Models\PenerimaanBarang::STATUS_SESUAI;
                                $projectName = $po?->transaksi?->nama_proyek ?: '-';
                                $vendorName = $po?->vendor?->nama_vendor ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-semibold tabular-nums text-ink">
                                    {{ $item->nomor_surat_jalan }}
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $item->tanggal_terima?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td>
                                    @if ($po)
                                        <a
                                            href="{{ route('purchase-order.show', $po) }}"
                                            class="font-medium tabular-nums text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]"
                                        >
                                            {{ $po->nomor_po }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    <p class="mt-0.5 max-w-[180px] truncate text-xs text-muted" title="{{ $vendorName }}">{{ $vendorName }}</p>
                                </td>
                                <td class="text-ink">
                                    <span class="block max-w-[190px] truncate" title="{{ $projectName }}">{{ $projectName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$isSesuai ? 'success' : 'warning'">
                                        {{ $isSesuai ? 'Sesuai' : 'Terdapat Ketidaksesuaian' }}
                                    </x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('penerimaan-barang.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($penerimaanList->hasPages())
                <div class="border-t border-gray-100 px-5 py-4">
                    {{ $penerimaanList->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
