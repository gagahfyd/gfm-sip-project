@php
    $pembayaran = $kuitansi->pembayaran;
    $invoice = $pembayaran?->invoice;
    $transaksi = $invoice?->kontrak?->transaksi;
@endphp

<x-app-layout :title="$kuitansi->nomor_kuitansi" :description="'Kuitansi pembayaran invoice '.($invoice?->nomor_invoice ?: '-')">
    <x-slot:actions>
        <x-button :href="route('keuangan.kuitansi.index')" variant="secondary">Daftar Kuitansi</x-button>
        @if ($invoice)
            <x-button :href="route('keuangan.invoice.show', $invoice)">Lihat Invoice</x-button>
        @endif
    </x-slot:actions>

    <x-card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Jumlah Diterima</p>
                <p class="mt-0.5 text-xl font-bold tabular-nums tracking-tight text-ink">Rp{{ number_format((float) $kuitansi->jumlah_pembayaran, 2, ',', '.') }}</p>
            </div>
            <p class="text-[13px] font-medium tabular-nums text-muted">{{ $kuitansi->nomor_kuitansi }}</p>
        </div>

        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3.5 border-t border-border/80 pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Terbit</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $kuitansi->tanggal_terbit?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Pembayaran</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $pembayaran?->tanggal_pembayaran?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Metode Pembayaran</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $pembayaran?->metodePembayaranLabel() ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Invoice</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $invoice?->nomor_invoice ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Kontrak</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $invoice?->kontrak?->nomor_kontrak ?: '-' }}</dd>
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
                <dt class="text-xs font-medium text-muted">Bukti Pembayaran</dt>
                <dd class="mt-0.5 text-[13px] text-ink">
                    @if ($pembayaran?->file_bukti_pembayaran)
                        <a
                            href="{{ route('keuangan.pembayaran.bukti', $pembayaran) }}"
                            class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                            Unduh Bukti Pembayaran
                        </a>
                    @else
                        <span class="text-muted">Bukti belum tersedia</span>
                    @endif
                </dd>
            </div>
        </dl>

        @if ($pembayaran?->keterangan)
            <div class="mt-4 border-t border-border/80 pt-3.5">
                <p class="text-xs font-medium text-muted">Keterangan</p>
                <p class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $pembayaran->keterangan }}</p>
            </div>
        @endif

        <div class="mt-4 flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-muted">Kuitansi ini dibuat otomatis saat pembayaran dicatat dan tidak dapat diubah.</p>
            <x-button
                :href="route('keuangan.kuitansi.pdf', $kuitansi)"
                variant="secondary"
                target="_blank"
                rel="noopener"
            >
                Unduh Kuitansi
            </x-button>
        </div>
    </x-card>
</x-app-layout>