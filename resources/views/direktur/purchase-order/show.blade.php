@php
    $transaksi = $purchaseOrder->transaksi;
    $statusTone = $purchaseOrder->status_po === 'diterima' ? 'success' : 'info';
    $statusLabel = $purchaseOrder->status_po === 'diterima' ? 'Diterima' : 'Diterbitkan';
@endphp

<x-app-layout :title="$purchaseOrder->nomor_po" :description="'Detail Purchase Order untuk '.($purchaseOrder->vendor?->nama_vendor ?: '-').' (akses baca-saja)'">
    <x-slot:actions>
        <x-button :href="route('purchase-order.index')" variant="secondary">Daftar PO</x-button>
        @if ($transaksi)
            <x-button :href="route('direktur.transaksi-pengadaan.show', $transaksi)" variant="secondary">Lihat Transaksi</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Ringkasan Purchase Order">
        <x-slot:actions>
            <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PO</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $purchaseOrder->nomor_po }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal PO</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $purchaseOrder->tanggal_po?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Nilai PO</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp{{ number_format((float) $purchaseOrder->totalNilai(), 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Vendor</dt>
                <dd class="mt-0.5 text-[13px] font-medium text-ink">{{ $purchaseOrder->vendor?->nama_vendor ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Transaksi Pengadaan</dt>
                <dd class="mt-0.5 text-[13px] text-ink">
                    @if ($transaksi)
                        <a
                            href="{{ route('direktur.transaksi-pengadaan.show', $transaksi) }}"
                            class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                            {{ $transaksi->nomor_transaksi }}
                        </a>
                    @else
                        -
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Proyek</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Klien</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->klien?->nama_perusahaan ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Dibuat Oleh</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $purchaseOrder->admin?->nama ?: '-' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Daftar Barang Dipesan" description="Rincian barang dan harga beli sesuai penawaran vendor terpilih." :padded="false">
        <div class="overflow-x-auto">
            <table class="gfm-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Barang</th>
                        <th scope="col">Spesifikasi</th>
                        <th scope="col" class="text-center">Jumlah</th>
                        <th scope="col">Harga Beli</th>
                        <th scope="col">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchaseOrder->details as $detail)
                        <tr>
                            <td class="font-medium text-ink">{{ $detail->nama_barang }}</td>
                            <td class="text-muted">{{ $detail->spesifikasi ?: '-' }}</td>
                            <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $detail->jumlah_pesan }} {{ $detail->satuan }}</td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">Rp{{ number_format((float) $detail->harga_beli, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) $detail->subtotal(), 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-border bg-surface-subtle">
                    <tr>
                        <th scope="row" colspan="4" class="px-4 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wider text-muted">Total Nilai PO</th>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right text-[13px] font-bold tabular-nums text-ink">Rp{{ number_format((float) $purchaseOrder->totalNilai(), 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-border/80 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-xs text-muted">Akses baca-saja. Purchase Order tidak memerlukan persetujuan Direktur dan bersifat permanen setelah diterbitkan.</p>
            <x-button :href="route('purchase-order.pdf', $purchaseOrder)" variant="secondary" target="_blank" rel="noopener">Unduh Purchase Order</x-button>
        </div>
    </x-card>
</x-app-layout>
