@php
    $transaksi = $invoice->kontrak?->transaksi;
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
@endphp

<x-app-layout title="Catat Pembayaran" :description="'Invoice '.$invoice->nomor_invoice.' - '.($transaksi?->nama_proyek ?: '-')">
    <x-slot:actions>
        <x-button :href="route('keuangan.invoice.show', $invoice)" variant="secondary">Kembali ke Invoice</x-button>
    </x-slot:actions>

    <x-card title="Ringkasan Tagihan">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted">Total Tagihan</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_tagihan, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Terbayar</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_terbayar, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Sisa Tagihan</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">Rp{{ number_format((float) $remaining, 2, ',', '.') }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Jadwal Pembayaran" description="Skema dan jatuh tempo pembayaran bersumber dari transaksi pengadaan." :padded="false">
        <x-slot:actions>
            <x-status-badge :tone="$schemeTone">{{ $schemeLabel }}</x-status-badge>
        </x-slot:actions>

        @if ($transaksi === null)
            <div class="p-5 sm:p-6">
                <p class="text-sm text-muted">Data transaksi pengadaan tidak tersedia untuk invoice ini.</p>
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
                <div role="status" class="border-t border-gray-100 px-5 py-4 text-sm text-amber-800 sm:px-6">
                    Tanggal jatuh tempo pelunasan belum tersedia pada transaksi pengadaan.
                </div>
            @endif
        @elseif ($transaksi->skema_pembayaran === 'dp_lunas')
            @if ($paymentScheduleError !== null)
                <div class="space-y-4 p-5 sm:p-6">
                    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]">
                        {{ $paymentScheduleError }}
                    </div>
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo DP</dt>
                            <dd class="mt-1 text-sm tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo Pelunasan</dt>
                            <dd class="mt-1 text-sm tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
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
                <div class="p-5 sm:p-6">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo DP</dt>
                            <dd class="mt-1 text-sm tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Jatuh Tempo Pelunasan</dt>
                            <dd class="mt-1 text-sm tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</dd>
                        </div>
                    </dl>
                </div>
            @endif
        @else
            <div class="p-5 sm:p-6">
                <p class="text-sm text-muted">Jadwal pembayaran belum ditetapkan pada transaksi pengadaan.</p>
            </div>
        @endif
    </x-card>

    <x-card title="Formulir Pembayaran" description="Nominal dan status invoice dihitung ulang oleh sistem saat pembayaran disimpan.">
        <form method="POST" action="{{ route('keuangan.pembayaran.store', $invoice) }}" enctype="multipart/form-data" class="space-y-5" x-data="{ submitting: false }" x-on:submit="submitting = true">
            @csrf
            <input type="hidden" name="token_idempotensi" value="{{ $token }}">

            @error('token_idempotensi')
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]">
                    {{ $message }}
                </div>
            @enderror

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Tanggal Pembayaran" name="tanggal_pembayaran" required>
                    <input
                        id="tanggal_pembayaran"
                        name="tanggal_pembayaran"
                        type="date"
                        value="{{ old('tanggal_pembayaran', now('Asia/Jakarta')->toDateString()) }}"
                        required
                        class="gfm-input tabular-nums"
                    >
                </x-form-field>

                <x-form-field label="Jumlah Pembayaran" name="jumlah_pembayaran" required hint="Maksimal Rp{{ number_format((float) $remaining, 2, ',', '.') }}. Gunakan koma untuk desimal (maksimal 2 angka).">
                    <x-rupiah-input
                        name="jumlah_pembayaran"
                        :value="old('jumlah_pembayaran')"
                        :required="true"
                    />
                </x-form-field>

                <x-form-field label="Metode Pembayaran" name="metode_pembayaran" required>
                    <select
                        id="metode_pembayaran"
                        name="metode_pembayaran"
                        required
                        class="gfm-input"
                    >
                        <option value="" disabled @selected(old('metode_pembayaran') === null)>Pilih metode pembayaran</option>
                        <option value="cash" @selected(old('metode_pembayaran') === 'cash')>Tunai</option>
                        <option value="transfer_bank" @selected(old('metode_pembayaran') === 'transfer_bank')>Transfer Bank</option>
                    </select>
                </x-form-field>

                <x-form-field label="Bukti Pembayaran" name="file_bukti_pembayaran" required hint="Format PDF, JPG, JPEG, atau PNG. Ukuran maksimal 5 MB. Disimpan secara privat.">
                    <input
                        id="file_bukti_pembayaran"
                        name="file_bukti_pembayaran"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        class="gfm-file-input"
                    >
                </x-form-field>

                <x-form-field label="Keterangan" name="keterangan" class="sm:col-span-2" hint="Opsional. Catatan internal untuk pembayaran ini.">
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="3"
                        class="gfm-textarea"
                    >{{ old('keterangan') }}</textarea>
                </x-form-field>
            </div>

            <div class="flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-muted">Kuitansi dibuat otomatis dengan nominal yang sama setelah pembayaran tersimpan.</p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <x-button :href="route('keuangan.invoice.show', $invoice)" variant="secondary">Kembali ke Invoice</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Pembayaran</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </div>
        </form>
    </x-card>
</x-app-layout>