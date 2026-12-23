<x-app-layout :title="'Ubah Penawaran ' . $detail->nama_kebutuhan" :description="'Perbarui data penawaran vendor pada transaksi ' . $transaksi->nomor_transaksi . '.'">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $penawaran]) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')
            @include('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
