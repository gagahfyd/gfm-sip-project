@props([
    'kontrak',
    'documentUrl' => null,
    'paymentSchedule' => null,
    'paymentScheduleError' => null,
    'paymentScheduleResolved' => false,
])

@php
    $transaksi = $kontrak->transaksi;
    $isJasa = $transaksi->jenis_pengadaan === 'jasa';
    $resolvedPaymentSchedule = $paymentSchedule;
    $resolvedPaymentScheduleError = $paymentScheduleError;

    if (! $paymentScheduleResolved && $transaksi->skema_pembayaran === 'dp_lunas') {
        try {
            $resolvedPaymentSchedule = \App\Support\PaymentSchedule::forTransaction($transaksi);
        } catch (\DomainException $exception) {
            $resolvedPaymentScheduleError = $exception->getMessage();
        }
    }

    $schemeLabel = match ($transaksi->skema_pembayaran) {
        'lunas' => 'Lunas',
        'dp_lunas' => 'DP + Lunas',
        default => 'Belum Lengkap',
    };
    $schemeTone = match ($transaksi->skema_pembayaran) {
        'lunas', 'dp_lunas' => 'info',
        default => 'warning',
    };
@endphp

<x-card title="Informasi Kontrak">
    <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <dt class="text-xs font-medium text-muted">Nomor Kontrak</dt>
            <dd class="mt-0.5 break-all text-[13px] font-semibold tabular-nums text-ink">
                {{ $kontrak->nomor_kontrak ?: 'Belum diterbitkan' }}
            </dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Status Kontrak</dt>
            <dd class="mt-0.5">
                <x-kontrak-status :status="$kontrak->status_kontrak" />
            </dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Disetujui Oleh</dt>
            <dd class="mt-0.5 text-[13px] text-ink">{{ $kontrak->pengguna?->nama ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Tanggal Pengajuan</dt>
            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $kontrak->tanggal_pengajuan?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Tanggal Persetujuan</dt>
            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $kontrak->tanggal_persetujuan?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Tanggal Validasi</dt>
            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $kontrak->tanggal_validasi?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <dt class="text-xs font-medium text-muted">Dokumen Kontrak</dt>
            <dd class="mt-0.5 text-[13px] text-ink">
                @if ($documentUrl)
                    <a href="{{ $documentUrl }}" class="inline-flex items-center font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]">
                        Unduh dokumen kontrak
                    </a>
                @else
                    <span class="text-muted">Belum tersedia</span>
                @endif
            </dd>
        </div>
    </dl>
</x-card>

@if ($kontrak->catatan_penolakan && $kontrak->status_kontrak !== 'ditolak')
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] text-amber-900">
        <p class="font-semibold">Catatan penolakan sebelumnya</p>
        <p class="mt-0.5 whitespace-pre-line">{{ $kontrak->catatan_penolakan }}</p>
    </div>
@endif

@include('administrasi.transaksi-pengadaan._pricing-lock', ['kontrak' => $kontrak])

<x-card title="Informasi Transaksi">
    <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
            <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $transaksi->nomor_transaksi }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Nama Proyek</dt>
            <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi->nama_proyek }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Klien</dt>
            <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi->klien?->nama_perusahaan ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Jenis Pengadaan</dt>
            <dd class="mt-0.5 text-[13px] text-ink">{{ ucfirst($transaksi->jenis_pengadaan) }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Tanggal Transaksi</dt>
            <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_transaksi?->format('d/m/Y') ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Status Transaksi</dt>
            <dd class="mt-0.5">
                <x-status-badge :tone="$transaksi->status_transaksi === 'berjalan' ? 'info' : 'neutral'">
                    {{ ucfirst($transaksi->status_transaksi) }}
                </x-status-badge>
            </dd>
        </div>
    </dl>
</x-card>

<x-card title="Rincian Kebutuhan" description="Harga dan margin dihitung di backend dari data detail dan penawaran terpilih." :padded="false">
    @if ($transaksi->details->isEmpty())
        <div class="p-4 sm:p-5">
            <x-empty-state
                title="Belum ada detail kebutuhan"
                description="Tambahkan detail kebutuhan pada transaksi sebelum mengajukan kontrak."
            />
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="gfm-table">
                <thead>
                    <tr>
                        <th scope="col">Kebutuhan</th>
                        <th scope="col">Jumlah</th>
                        @unless ($isJasa)
                            <th scope="col">Vendor Terpilih</th>
                        @endunless
                        <th scope="col">Harga Beli</th>
                        <th scope="col">Markup</th>
                        <th scope="col">Harga Jual</th>
                        <th scope="col">Total Jual</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi->details as $detail)
                        @php
                            $selectedOffer = $detail->penawaranVendor->first();
                        @endphp
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $detail->nama_kebutuhan }}</p>
                                @if ($detail->posisi_tenaga_kerja)
                                    <p class="mt-0.5 text-xs text-muted">{{ $detail->posisi_tenaga_kerja }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                            @unless ($isJasa)
                                <td class="text-ink">
                                    {{ $selectedOffer?->vendor?->nama_vendor ?: 'Belum dipilih' }}
                                </td>
                            @endunless
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_beli, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">{{ number_format((float) $detail->persentase_markup, 2, ',', '.') }}%</td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_jual, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp {{ number_format($detail->totalHargaJual(), 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>

<x-card title="Ringkasan Nilai">
    <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-3">
        <div>
            <dt class="text-xs font-medium text-muted">Total Harga Beli</dt>
            <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_beli, 2, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Total Harga Jual</dt>
            <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_jual, 2, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-muted">Margin</dt>
            <dd class="mt-0.5 text-base font-bold tabular-nums text-ink">Rp {{ number_format($transaksi->margin(), 2, ',', '.') }}</dd>
        </div>
    </dl>
</x-card>

<x-card title="Jadwal Pembayaran" description="Skema dan jatuh tempo pembayaran bersumber dari transaksi pengadaan." :padded="false">
    <x-slot:actions>
        <x-status-badge :tone="$schemeTone">{{ $schemeLabel }}</x-status-badge>
    </x-slot:actions>

    @if ($transaksi->skema_pembayaran === 'lunas')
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
                        <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_jual, 2, ',', '.') }}</td>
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
                    <dt class="text-xs font-medium text-muted">Dasar Nilai Kontrak</dt>
                    <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_jual, 2, ',', '.') }}</dd>
                </div>
            </dl>
        </div>

        @if ($resolvedPaymentScheduleError !== null)
            <div class="space-y-3.5 p-4 sm:p-5">
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
                    {{ $resolvedPaymentScheduleError }}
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
        @elseif ($resolvedPaymentSchedule !== null)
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
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp {{ number_format((float) \App\Support\Money::toDecimal($resolvedPaymentSchedule['dpCents']), 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: 'Belum tersedia' }}</td>
                        </tr>
                        <tr>
                            <td class="font-medium text-ink">Sisa Pelunasan</td>
                            <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp {{ number_format((float) \App\Support\Money::toDecimal($resolvedPaymentSchedule['sisaCents']), 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-center tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: 'Belum tersedia' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @else
            <div class="space-y-3 p-4 sm:p-5">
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
                <p class="text-[13px] text-muted">Nominal DP dan sisa pelunasan tersedia setelah detail kebutuhan memiliki total harga jual.</p>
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
        <div role="status" class="p-4 text-[13px] text-muted sm:p-5">
            Data skema dan jadwal pembayaran pada transaksi ini belum lengkap.
        </div>
    @endif
</x-card>
