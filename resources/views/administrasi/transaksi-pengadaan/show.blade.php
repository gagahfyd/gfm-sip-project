@php
 $kontrak = $transaksi->kontrak;
 $isLocked = $kontrak?->isLocked() ?? false;
 $canManage = auth()->user()?->hasRole(\App\Enums\UserRole::ADMIN) ?? false;
 $isJasa = $transaksi->jenis_pengadaan === 'jasa';
    $contractTone = match ($kontrak?->status_kontrak) {
        'diajukan' => 'warning',
        'disetujui', 'valid' => 'success',
        'ditolak', 'dibatalkan' => 'danger',
        default => 'neutral',
    };
    $schemeLabel = match ($transaksi->skema_pembayaran) {
        'lunas' => 'Lunas',
        'dp_lunas' => 'DP + Lunas',
        default => 'Belum diatur',
    };
@endphp

<x-app-layout :title="$transaksi->nomor_transaksi" description="Detail informasi utama transaksi pengadaan.">
 <x-slot:actions>
 @if ($canManage)
 <x-button :href="route('administrasi.transaksi-pengadaan.index')" variant="secondary">Daftar Transaksi</x-button>
 @if ($kontrak)
 <x-button :href="route('administrasi.kontrak.show', $kontrak)" variant="secondary">Lihat Kontrak</x-button>
 @else
 <x-button :href="route('administrasi.kontrak.create', $transaksi)" variant="secondary">Buat Kontrak</x-button>
 @endif
 @if (! $isJasa && $kontrak?->status_kontrak === 'valid')
 <x-button :href="route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi])" variant="primary">Buat Purchase Order</x-button>
 @endif
 @if ($isJasa && $kontrak?->status_kontrak === 'valid')
 <x-button :href="route('administrasi.pks.create', ['transaksi' => $transaksi->id_transaksi])" variant="primary">Buat PKS</x-button>
 @endif
 @if (! $isLocked)
 <x-button :href="route('administrasi.transaksi-pengadaan.edit', $transaksi)">Edit</x-button>
 @endif
 @else
 <x-button :href="route('direktur.index')" variant="secondary">Beranda Direktur</x-button>
 @if ($kontrak && $kontrak->status_kontrak !== 'draft')
 <x-button :href="route('direktur.kontrak.show', $kontrak)" variant="secondary">Lihat Kontrak</x-button>
 @endif
 @endif
 </x-slot:actions>

 <x-card title="Informasi Transaksi">
 <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
 <div>
 <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
 <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $transaksi->nomor_transaksi }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Tanggal Transaksi</dt>
 <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_transaksi?->format('d/m/Y') }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Klien</dt>
 <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi->klien?->nama_perusahaan ?: '-' }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Nama Proyek</dt>
 <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $transaksi->nama_proyek }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Jenis Pengadaan</dt>
 <dd class="mt-0.5 text-[13px] text-ink">{{ ucfirst($transaksi->jenis_pengadaan) }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Status Transaksi</dt>
 <dd class="mt-0.5">
 @php
 $transaksiStatusTone = match ($transaksi->status_transaksi) {
 'selesai' => 'success',
 'diproses', 'berjalan' => 'info',
 'dibatalkan' => 'danger',
 default => 'neutral',
 };
 @endphp
 <x-status-badge :tone="$transaksiStatusTone">
 {{ ucfirst($transaksi->status_transaksi) }}
 </x-status-badge>
 </dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Status Kontrak</dt>
 <dd class="mt-0.5">
 @if ($kontrak)
 <x-status-badge :tone="$contractTone">{{ ucfirst($kontrak->status_kontrak) }}</x-status-badge>
 @else
 <span class="text-[13px] text-muted">Belum ada kontrak</span>
 @endif
 </dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Dibuat Oleh</dt>
 <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi->pengguna?->nama ?: '-' }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Jumlah Detail / Waktu Dibuat</dt>
 <dd class="mt-0.5 text-[13px] tabular-nums text-ink">
 {{ $transaksi->details_count }} item · {{ $transaksi->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Data historis' }}
 </dd>
 </div>
 <div class="sm:col-span-2 lg:col-span-3">
 <dt class="text-xs font-medium text-muted">Deskripsi</dt>
 <dd class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $transaksi->deskripsi ?: '-' }}</dd>
 </div>
 </dl>
 </x-card>

 <x-card title="Skema Pembayaran">
 <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
 <div>
 <dt class="text-xs font-medium text-muted">Skema</dt>
 <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $schemeLabel }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Jatuh Tempo Pelunasan</dt>
 <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?? '-' }}</dd>
 </div>

 @if ($transaksi->skema_pembayaran === 'dp_lunas')
 <div>
 <dt class="text-xs font-medium text-muted">Persentase DP</dt>
 <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->persentase_dp !== null ? $transaksi->persentase_dp.'%' : '-' }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Jatuh Tempo DP</dt>
 <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?? '-' }}</dd>
 </div>
 @endif
 </dl>

 @if ($paymentScheduleError)
 <p class="mt-3.5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]" role="alert">
 {{ $paymentScheduleError }}
 </p>
 @elseif ($transaksi->skema_pembayaran === 'dp_lunas' && $paymentSchedule)
 <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3.5 border-t border-border/80 pt-4 sm:grid-cols-2">
 <div>
 <dt class="text-xs font-medium text-muted">Nominal DP</dt>
 <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">
 Rp {{ number_format((float) \App\Support\Money::toDecimal($paymentSchedule['dpCents']), 2, ',', '.') }}
 </dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Sisa Pelunasan</dt>
 <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">
 Rp {{ number_format((float) \App\Support\Money::toDecimal($paymentSchedule['sisaCents']), 2, ',', '.') }}
 </dd>
 </div>
 </dl>
 @elseif ($transaksi->skema_pembayaran === 'dp_lunas')
 <p class="mt-3.5 text-[13px] text-muted">Nominal DP tersedia setelah detail kebutuhan memiliki total harga jual.</p>
 @endif

 @if ($transaksi->skema_pembayaran === null)
 <p class="mt-3.5 text-[13px] text-muted">Transaksi historis ini belum memiliki skema pembayaran.</p>
 @endif
 </x-card>

 @if ($kontrak)
 @include('administrasi.transaksi-pengadaan._pricing-lock', ['kontrak' => $kontrak])
 @endif

 <x-card title="Nilai Transaksi">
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

 <x-card :padded="false" title="Detail Kebutuhan" description="Daftar kebutuhan barang atau jasa pada transaksi ini.">
 @if ($canManage && ! $isLocked)
 <x-slot:actions>
 <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi)" size="sm">Tambah Detail</x-button>
 </x-slot:actions>
 @endif

 @if ($transaksi->details->isEmpty())
 <div class="p-4 sm:p-5">
 <x-empty-state
 title="Belum ada detail kebutuhan"
 :description="$isLocked ? 'Tidak ada detail yang dapat diubah selama kontrak dikunci.' : 'Tambahkan detail agar harga dan total transaksi dapat dihitung.'"
 />
 </div>
 @else
 <div class="overflow-x-auto">
 <table class="gfm-table">
 <thead>
 <tr>
 <th scope="col" class="text-center">Kebutuhan</th>
 @if (! $isJasa)
 <th scope="col" class="text-center">Penawaran Vendor</th>
 @endif
 <th scope="col" class="text-center">{{ $isJasa ? 'Jumlah Tenaga Kerja' : 'Jumlah' }}</th>
 <th scope="col" class="text-center">Harga Beli</th>
 <th scope="col" class="text-center">Markup</th>
 <th scope="col" class="text-center">Harga Jual</th>
 @if ($canManage)
 <th scope="col" class="text-center">Aksi</th>
 @endif
 </tr>
 </thead>
 <tbody>
 @foreach ($transaksi->details as $detail)
 <tr>
 <td>
 @if ($canManage)
 <a href="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]) }}" class="font-medium text-ink hover:underline">
 {{ $detail->nama_kebutuhan }}
 </a>
 @else
 <a href="{{ route('direktur.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]) }}" class="font-medium text-ink hover:underline">
 {{ $detail->nama_kebutuhan }}
 </a>
 @endif
 @if ($isJasa && $detail->posisi_tenaga_kerja)
 <p class="mt-0.5 max-w-xs truncate text-xs text-muted" title="{{ $detail->posisi_tenaga_kerja }}">Posisi: {{ $detail->posisi_tenaga_kerja }}</p>
 @endif
 @if ($detail->spesifikasi)
 <p class="mt-0.5 max-w-xs truncate text-xs text-muted" title="{{ $detail->spesifikasi }}">{{ $detail->spesifikasi }}</p>
 @endif
 </td>
 @if (! $isJasa)
 @php
 $selectedOffer = $detail->penawaranVendor->first();
 $offerCount = (int) ($detail->penawaran_vendor_count ?? 0);
 @endphp
 <td class="whitespace-nowrap text-center">
 @if ($selectedOffer)
 <x-status-badge tone="success">{{ $selectedOffer->vendor?->nama_vendor ?: 'Dipilih' }}</x-status-badge>
 @else
 <x-status-badge tone="warning">Belum dipilih</x-status-badge>
 @if ($offerCount > 0)
 <p class="mt-0.5 text-[11px] tabular-nums text-muted">{{ $offerCount }} penawaran</p>
 @endif
 @endif
 </td>
 @endif
 <td class="whitespace-nowrap text-center tabular-nums text-ink">
 {{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}
 </td>
 <td class="whitespace-nowrap text-right tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_beli, 2, ',', '.') }}</td>
 <td class="whitespace-nowrap text-right tabular-nums text-ink">{{ number_format((float) $detail->persentase_markup, 2, ',', '.') }}%</td>
 <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_jual, 2, ',', '.') }}</td>
 @if ($canManage)
 <td class="whitespace-nowrap text-center">
 <div class="inline-flex items-center justify-center gap-1.5">
 @if (! $isJasa && ! $isLocked)
 <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]).'#penawaran'" variant="primary" size="sm">Kelola Penawaran</x-button>
 @endif
 <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary" size="sm">Detail</x-button>
 @if (! $isLocked)
 <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail])" variant="secondary" size="sm">Edit</x-button>
 @else
 <x-status-badge tone="warning">Terkunci</x-status-badge>
 @endif
 </div>
 </td>
 @endif
 </tr>
 @endforeach
 </tbody>
 </table>
 </div>
 @endif
 </x-card>
</x-app-layout>
