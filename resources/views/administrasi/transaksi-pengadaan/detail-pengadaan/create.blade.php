<x-app-layout :title="'Tambah Detail ' . $transaksi->nomor_transaksi" description="Catat kebutuhan barang atau jasa untuk transaksi pengadaan ini.">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @include('administrasi.transaksi-pengadaan.detail-pengadaan._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Detail</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
