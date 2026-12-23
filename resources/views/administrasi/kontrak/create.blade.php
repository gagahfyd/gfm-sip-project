@php
    $isBarang = $transaksi->jenis_pengadaan === 'barang';
    $totalDetails = $transaksi->details->count();
    $selectedDetails = $transaksi->details->filter(
        fn ($detail) => $detail->penawaranVendor->count() === 1
    )->count();
@endphp

<x-app-layout title="Buat Kontrak">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Kembali ke Transaksi</x-button>
    </x-slot:actions>

    <x-card title="Transaksi Pengadaan">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ $transaksi->nomor_transaksi }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nama Proyek</dt>
                <dd class="mt-1 text-sm text-ink">{{ $transaksi->nama_proyek }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Klien</dt>
                <dd class="mt-1 text-sm text-ink">{{ $transaksi->klien?->nama_perusahaan ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Jenis Pengadaan</dt>
                <dd class="mt-1 text-sm text-ink">{{ ucfirst($transaksi->jenis_pengadaan) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Harga Beli</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_beli, 2, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Total Harga Jual</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">Rp {{ number_format((float) $transaksi->total_harga_jual, 2, ',', '.') }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Kesiapan Kontrak" description="Draft dapat dibuat sekarang. Pengajuan ke Direktur baru dapat dilakukan setelah kebutuhan siap.">
        <div class="space-y-4">
            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-muted">Jumlah Detail Kebutuhan</dt>
                    <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ $totalDetails }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-muted">{{ $isBarang ? 'Detail dengan Tepat Satu Vendor Terpilih' : 'Kesiapan Data Jasa' }}</dt>
                    <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ $isBarang ? $selectedDetails.' dari '.$totalDetails : ($totalDetails > 0 ? 'Siap diajukan' : 'Belum ada detail') }}</dd>
                </div>
            </dl>

            @if ($isBarang && ($totalDetails === 0 || $selectedDetails !== $totalDetails))
                <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] text-amber-900">
                    <p class="font-semibold">Pengajuan kontrak belum siap</p>
                    <p class="mt-0.5">Setiap detail kebutuhan barang harus memiliki tepat satu penawaran vendor yang dipilih sebelum kontrak dapat diajukan ke Direktur.</p>
                </div>
            @endif

            @if ($isBarang && $totalDetails > 0)
                <div class="overflow-x-auto rounded-lg border border-border">
                    <table class="gfm-table">
                        <thead>
                            <tr>
                                <th scope="col">Kebutuhan</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Vendor Terpilih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transaksi->details as $detail)
                                <tr>
                                    <td class="text-ink">{{ $detail->nama_kebutuhan }}</td>
                                    <td class="whitespace-nowrap text-right tabular-nums text-ink">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                                    <td class="text-ink">
                                        @if ($detail->penawaranVendor->first()?->vendor?->nama_vendor)
                                            {{ $detail->penawaranVendor->first()->vendor->nama_vendor }}
                                        @else
                                            <a
                                                href="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]) }}#penawaran"
                                                class="font-medium text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]"
                                            >
                                                Belum dipilih (Kelola Penawaran)
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('administrasi.kontrak.store', $transaksi) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                @csrf
                <p class="text-xs text-muted">Nomor kontrak dibuat otomatis saat draft kontrak dibuat.</p>
                <div class="flex items-center gap-2">
                    <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Buat Draft Kontrak</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </div>
    </x-card>
</x-app-layout>
