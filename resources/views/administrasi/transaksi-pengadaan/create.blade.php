<x-app-layout title="Tambah Transaksi Pengadaan" description="Catat transaksi pengadaan baru untuk klien.">
    <x-slot:actions>
        <x-button :href="route('administrasi.transaksi-pengadaan.index')" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    @if ($klienList->isEmpty())
        <x-empty-state
            title="Belum ada data klien"
            description="Tambahkan data klien terlebih dahulu sebelum membuat transaksi pengadaan. Setelah klien tersimpan, muat ulang halaman ini."
        >
            <x-slot:action>
                <x-button :href="route('administrasi.klien.create')" target="_blank" rel="noopener noreferrer">Tambah Klien</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card>
            <form method="POST" action="{{ route('administrasi.transaksi-pengadaan.store') }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
                @csrf
                @include('administrasi.transaksi-pengadaan._form')

                <div class="gfm-form-footer">
                    <x-button :href="route('administrasi.transaksi-pengadaan.index')" variant="secondary">Batal</x-button>
                    <x-button type="submit" x-bind:disabled="submitting">
                        <span x-show="!submitting">Simpan Transaksi</span>
                        <span x-show="submitting" x-cloak>Menyimpan...</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    @endif
</x-app-layout>
