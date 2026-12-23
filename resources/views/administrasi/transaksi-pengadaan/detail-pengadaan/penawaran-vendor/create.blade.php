<x-app-layout :title="'Tambah Penawaran ' . $detail->nama_kebutuhan" :description="'Catat penawaran vendor untuk detail pada transaksi ' . $transaksi->nomor_transaksi . '.'">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    @if ($vendorList->isEmpty())
        <x-empty-state
            title="Belum ada data vendor"
            description="Tambahkan data vendor terlebih dahulu sebelum mencatat penawaran pada detail kebutuhan ini. Setelah vendor tersimpan, muat ulang halaman ini."
        >
            <x-slot:action>
                <x-button :href="route('administrasi.vendor.create')" target="_blank" rel="noopener noreferrer">Tambah Vendor</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card>
            <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
                @csrf
                @include('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor._form')

                <div class="gfm-form-footer">
                    <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Penawaran</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    @endif
</x-app-layout>
