@php
    $transaksi = $purchaseOrder->transaksi;
    $statusTone = $purchaseOrder->status_po === 'diterima' ? 'success' : 'info';
    $statusLabel = $purchaseOrder->status_po === 'diterima' ? 'Diterima' : 'Diterbitkan';
@endphp

<x-app-layout :title="$purchaseOrder->nomor_po" :description="'Informasi operasional barang pada Purchase Order '.($purchaseOrder->vendor?->nama_vendor ?: '-')">
    <x-slot:actions>
        <x-button :href="route('purchase-order.index')" variant="secondary">Daftar PO</x-button>
        @if ($purchaseOrder->status_po === \App\Models\PurchaseOrder::STATUS_DITERBITKAN)
            <x-button :href="route('lapangan.penerimaan.create', $purchaseOrder)">Catat Penerimaan</x-button>
        @elseif ($purchaseOrder->penerimaanBarang)
            <x-button :href="route('penerimaan-barang.show', $purchaseOrder->penerimaanBarang)" variant="secondary">Lihat Penerimaan</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Informasi Operasional Purchase Order">
        <x-slot:actions>
            <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PO</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $purchaseOrder->nomor_po }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal PO</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $purchaseOrder->tanggal_po?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Vendor</dt>
                <dd class="mt-0.5 text-[13px] font-medium text-ink">{{ $purchaseOrder->vendor?->nama_vendor ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi?->nomor_transaksi ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Proyek</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Kontak Vendor</dt>
                <dd class="mt-0.5 text-[13px] text-ink">
                    {{ $purchaseOrder->vendor?->nama_kontak ?: '-' }}
                    @if ($purchaseOrder->vendor?->nomor_telepon)
                        <span class="tabular-nums text-muted">({{ $purchaseOrder->vendor->nomor_telepon }})</span>
                    @endif
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Daftar Barang Dipesan" description="Rincian barang dan jumlah pesanan sebagai acuan pemeriksaan penerimaan lapangan." :padded="false">
        <div class="overflow-x-auto">
            <table class="gfm-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Barang</th>
                        <th scope="col">Spesifikasi</th>
                        <th scope="col" class="text-center">Jumlah Pesanan</th>
                        <th scope="col" class="text-center">Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchaseOrder->details as $detail)
                        <tr>
                            <td class="font-medium text-ink">{{ $detail->nama_barang }}</td>
                            <td class="text-muted">{{ $detail->spesifikasi ?: '-' }}</td>
                            <td class="whitespace-nowrap text-center font-medium tabular-nums text-ink">{{ $detail->jumlah_pesan }}</td>
                            <td class="whitespace-nowrap text-center text-muted">{{ $detail->satuan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-border/80 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Halaman baca-saja untuk kebutuhan operasional penerimaan barang.</p>
            <x-button :href="route('purchase-order.pdf', $purchaseOrder)" variant="secondary" target="_blank" rel="noopener">Unduh Purchase Order</x-button>
        </div>
    </x-card>
</x-app-layout>
