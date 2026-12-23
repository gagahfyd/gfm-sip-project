<x-app-layout :title="$vendor->nama_vendor">
    <x-slot:actions>
        <x-button :href="route('administrasi.vendor.index')" variant="secondary">Daftar Vendor</x-button>
        <x-button :href="route('administrasi.vendor.edit', $vendor)">Edit</x-button>
    </x-slot:actions>

    <x-card title="Informasi Vendor">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium text-muted">Nama Vendor</dt>
                <dd class="mt-1 text-sm font-semibold text-ink">{{ $vendor->nama_vendor }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nama Kontak (PIC)</dt>
                <dd class="mt-1 text-sm text-ink">{{ $vendor->nama_kontak ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor Telepon</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $vendor->nomor_telepon ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Email</dt>
                <dd class="mt-1 text-sm text-ink">{{ $vendor->email ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Relasi Penawaran / PO</dt>
                <dd class="mt-1 text-sm tabular-nums text-ink">{{ $vendor->penawaran_vendor_count }} penawaran, {{ $vendor->purchase_orders_count }} PO</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium text-muted">Alamat</dt>
                <dd class="mt-1 text-sm text-ink">{{ $vendor->alamat }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Hapus Data Vendor" description="Penghapusan ditolak secara otomatis jika vendor masih direferensikan oleh penawaran atau Purchase Order.">
        <form method="POST" action="{{ route('administrasi.vendor.destroy', $vendor) }}" onsubmit="return confirm('Yakin ingin menghapus vendor ini?')">
            @csrf
            @method('DELETE')
            <x-button type="submit" variant="danger">Hapus Vendor</x-button>
        </form>
    </x-card>
</x-app-layout>
