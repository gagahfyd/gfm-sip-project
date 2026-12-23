<x-app-layout title="Penerimaan Barang">
    <x-card title="PO Menunggu Penerimaan" description="Purchase Order berstatus Diterbitkan yang siap dicatat penerimaannya dalam satu kali proses." :padded="false">
        @if ($pendingPos->isEmpty())
            <div class="p-5 sm:p-6">
                <p class="text-sm text-muted">Tidak ada Purchase Order yang menunggu penerimaan saat ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor PO</th>
                            <th scope="col" class="text-center">Tanggal PO</th>
                            <th scope="col">Transaksi / Proyek</th>
                            <th scope="col">Vendor</th>
                            <th scope="col" class="text-center">Jumlah Item</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingPos as $po)
                            @php
                                $projectName = $po->transaksi?->nama_proyek ?: '-';
                                $vendorName = $po->vendor?->nama_vendor ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('purchase-order.show', $po) }}" class="hover:underline">
                                        {{ $po->nomor_po }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $po->tanggal_po?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td>
                                    <p class="max-w-[220px] truncate font-medium text-ink" title="{{ $projectName }}">{{ $projectName }}</p>
                                    <p class="text-xs tabular-nums text-muted">{{ $po->transaksi?->nomor_transaksi ?: '-' }}</p>
                                </td>
                                <td class="text-ink">
                                    <span class="block max-w-[180px] truncate" title="{{ $vendorName }}">{{ $vendorName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $po->details->count() }} item
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('lapangan.penerimaan.create', $po)" size="sm">Catat Penerimaan</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <x-card title="Riwayat Penerimaan Barang" :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('penerimaan-barang.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Riwayat</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nomor surat jalan, nomor PO, proyek, atau vendor..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="sm:min-w-48">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status Penerimaan</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="sesuai" @selected($status === 'sesuai')>Sesuai</option>
                        <option value="terdapat_ketidaksesuaian" @selected($status === 'terdapat_ketidaksesuaian')>Terdapat Ketidaksesuaian</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Cari</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('penerimaan-barang.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($penerimaanList->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada riwayat penerimaan barang"
                    :description="($search !== '' || $status !== '') ? 'Tidak ditemukan catatan penerimaan yang sesuai dengan filter pencarian.' : 'Catatan penerimaan akan tampil di sini setelah pemeriksaan barang pada PO selesai disimpan.'"
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nomor Surat Jalan</th>
                            <th scope="col" class="text-center">Tanggal Terima</th>
                            <th scope="col" class="text-center">Nomor PO</th>
                            <th scope="col" class="text-center">Proyek</th>
                            <th scope="col" class="text-center">Vendor</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penerimaanList as $item)
                            @php
                                $po = $item->purchaseOrder;
                                $isSesuai = $item->status_penerimaan === \App\Models\PenerimaanBarang::STATUS_SESUAI;
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('penerimaan-barang.show', $item) }}" class="hover:underline">
                                        {{ $item->nomor_surat_jalan }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    {{ $item->tanggal_terima?->format('d/m/Y') ?: '-' }}
                                </td>
                                <td class="px-5 py-3.5 tabular-nums text-ink">{{ $po?->nomor_po ?: '-' }}</td>
                                <td class="px-5 py-3.5 text-ink">{{ $po?->transaksi?->nama_proyek ?: '-' }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $po?->vendor?->nama_vendor ?: '-' }}</td>
                                <td class="px-5 py-3.5 text-center">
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
        </x-card>
    @endif
</x-app-layout>
