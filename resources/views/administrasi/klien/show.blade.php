<x-app-layout :title="$klien->nama_perusahaan">
    <x-slot:actions>
        <x-button :href="route('administrasi.klien.index')" variant="secondary">Daftar Klien</x-button>
        <x-button :href="route('administrasi.klien.edit', $klien)">Edit</x-button>
    </x-slot:actions>

    <x-card title="Informasi Klien">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-muted">Nama Perusahaan</dt>
                <dd class="mt-1 text-sm font-semibold text-ink">{{ $klien->nama_perusahaan }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nama Kontak (PIC)</dt>
                <dd class="mt-1 text-sm text-ink">{{ $klien->nama_kontak ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Telepon</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $klien->nomor_telepon ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Email</dt>
                <dd class="mt-1 text-sm text-ink">{{ $klien->email ?: '-' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium text-muted">Alamat</dt>
                <dd class="mt-1 text-sm text-ink">{{ $klien->alamat }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Jumlah Transaksi Terkait</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $klien->transaksi_count }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Hapus Data Klien" description="Penghapusan ditolak secara otomatis jika klien masih memiliki transaksi pengadaan.">
        <form method="POST" action="{{ route('administrasi.klien.destroy', $klien) }}" onsubmit="return confirm('Yakin ingin menghapus klien ini?')">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="danger">Hapus Klien</x-button>
        </form>
    </x-card>
</x-app-layout>
