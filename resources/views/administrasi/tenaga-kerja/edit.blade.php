<x-app-layout title="Edit Tenaga Kerja">
    <x-slot:actions>
        <x-button :href="route('administrasi.tenaga-kerja.show', $tenagaKerja)" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.tenaga-kerja.update', $tenagaKerja) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')
            @include('administrasi.tenaga-kerja._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.tenaga-kerja.show', $tenagaKerja)" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
