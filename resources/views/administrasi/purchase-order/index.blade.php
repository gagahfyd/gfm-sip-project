<x-app-layout title="Purchase Order">
    <x-slot:actions>
        <x-button :href="route('administrasi.purchase-order.create')">Buat Purchase Order</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('purchase-order.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Purchase Order</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Nomor PO, nomor transaksi, proyek, atau vendor..."
                        class="gfm-toolbar-input"
                    >
                </div>

                <div class="sm:min-w-44">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status PO</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        <option value="diterbitkan" @selected($status === 'diterbitkan')>Diterbitkan</option>
                        <option value="diterima" @selected($status === 'diterima')>Diterima</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Cari</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('purchase-order.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($purchaseOrders->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada Purchase Order"
                    :description="($search !== '' || $status !== '') ? 'Tidak ditemukan Purchase Order yang sesuai dengan filter pencarian.' : 'Terbitkan Purchase Order pertama dari transaksi pengadaan barang yang kontraknya sudah Valid.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.purchase-order.create')">Buat Purchase Order</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor PO</th>
                            <th scope="col">Transaksi / Proyek</th>
                            <th scope="col">Vendor</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col">Total Nilai</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchaseOrders as $po)
                            @php
                                $statusTone = $po->status_po === 'diterima' ? 'success' : 'info';
                                $statusLabel = $po->status_po === 'diterima' ? 'Diterima' : 'Diterbitkan';
                                $projectName = $po->transaksi?->nama_proyek ?: '-';
                                $vendorName = $po->vendor?->nama_vendor ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('purchase-order.show', $po) }}" class="font-medium tabular-nums text-ink hover:underline">
                                        {{ $po->nomor_po }}
                                    </a>
                                    <span class="mt-0.5 block text-xs tabular-nums text-muted">{{ $po->tanggal_po?->format('d/m/Y') ?: '-' }}</span>
                                </td>
                                <td>
                                    <p class="max-w-[200px] truncate font-medium text-ink" title="{{ $projectName }}">{{ $projectName }}</p>
                                    <p class="text-xs tabular-nums text-muted">{{ $po->transaksi?->nomor_transaksi ?: '-' }}</p>
                                </td>
                                <td class="text-ink">
                                    <span class="block max-w-[160px] truncate" title="{{ $vendorName }}">{{ $vendorName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">
                                    Rp{{ number_format((float) $po->totalNilai(), 2, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('purchase-order.show', $po)" variant="secondary" size="sm">Detail</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($purchaseOrders->hasPages())
                <div class="gfm-pagination">
                    {{ $purchaseOrders->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
