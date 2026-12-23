<x-app-layout title="Edit Klien">
    <x-slot:actions>
        <x-button :href="route('administrasi.klien.show', $klien)" variant="secondary">Kembali</x-button>
    </x-slot:actions>

    <x-card>
        <form method="POST" action="{{ route('administrasi.klien.update', $klien) }}" x-data="{ submitting: false }" x-on:submit="submitting = true" class="space-y-5">
            @csrf
            @method('PUT')
            @include('administrasi.klien._form')

            <div class="gfm-form-footer">
                <x-button :href="route('administrasi.klien.show', $klien)" variant="secondary">Batal</x-button>
                <x-button type="submit" x-bind:disabled="submitting">
                    <span x-show="!submitting">Simpan Perubahan</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
