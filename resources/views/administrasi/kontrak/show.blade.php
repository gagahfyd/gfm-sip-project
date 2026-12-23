@php
    $transaksi = $kontrak->transaksi;
    $documentUrl = $kontrak->file_kontrak
        ? route('administrasi.kontrak.dokumen', $kontrak)
        : null;
    $pageTitle = $kontrak->nomor_kontrak ? 'Kontrak '.$kontrak->nomor_kontrak : 'Kontrak Draft';
@endphp

<x-app-layout :title="$pageTitle" :description="'Transaksi '.$transaksi->nomor_transaksi.' - '.$transaksi->nama_proyek">
    <x-slot:actions>
        <x-button :href="route('administrasi.kontrak.index')" variant="secondary">Daftar Kontrak</x-button>
        <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Lihat Transaksi</x-button>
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
            <p class="text-xs text-muted">
                {{ in_array($kontrak->status_kontrak, ['disetujui', 'valid'], true)
                    ? 'Dokumen PDF kontrak telah memuat tanda tangan Direktur dan stempel PT Golden Fortune Makmur.'
                    : 'Pratinjau dokumen PDF kontrak berdasarkan data transaksi saat ini.' }}
            </p>
            <x-button :href="route('administrasi.kontrak.pdf', $kontrak)" variant="secondary" target="_blank" rel="noopener">
                {{ in_array($kontrak->status_kontrak, ['disetujui', 'valid'], true) ? 'Unduh Kontrak' : 'Pratinjau Kontrak' }}
            </x-button>
        </div>
    </x-card>

    @if ($kontrak->status_kontrak === 'draft')
        <x-card title="Ajukan Kontrak" description="Ajukan kontrak agar dapat ditinjau dan diputuskan oleh Direktur.">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="max-w-2xl text-[13px] text-muted">Pastikan seluruh detail kebutuhan dan jadwal pembayaran sudah benar. Setelah diajukan, data transaksi dikunci sampai Direktur memberikan keputusan.</p>
                <form method="POST" action="{{ route('administrasi.kontrak.ajukan', $kontrak) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" onsubmit="return confirm('Ajukan kontrak ini kepada Direktur?')">
                    @csrf
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Ajukan ke Direktur</span>
                        <span x-show="submitting" x-cloak>Mengajukan...</span>
                    </x-button>
                </form>
            </div>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'diajukan')
        <x-card title="Menunggu Persetujuan Direktur">
            <p class="text-[13px] text-muted">Kontrak telah diajukan pada {{ $kontrak->tanggal_pengajuan?->format('d/m/Y') ?: '-' }}. Data transaksi, harga, markup, dan jadwal pembayaran dikunci sampai Direktur memberikan keputusan.</p>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'ditolak')
        <x-card title="Kontrak Ditolak" description="Perbaiki data transaksi pengadaan yang menjadi dasar kontrak, lalu ajukan ulang kepada Direktur.">
            <div class="space-y-3.5">
                @if ($kontrak->catatan_penolakan)
                    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
                        <p class="font-semibold">Alasan penolakan</p>
                        <p class="mt-0.5 whitespace-pre-line">{{ $kontrak->catatan_penolakan }}</p>
                    </div>
                @endif

                <p class="max-w-2xl text-[13px] text-muted">Status kontrak tetap Ditolak selama proses revisi. Admin dapat memperbaiki transaksi, detail kebutuhan, penawaran vendor, harga, markup, serta jadwal pembayaran sebelum mengajukan ulang.</p>

                <div class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-center">
                    <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Perbaiki Data Transaksi</x-button>

                    <form method="POST" action="{{ route('administrasi.kontrak.ajukan', $kontrak) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" onsubmit="return confirm('Ajukan ulang kontrak ini kepada Direktur?')">
                        @csrf
                        <x-button type="submit" x-bind:disabled="submitting">
                            <span x-show="!submitting">Ajukan Ulang ke Direktur</span>
                            <span x-show="submitting" x-cloak>Mengajukan...</span>
                        </x-button>
                    </form>
                </div>
            </div>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'disetujui')
        <x-card title="Unggah Kontrak Bertanda Tangan" description="Unggah dokumen kontrak yang telah ditandatangani klien untuk menjadikan kontrak Valid.">
            <form method="POST" action="{{ route('administrasi.kontrak.unggah', $kontrak) }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-4">
                @csrf
                <x-form-field label="Dokumen Kontrak" name="file_kontrak" :required="true" hint="Format PDF, JPG, JPEG, atau PNG. Ukuran maksimal 10 MB.">
                    <input
                        id="file_kontrak"
                        name="file_kontrak"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        class="gfm-file-input"
                    >
                </x-form-field>

                <div class="flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="max-w-2xl text-xs text-muted">Dokumen disimpan secara privat dan hanya dapat diunduh oleh pengguna yang berwenang.</p>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Unggah dan Validasi Kontrak</span>
                        <span x-show="submitting" x-cloak>Mengunggah...</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'valid')
        <x-card title="Kontrak Valid">
            <p class="text-[13px] text-muted">Kontrak telah valid pada {{ $kontrak->tanggal_validasi?->format('d/m/Y') ?: '-' }}. Dokumen dapat diunduh dari informasi kontrak di atas.</p>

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
                        <div class="flex flex-wrap items-center gap-2">
                            <x-button :href="route('keuangan.invoice.show', $kontrak->invoice)" variant="secondary">Lihat Invoice</x-button>
                            @if ($transaksi->skema_pembayaran === 'dp_lunas' && $paymentSchedule !== null)
                                <x-button :href="route('keuangan.invoice.pdf', ['invoice' => $kontrak->invoice, 'tahap' => 'dp'])" variant="secondary" target="_blank" rel="noopener">PDF Invoice DP</x-button>
                                <x-button :href="route('keuangan.invoice.pdf', ['invoice' => $kontrak->invoice, 'tahap' => 'pelunasan'])" variant="secondary" target="_blank" rel="noopener">PDF Invoice Pelunasan</x-button>
                            @else
                                <x-button :href="route('keuangan.invoice.pdf', $kontrak->invoice)" variant="secondary" target="_blank" rel="noopener">Unduh PDF Invoice</x-button>
                            @endif
                        </div>
                    </div>
                @elseif (\App\Support\Money::toCents($transaksi->total_harga_jual) <= 0)
                    <p class="text-[13px] font-semibold text-ink">Invoice belum dapat diterbitkan</p>
                    <p class="mt-0.5 text-[13px] text-muted">Nilai tagihan transaksi masih Rp0. Lengkapi harga jual transaksi agar invoice dapat diterbitkan otomatis.</p>
                @else
                    <div>
                        <p class="text-[13px] font-semibold text-ink">Invoice diterbitkan otomatis</p>
                        <p class="mt-0.5 text-[13px] text-muted">Invoice diterbitkan secara otomatis ketika kontrak berstatus Valid dengan nilai transaksi lebih dari Rp0.</p>
                    </div>
                @endif
            </div>
        </x-card>
    @elseif ($kontrak->status_kontrak === 'dibatalkan')
        <x-card title="Kontrak Dibatalkan">
            <p class="text-[13px] text-muted">Kontrak ini telah dibatalkan dan tidak dapat diubah.</p>
        </x-card>
    @endif
</x-app-layout>