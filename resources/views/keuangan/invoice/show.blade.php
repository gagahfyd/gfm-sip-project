@php
    $transaksi = $invoice->kontrak?->transaksi;
    $statusLabel = match ($invoice->status_invoice) {
        'belum_dibayar' => 'Belum Dibayar',
        'dibayar_sebagian' => 'Dibayar Sebagian',
        'lunas' => 'Lunas',
        default => $invoice->status_invoice,
    };
    $statusTone = match ($invoice->status_invoice) {
        'belum_dibayar' => 'warning',
        'dibayar_sebagian' => 'info',
        'lunas' => 'success',
        default => 'neutral',
    };
    $schemeLabel = match ($transaksi?->skema_pembayaran) {
        'lunas' => 'Lunas',
        'dp_lunas' => 'DP + Lunas',
        default => 'Belum ditetapkan',
    };
    $schemeTone = match ($transaksi?->skema_pembayaran) {
        'lunas' => 'neutral',
        'dp_lunas' => 'info',
        default => 'warning',
    };
    $remaining = max(0, \App\Support\Money::toCents($invoice->total_tagihan) - \App\Support\Money::toCents($invoice->total_terbayar));
@endphp

<x-app-layout :title="$invoice->nomor_invoice" :description="'Invoice transaksi '.($transaksi?->nomor_transaksi ?: '-').' - '.($transaksi?->nama_proyek ?: '-')">
    <x-slot:actions>
        <x-button :href="route('keuangan.invoice.index')" variant="secondary">Daftar Invoice</x-button>
        @if ($canRecordPayment)
            <x-button :href="route('keuangan.pembayaran.create', $invoice)">Catat Pembayaran</x-button>
        @endif
    </x-slot:actions>

    <x-card title="Ringkasan Invoice">
        <x-slot:actions>
            <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Invoice</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $invoice->nomor_invoice }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Terbit</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $invoice->tanggal_terbit?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Skema Pembayaran</dt>
                <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $schemeLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Tagihan</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_tagihan, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Terbayar</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_terbayar, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Sisa Tagihan</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp{{ number_format((float) \App\Support\Money::toDecimal($remaining), 2, ',', '.') }}</dd>
            </div>
        </dl>

        <div class="mt-4 flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-muted">Dokumen PDF invoice dihasilkan dari data tagihan dan jadwal pembayaran transaksi.</p>
            <div class="flex flex-wrap items-center gap-2">
                @if ($transaksi?->skema_pembayaran === 'dp_lunas' && $paymentSchedule !== null)
                    <x-button :href="route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'dp'])" variant="secondary" target="_blank" rel="noopener">Unduh Invoice DP</x-button>
                    <x-button :href="route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'pelunasan'])" variant="secondary" target="_blank" rel="noopener">Unduh Invoice Pelunasan</x-button>
                @else
                    <x-button :href="route('keuangan.invoice.pdf', $invoice)" variant="secondary" target="_blank" rel="noopener">Unduh Invoice</x-button>
                @endif
            </div>
        </div>
    </x-card>

    <x-card title="Jadwal Pembayaran" description="Skema dan jatuh tempo pembayaran bersumber dari transaksi pengadaan." :padded="false">
        <x-slot:actions>
            <x-status-badge :tone="$schemeTone">{{ $schemeLabel }}</x-status-badge>
        </x-slot:actions>

        @if ($transaksi === null)
            <div class="p-4 sm:p-5">
                <p class="text-[13px] text-muted">Data transaksi pengadaan tidak tersedia untuk invoice ini.</p>
            </div>
        @elseif ($transaksi->skema_pembayaran === 'lunas')
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Tahap Pembayaran</th>
                            <th scope="col">Nominal</th>
                            <th scope="col" class="text-center">Jatuh Tempo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-medium text-ink">Pelunasan (Lunas)</td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_tagihan, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if ($transaksi->tanggal_jatuh_tempo_pelunasan === null)
                <div role="status" class="border-t border-border/80 px-4 py-3 text-[13px] text-amber-800 sm:px-5">
                    Tanggal jatuh tempo pelunasan belum tersedia pada transaksi pengadaan.
                </div>
            @endif
        @elseif ($transaksi->skema_pembayaran === 'dp_lunas')
            @php
                $dpDateMissing = $transaksi->tanggal_jatuh_tempo_dp === null || $transaksi->tanggal_jatuh_tempo_pelunasan === null;
                $dpDateInvalidOrder = ! $dpDateMissing && $transaksi->tanggal_jatuh_tempo_dp->gte($transaksi->tanggal_jatuh_tempo_pelunasan);
            @endphp

            <div class="border-b border-border/80 px-4 py-3.5 sm:px-5">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium text-muted">Skema</dt>
                        <dd class="mt-0.5 text-[13px] font-semibold text-ink">DP + Lunas</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Persentase DP</dt>
                        <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $transaksi->persentase_dp !== null ? $transaksi->persentase_dp.'%' : 'Belum tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Dasar Nilai Tagihan</dt>
                        <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_tagihan, 2, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            @if ($paymentScheduleError !== null)
                <div class="space-y-3.5 p-4 sm:p-5">
                    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
                        {{ $paymentScheduleError }}
                    </div>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo DP</dt>
                            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo Pelunasan</dt>
                            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                    </dl>
                </div>
            @elseif ($paymentSchedule !== null)
                <div class="overflow-x-auto">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Tahap Pembayaran</th>
                                <th scope="col">Nominal</th>
                                <th scope="col" class="text-center">Jatuh Tempo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-medium text-ink">DP ({{ $transaksi->persentase_dp }}%)</td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) \App\Support\Money::toDecimal($paymentSchedule['dpCents']), 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-ink">Sisa Pelunasan</td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) \App\Support\Money::toDecimal($paymentSchedule['sisaCents']), 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-4 sm:p-5">
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo DP</dt>
                            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo Pelunasan</dt>
                            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                    </dl>
                </div>
            @endif

            @if ($dpDateMissing)
                <div role="status" class="border-t border-border/80 px-4 py-3 text-[13px] text-amber-800 sm:px-5">
                    Tanggal jatuh tempo DP atau pelunasan belum lengkap pada transaksi pengadaan.
                </div>
            @elseif ($dpDateInvalidOrder)
                <div role="alert" class="border-t border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C] sm:px-5">
                    Tanggal jatuh tempo DP harus lebih awal daripada tanggal jatuh tempo pelunasan.
                </div>
            @endif
        @else
            <div class="p-4 sm:p-5">
                <p class="text-[13px] text-muted">Jadwal pembayaran belum ditetapkan pada transaksi pengadaan.</p>
            </div>
        @endif
    </x-card>

    <x-card title="Informasi Kontrak" description="Kontrak sumber invoice ini.">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Kontrak</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">
                    @if ($kontrakUrl !== null && $invoice->kontrak?->nomor_kontrak)
                        <a
                            href="{{ $kontrakUrl }}"
                            class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                            {{ $invoice->kontrak->nomor_kontrak }}
                        </a>
                    @else
                        {{ $invoice->kontrak?->nomor_kontrak ?: '-' }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">
                    @if ($transaksiUrl !== null && $transaksi?->nomor_transaksi)
                        <a
                            href="{{ $transaksiUrl }}"
                            class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                            {{ $transaksi->nomor_transaksi }}
                        </a>
                    @else
                        {{ $transaksi?->nomor_transaksi ?: '-' }}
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
        </dl>
    </x-card>

    <x-card title="Riwayat Pembayaran" description="Pembayaran yang tercatat untuk invoice ini." :padded="$invoice->pembayaran->isEmpty()">
        @if ($invoice->pembayaran->isEmpty())
            <x-empty-state
                title="Belum ada pembayaran"
                description="Pembayaran dan kuitansi akan tercatat setelah Staf Administrasi menyimpan pembayaran pertama."
            >
                @if ($canRecordPayment)
                    <x-slot:action>
                        <x-button :href="route('keuangan.pembayaran.create', $invoice)">Catat Pembayaran</x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Tanggal</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Metode</th>
                            <th scope="col">Kuitansi</th>
                            <th scope="col">Bukti Pembayaran</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->pembayaran as $pembayaran)
                            @php
                                $rowHasError = (int) old('proof_pembayaran_id') === (int) $pembayaran->id_pembayaran
                                    && $errors->has('file_bukti_pembayaran');
                            @endphp
                            <tr class="align-top">
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">{{ $pembayaran->tanggal_pembayaran?->format('d/m/Y') ?: '-' }}</td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) $pembayaran->jumlah_pembayaran, 2, ',', '.') }}</td>
                                <td class="text-ink">{{ $pembayaran->metodePembayaranLabel() }}</td>
                                <td class="whitespace-nowrap tabular-nums text-muted">{{ $pembayaran->kuitansi?->nomor_kuitansi ?: '-' }}</td>
                                <td>
                                    <div class="space-y-2.5" x-data="{ open: @js($rowHasError), submitting: false }">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($pembayaran->file_bukti_pembayaran)
                                                <x-button :href="route('keuangan.pembayaran.bukti', $pembayaran)" variant="secondary" size="sm">
                                                    Unduh Bukti
                                                </x-button>
                                            @else
                                                <span class="text-xs text-muted">Bukti belum tersedia</span>
                                            @endif

                                            @if ($canManageProof)
                                                <x-button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    x-on:click="open = ! open"
                                                    x-bind:aria-expanded="open.toString()"
                                                >
                                                    {{ $pembayaran->file_bukti_pembayaran ? 'Ganti Bukti' : 'Unggah Bukti' }}
                                                </x-button>
                                            @endif
                                        </div>

                                        @if ($canManageProof)
                                            <form
                                                x-show="open"
                                                x-cloak
                                                method="POST"
                                                action="{{ route('keuangan.pembayaran.bukti.store', $pembayaran) }}"
                                                enctype="multipart/form-data"
                                                x-on:submit="submitting = true"
                                                class="gfm-subpanel space-y-2.5"
                                            >
                                                @csrf
                                                <input type="hidden" name="proof_pembayaran_id" value="{{ $pembayaran->id_pembayaran }}">

                                                <div class="space-y-1">
                                                    <label for="file_bukti_pembayaran_{{ $pembayaran->id_pembayaran }}" class="block text-xs font-medium text-ink">
                                                        Berkas Bukti Pembayaran
                                                        <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                                                        <span class="sr-only">(wajib)</span>
                                                    </label>
                                                    <input
                                                        id="file_bukti_pembayaran_{{ $pembayaran->id_pembayaran }}"
                                                        name="file_bukti_pembayaran"
                                                        type="file"
                                                        accept=".pdf,.jpg,.jpeg,.png"
                                                        required
                                                        class="gfm-file-input"
                                                    >
                                                    <p class="text-xs text-muted">Format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.</p>
                                                    @if ($rowHasError)
                                                        @error('file_bukti_pembayaran')
                                                            <p class="text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                                                        @enderror
                                                    @endif
                                                </div>

                                                <div class="flex flex-wrap items-center gap-2">
                                                    <x-button type="submit" size="sm" x-bind:disabled="submitting">
                                                        <span x-show="!submitting">Simpan Bukti</span>
                                                        <span x-show="submitting" x-cloak>Mengunggah...</span>
                                                    </x-button>
                                                    <x-button type="button" variant="secondary" size="sm" x-on:click="open = false">
                                                        Tutup
                                                    </x-button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    @if ($pembayaran->kuitansi)
                                        <x-button :href="route('keuangan.kuitansi.show', $pembayaran->kuitansi)" variant="secondary" size="sm">Lihat Kuitansi</x-button>
                                    @else
                                        <span class="text-xs text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>