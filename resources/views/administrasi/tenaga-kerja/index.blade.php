<x-app-layout title="Data Tenaga Kerja">
    <x-slot:actions>
        <x-button :href="route('administrasi.tenaga-kerja.create')">Tambah Tenaga Kerja</x-button>
    </x-slot:actions>

    <x-card :padded="false">
        <div class="border-b border-border/80 px-4 py-3 sm:px-5">
            <form method="GET" action="{{ route('administrasi.tenaga-kerja.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1 block text-xs font-medium text-muted">Cari Nama Tenaga Kerja</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Ketik nama tenaga kerja..."
                        class="gfm-toolbar-input"
                    >
                </div>
                <div class="sm:min-w-44">
                    <label for="status" class="mb-1 block text-xs font-medium text-muted">Status</label>
                    <select id="status" name="status" class="gfm-toolbar-input">
                        <option value="">Semua Status</option>
                        @foreach (['tersedia' => 'Tersedia', 'ditempatkan' => 'Ditempatkan', 'tidak_aktif' => 'Tidak Aktif'] as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary">Filter</x-button>
                    @if ($search !== '' || $status !== '')
                        <x-button :href="route('administrasi.tenaga-kerja.index')" variant="secondary">Reset</x-button>
                    @endif
                </div>
            </form>
        </div>

        @if ($tenagaKerja->isEmpty())
            <div class="p-4 sm:p-5">
                <x-empty-state
                    title="Belum ada data tenaga kerja"
                    :description="($search !== '' || $status !== '') ? 'Tidak ditemukan tenaga kerja yang sesuai dengan filter.' : 'Tambahkan data tenaga kerja untuk kebutuhan pengadaan jasa dan PKS.'"
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.tenaga-kerja.create')">Tambah Tenaga Kerja</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Nama</th>
                            <th scope="col" class="text-center">Keahlian</th>
                            <th scope="col" class="text-center">Telepon</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tenagaKerja as $item)
                            @php
                                $statusTone = match ($item->status) {
                                    'tersedia' => 'success',
                                    'ditempatkan' => 'info',
                                    default => 'danger',
                                };
                                $statusLabel = match ($item->status) {
                                    'tersedia' => 'Tersedia',
                                    'ditempatkan' => 'Ditempatkan',
                                    default => 'Tidak Aktif',
                                };
                            @endphp
                            <tr>
                                <td class="font-medium text-ink">
                                    <a href="{{ route('administrasi.tenaga-kerja.show', $item) }}" class="block max-w-[210px] truncate hover:underline" title="{{ $item->nama }}">
                                        {{ $item->nama }}
                                    </a>
                                </td>
                                <td class="text-center text-muted">
                                    <span class="mx-auto block max-w-[200px] truncate" title="{{ $item->keahlian }}">{{ $item->keahlian }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">{{ $item->nomor_telepon ?: '-' }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <x-button :href="route('administrasi.tenaga-kerja.show', $item)" variant="secondary" size="sm">Detail</x-button>
                                        <x-button :href="route('administrasi.tenaga-kerja.edit', $item)" variant="secondary" size="sm">Edit</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($tenagaKerja->hasPages())
                <div class="gfm-pagination">
                    {{ $tenagaKerja->links() }}
                </div>
            @endif
        @endif
    </x-card>
</x-app-layout>
