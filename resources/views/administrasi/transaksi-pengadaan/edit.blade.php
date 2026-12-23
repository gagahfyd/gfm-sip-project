<x-app-layout :title="'Ubah Transaksi ' . $transaksi->nomor_transaksi" description="Perbarui informasi utama transaksi pengadaan.">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.update', $transaksi) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')
            @include('administrasi.transaksi-pengadaan._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.transaksi-pengadaan.show', $transaksi)" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
