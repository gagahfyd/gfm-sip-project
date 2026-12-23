<x-app-layout title="Tambah Vendor">
    <x-slot:actions>
        <x-button :href="route('administrasi.vendor.index')" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.vendor.store') }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @include('administrasi.vendor._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.vendor.index')" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Vendor</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
