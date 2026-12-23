@php
 $isLocked = $transaksi->kontrak?->isLocked() ?? false;
 $isJasa = $transaksi->jenis_pengadaan === 'jasa';
$canManage = auth()->user()?->hasRole(\App\Enums\UserRole::ADMIN) ?? false;
@endphp

<x-app-layout :title="$detail->nama_kebutuhan" :description="'Detail kebutuhan pada transaksi ' . $transaksi->nomor_transaksi . '.'">
 <x-slot:actions>
 @if ($canManage)
 <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Kembali ke Transaksi</x-button>
 @if (! $isLocked)
 <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail])">Edit</x-button>
 @endif
 @else
 <x-button :href="route('direktur.transaksi-pengadaan.show', $transaksi)" variant="secondary">Kembali ke Transaksi</x-button>
 @endif
 </x-slot:actions>

 <x-card title="Informasi Kebutuhan">
 <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-3">
 <div class="sm:col-span-2">
 <dt class="text-xs font-medium text-muted">Nama Kebutuhan</dt>
 <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $detail->nama_kebutuhan }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">{{ $isJasa ? 'Jumlah Tenaga Kerja' : 'Jumlah' }}</dt>
 <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}</dd>
 </div>
 @if ($isJasa)
 <div class="sm:col-span-2 lg:col-span-3">
 <dt class="text-xs font-medium text-muted">Posisi/Kebutuhan Tenaga Kerja</dt>
 <dd class="mt-0.5 text-[13px] text-ink">{{ $detail->posisi_tenaga_kerja ?: '-' }}</dd>
 </div>
 @endif
 <div class="sm:col-span-2 lg:col-span-3">
 <dt class="text-xs font-medium text-muted">Spesifikasi</dt>
 <dd class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $detail->spesifikasi ?: '-' }}</dd>
 </div>
 <div class="sm:col-span-2 lg:col-span-3">
 <dt class="text-xs font-medium text-muted">Keterangan</dt>
 <dd class="mt-0.5 whitespace-pre-line text-[13px] text-ink">{{ $detail->keterangan ?: '-' }}</dd>
 </div>
 </dl>
 </x-card>

 @if ($transaksi->kontrak)
 @include('administrasi.transaksi-pengadaan._pricing-lock', ['kontrak' => $transaksi->kontrak])
 @endif

 <x-card title="Harga Detail">
 <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-3 lg:grid-cols-5">
 <div>
 <dt class="text-xs font-medium text-muted">Harga Beli per Satuan</dt>
 <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_beli, 2, ',', '.') }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Persentase Markup</dt>
 <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ number_format((float) $detail->persentase_markup, 2, ',', '.') }}%</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Harga Jual per Satuan</dt>
 <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">Rp {{ number_format((float) $detail->harga_jual, 2, ',', '.') }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Total Harga Beli</dt>
 <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp {{ number_format($detail->totalHargaBeli(), 2, ',', '.') }}</dd>
 </div>
 <div>
 <dt class="text-xs font-medium text-muted">Total Harga Jual</dt>
 <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">Rp {{ number_format($detail->totalHargaJual(), 2, ',', '.') }}</dd>
 </div>
 </dl>
 </x-card>

 @if (! $isJasa)
 @include('administrasi.transaksi-pengadaan.detail-pengadaan._penawaran')
@endif

 @if ($canManage && ! $isLocked)

    <x-card title="Hapus Detail" description="Penghapusan ditolak otomatis jika detail sudah memiliki penawaran vendor atau detail purchase order.">
 <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]) }}" onsubmit="return confirm('Yakin ingin menghapus detail ini?')">
 @csrf
 @method('DELETE')
 <x-button type="submit" variant="danger">Hapus Detail</x-button>
 </form>
 </x-card>
 @endif
</x-app-layout>
