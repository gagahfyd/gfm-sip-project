@php
    $selectedOffer = $detail->penawaranVendor->first(fn ($item) => $item->isSelected());
    $hasSelectedOffer = $selectedOffer !== null;
    $selectedVendorName = $selectedOffer?->vendor?->nama_vendor ?: 'Vendor tidak ditemukan';
@endphp

<x-card
    id="penawaran"
    title="Perbandingan Penawaran Vendor"
    :description="$isLocked
        ? ($hasSelectedOffer
            ? 'Vendor terpilih: ' . $selectedVendorName . '. Penawaran tidak dapat diubah karena kontrak sudah terkunci.'
            : 'Penawaran tidak dapat diubah karena kontrak sudah terkunci.')
        : ($canManage
            ? ($hasSelectedOffer
                ? 'Vendor terpilih: ' . $selectedVendorName . '. Pilih penawaran lain untuk mengganti pilihan.'
                : 'Bandingkan harga penawaran vendor. Pilih satu penawaran sebagai sumber harga beli detail.')
            : ($hasSelectedOffer
                ? 'Vendor terpilih: ' . $selectedVendorName . '.'
                : 'Daftar penawaran vendor yang tercatat untuk kebutuhan ini.'))"
    :padded="false"
>
    <x-slot:actions>
        @if ($canManage && ! $isLocked && $detail->penawaranVendor->isNotEmpty())
            <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail])" size="sm">Tambah Penawaran</x-button>
        @endif
    </x-slot:actions>

    @if ($detail->penawaranVendor->isEmpty())
        <div class="p-4 sm:p-5">
            <x-empty-state
                title="Belum ada penawaran vendor"
                :description="$canManage
                    ? 'Tambahkan penawaran harga dari vendor barang untuk kebutuhan ini. Penawaran yang dipilih akan menjadi sumber harga beli detail.'
                    : 'Belum ada penawaran vendor yang dicatat untuk kebutuhan ini.'"
            >
                @if ($canManage && ! $isLocked)
                    <x-slot:action>
                        <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail])">Tambah Penawaran</x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        </div>
    @else
        <div class="hidden overflow-x-auto lg:block">
            <table class="gfm-table">
                <caption class="sr-only">Perbandingan penawaran vendor untuk {{ $detail->nama_kebutuhan }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Vendor</th>
                        <th scope="col">Harga per Satuan</th>
                        <th scope="col">Jumlah</th>
                        <th scope="col">Total Penawaran</th>
                        <th scope="col">Estimasi Pengiriman</th>
                        @if ($canManage)
                            <th scope="col" class="text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detail->penawaranVendor as $penawaran)
                        <tr @class(['bg-emerald-50' => $penawaran->isSelected()])>
                            <td class="font-medium text-ink">
                                {{ $penawaran->vendor?->nama_vendor ?: 'Vendor tidak ditemukan' }}
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums text-ink">
                                Rp {{ number_format((float) $penawaran->harga_penawaran, 2, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                {{ number_format((int) $penawaran->jumlah_ditawarkan, 0, ',', '.') }} {{ $detail->satuan }}
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold tabular-nums text-ink">
                                Rp {{ number_format($penawaran->totalHarga(), 2, ',', '.') }}
                            </td>
                            <td class="text-muted text-center">{{ $penawaran->estimasi_pengiriman ?: '-' }}</td>
                            @if ($canManage)
                                <td class="whitespace-nowrap text-center">
                                    @if ($isLocked)
                                        @if ($penawaran->isSelected())
                                            <x-status-badge tone="success">Dipilih</x-status-badge>
                                        @else
                                            <span class="text-xs text-muted">Terkunci</span>
                                        @endif
                                    @else
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            @if ($penawaran->isSelected())
                                                <x-status-badge tone="success">Dipilih</x-status-badge>
                                            @else
                                                <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $penawaran]) }}" onsubmit="return confirm('{{ $hasSelectedOffer ? 'Ganti pilihan ke penawaran vendor ini? Harga beli detail akan diperbarui.' : 'Pilih penawaran vendor ini? Harga beli detail akan diperbarui.' }}')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button type="submit" size="sm">Pilih</x-button>
                                                </form>
                                            @endif
                                            <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $penawaran])" variant="secondary" size="sm">Ubah</x-button>
                                            @if (! $penawaran->isSelected())
                                                <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $penawaran]) }}" onsubmit="return confirm('Hapus penawaran vendor ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="divide-y divide-border/70 lg:hidden">
            @foreach ($detail->penawaranVendor as $penawaran)
                <li @class(['px-4 py-3.5 sm:px-5', 'bg-emerald-50' => $penawaran->isSelected()])>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <p class="min-w-0 text-[13px] font-medium text-ink">{{ $penawaran->vendor?->nama_vendor ?: 'Vendor tidak ditemukan' }}</p>
                        @if ($penawaran->isSelected())
                            <x-status-badge tone="success">Dipilih</x-status-badge>
                        @endif
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2.5 text-[13px]">
                        <div>
                            <dt class="text-xs font-medium text-muted">Harga per Satuan</dt>
                            <dd class="mt-0.5 tabular-nums text-ink">Rp {{ number_format((float) $penawaran->harga_penawaran, 2, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Jumlah</dt>
                            <dd class="mt-0.5 tabular-nums text-ink">{{ number_format((int) $penawaran->jumlah_ditawarkan, 0, ',', '.') }} {{ $detail->satuan }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Total Penawaran</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums text-ink">Rp {{ number_format($penawaran->totalHarga(), 2, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Estimasi Pengiriman</dt>
                            <dd class="mt-0.5 text-ink">{{ $penawaran->estimasi_pengiriman ?: '-' }}</dd>
                        </div>
                    </dl>

                    @if ($canManage && ! $isLocked)
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if (! $penawaran->isSelected())
                                <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $penawaran]) }}" onsubmit="return confirm('{{ $hasSelectedOffer ? 'Ganti pilihan ke penawaran vendor ini? Harga beli detail akan diperbarui.' : 'Pilih penawaran vendor ini? Harga beli detail akan diperbarui.' }}')">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" size="sm">Pilih</x-button>
                                </form>
                            @endif
                            <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $penawaran])" variant="secondary" size="sm">Ubah</x-button>
                            @if (! $penawaran->isSelected())
                                <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $penawaran]) }}" onsubmit="return confirm('Hapus penawaran vendor ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                </form>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
