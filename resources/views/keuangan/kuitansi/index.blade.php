<x-app-layout title="Kuitansi">
    <x-slot:actions>
        <x-button :href="route('keuangan.invoice.index')" variant="secondary">Daftar Invoice</x-button>
    </x-slot:actions>

    @if ($kuitansi->isEmpty())
        <x-empty-state
            title="Belum ada kuitansi"
            description="Kuitansi dibuat otomatis setiap kali pembayaran invoice berhasil disimpan."
        >
            <x-slot:action>
                <x-button :href="route('keuangan.invoice.index')">Buka Daftar Invoice</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card :padded="false">
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Kuitansi</th>
                            <th scope="col">Proyek</th>
                            <th scope="col">Klien</th>
                            <th scope="col" class="text-center">Tanggal Pembayaran</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kuitansi as $item)
                            @php
                                $pembayaran = $item->pembayaran;
                                $invoice = $pembayaran?->invoice;
                                $transaksi = $invoice?->kontrak?->transaksi;
                                $projectName = $transaksi?->nama_proyek ?: '-';
                                $clientName = $transaksi?->klien?->nama_perusahaan ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('keuangan.kuitansi.show', $item) }}" class="hover:underline">
                                        {{ $item->nomor_kuitansi }}
                                    </a>
                                </td>
                                <td class="text-ink">
                                    <span class="block max-w-[200px] truncate" title="{{ $projectName }}">{{ $projectName }}</span>
                                </td>
                                <td class="text-muted">
                                    <span class="block max-w-[180px] truncate" title="{{ $clientName }}">{{ $clientName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">{{ $pembayaran?->tanggal_pembayaran?->format('d/m/Y') ?: '-' }}</td>
                                <td class="whitespace-nowrap text-right font-medium tabular-nums text-ink">Rp{{ number_format((float) $item->jumlah_pembayaran, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('keuangan.kuitansi.show', $item)" variant="secondary" size="sm">Lihat</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($kuitansi->hasPages())
                <div class="gfm-pagination">
                    {{ $kuitansi->links() }}
                </div>
            @endif
        </x-card>
    @endif
</x-app-layout>
