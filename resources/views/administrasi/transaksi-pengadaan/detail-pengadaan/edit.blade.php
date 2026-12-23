<x-app-layout :title="'Ubah Detail ' . $detail->nama_kebutuhan" description="Perbarui kebutuhan, jumlah, dan harga detail pengadaan.">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail])" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')
            @include('administrasi.transaksi-pengadaan.detail-pengadaan._form')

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
