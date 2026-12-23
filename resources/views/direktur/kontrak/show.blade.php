@php
    $transaksi = $kontrak->transaksi;
    $documentUrl = $kontrak->file_kontrak
        ? route('direktur.kontrak.dokumen', $kontrak)
        : null;
    $pageTitle = $kontrak->nomor_kontrak ? 'Kontrak '.$kontrak->nomor_kontrak : 'Tinjau Kontrak';
@endphp

<x-app-layout :title="$pageTitle" :description="'Transaksi '.$transaksi->nomor_transaksi.' - '.$transaksi->nama_proyek">
    <x-slot:actions>
        <x-button :href="route('direktur.kontrak.index')" variant="secondary">Daftar Kontrak</x-button>
        <x-button :href="route('direktur.transaksi-pengadaan.show', $transaksi)" variant="secondary">Lihat Transaksi</x-button>
    </x-slot:actions>

    <x-validation-errors />

    <x-kontrak-summary
        :kontrak="$kontrak"
        :document-url="$documentUrl"
        :payment-schedule="$paymentSchedule"
        :payment-schedule-error="$paymentScheduleError"
        :payment-schedule-resolved="$paymentScheduleResolved"
    />

    <x-card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-muted">Unduh dokumen PDF kontrak untuk tinjauan atau arsip.</p>
            <x-button :href="route('direktur.kontrak.pdf', $kontrak)" variant="secondary" target="_blank" rel="noopener">Unduh Kontrak</x-button>
        </div>
    </x-card>

    @if ($kontrak->status_kontrak === 'diajukan')
        <x-card title="Keputusan Direktur" description="Tinjau informasi transaksi, rincian kebutuhan, nilai, dan margin sebelum memberikan keputusan.">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <section class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4">
                    <h3 class="text-[13px] font-semibold text-ink">Setujui Kontrak</h3>
                    <p class="mt-1 text-[13px] text-muted">Nomor kontrak tetap sama setelah disetujui. Data transaksi, harga, markup, dan jadwal pembayaran akan terkunci permanen.</p>
                    <form method="POST" action="{{ route('direktur.kontrak.setujui', $kontrak) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" onsubmit="return confirm('Setujui kontrak ini? Data transaksi dan nilai kontrak akan terkunci permanen.')" class="mt-3.5">
                        @csrf
                        <x-button type="submit" x-bind:disabled="submitting">
                            <span x-show="!submitting">Setujui Kontrak</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                        </x-button>
                    </form>
                </section>

                <section class="rounded-lg border border-red-200 bg-red-50/50 p-4">
                    <h3 class="text-[13px] font-semibold text-ink">Tolak Kontrak</h3>
                    <p class="mt-1 text-[13px] text-muted">Alasan penolakan wajib diisi agar Staf Administrasi dapat melakukan revisi.</p>
                    <form method="POST" action="{{ route('direktur.kontrak.tolak', $kontrak) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" onsubmit="return confirm('Tolak kontrak ini? Pastikan alasan penolakan sudah diisi.')" class="mt-3.5 space-y-3.5">
                        @csrf
                        <x-form-field label="Alasan Penolakan" name="catatan_penolakan" :required="true">
                            <textarea
                                id="catatan_penolakan"
                                name="catatan_penolakan"
                                rows="3"
                                required
                                placeholder="Jelaskan bagian kontrak yang perlu diperbaiki."
                                class="gfm-textarea"
                            >{{ old('catatan_penolakan') }}</textarea>
                        </x-form-field>

                        <x-button type="submit" variant="danger" x-bind:disabled="submitting">
                            <span x-show="!submitting">Tolak Kontrak</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                        </x-button>
                    </form>
                </section>
            </div>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'ditolak')
        <x-card title="Kontrak Ditolak">
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
                <p class="font-semibold">Alasan penolakan</p>
                <p class="mt-0.5 whitespace-pre-line">{{ $kontrak->catatan_penolakan ?: '-' }}</p>
            </div>
            <p class="mt-3 text-[13px] text-muted">Menunggu Staf Administrasi memperbaiki data transaksi dan mengajukan ulang kontrak ini.</p>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'disetujui')
        <x-card title="Kontrak Disetujui">
            <p class="text-[13px] text-muted">Kontrak disetujui pada {{ $kontrak->tanggal_persetujuan?->format('d/m/Y') ?: '-' }} dengan nomor {{ $kontrak->nomor_kontrak }}. Menunggu unggahan dokumen kontrak yang telah ditandatangani klien.</p>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'valid')
        <x-card title="Kontrak Valid">
            <p class="text-[13px] text-muted">Dokumen kontrak telah diunggah dan divalidasi pada {{ $kontrak->tanggal_validasi?->format('d/m/Y') ?: '-' }}. Kontrak dapat diunduh dari informasi kontrak di atas.</p>

            <div class="mt-4 border-t border-border/80 pt-4">
                @if ($kontrak->invoice)
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-[13px] font-semibold text-ink">Invoice {{ $kontrak->invoice->nomor_invoice }}</p>
                            @if ($transaksi->skema_pembayaran === 'dp_lunas')
                                <p class="mt-0.5 text-[13px] text-muted">Diterbitkan {{ $kontrak->invoice->tanggal_terbit?->format('d/m/Y') ?: '-' }}. Jadwal pembayaran: DP {{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: '-' }}, pelunasan {{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: '-' }}.</p>
                            @else
                                <p class="mt-0.5 text-[13px] text-muted">Diterbitkan {{ $kontrak->invoice->tanggal_terbit?->format('d/m/Y') ?: '-' }}. Jatuh tempo pelunasan {{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: '-' }}.</p>
                            @endif
                        </div>
                        <x-button :href="route('keuangan.invoice.show', $kontrak->invoice)" variant="secondary">Lihat Invoice</x-button>
                    </div>
                @else
                    <p class="text-[13px] text-muted">Invoice belum diterbitkan oleh Staf Administrasi.</p>
                @endif
            </div>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'dibatalkan')
        <x-card title="Kontrak Dibatalkan">
            <p class="text-[13px] text-muted">Kontrak ini telah dibatalkan dan tidak dapat diproses lebih lanjut.</p>
        </x-card>
    @endif
</x-app-layout>