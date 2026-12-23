<x-app-layout :title="$tenagaKerja->nama">
    <x-slot:actions>
        <x-button :href="route('administrasi.tenaga-kerja.index')" variant="secondary">Daftar Tenaga Kerja</x-button>
        <x-button :href="route('administrasi.tenaga-kerja.edit', $tenagaKerja)">Edit</x-button>
    </x-slot:actions>

    @php
        $statusTone = match ($tenagaKerja->status) {
            'tersedia' => 'success',
            'ditempatkan' => 'info',
            default => 'danger',
        };
        $statusLabel = match ($tenagaKerja->status) {
            'tersedia' => 'Tersedia',
            'ditempatkan' => 'Ditempatkan',
            default => 'Tidak Aktif',
        };
    @endphp

    <x-card title="Informasi Tenaga Kerja">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-muted">Nama Lengkap</dt>
                <dd class="mt-1 text-sm font-semibold text-ink">{{ $tenagaKerja->nama }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Status</dt>
                <dd class="mt-1">
                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Telepon</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $tenagaKerja->nomor_telepon ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Keahlian</dt>
                <dd class="mt-1 text-sm text-ink">{{ $tenagaKerja->keahlian }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium text-muted">Alamat</dt>
                <dd class="mt-1 text-sm text-ink">{{ $tenagaKerja->alamat ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Jumlah PKS Terkait</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $tenagaKerja->pks_count }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Hapus Data Tenaga Kerja" description="Penghapusan ditolak secara otomatis jika tenaga kerja masih terikat pada PKS.">
        <form method="POST" action="{{ route('administrasi.tenaga-kerja.destroy', $tenagaKerja) }}" onsubmit="return confirm('Yakin ingin menghapus data tenaga kerja ini?')">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="danger">Hapus Tenaga Kerja</x-button>
        </form>
    </x-card>
</x-app-layout>
