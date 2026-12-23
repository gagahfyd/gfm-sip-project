@php
    $kontrakIndexRoute = request()->user()?->hasRole(\App\Enums\UserRole::ADMIN)
        ? 'administrasi.kontrak.index'
        : 'direktur.kontrak.index';
@endphp

<x-app-layout title="Invoice">
    <x-slot:actions>
        <x-button :href="route($kontrakIndexRoute)" variant="secondary">Daftar Kontrak</x-button>
    </x-slot:actions>

    @if ($invoices->isEmpty())
        <x-empty-state
            title="Belum ada invoice"
            description="Invoice diterbitkan dari detail kontrak yang sudah valid dan memiliki nilai tagihan."
        >
            <x-slot:action>
                <x-button :href="route($kontrakIndexRoute)">Buka Daftar Kontrak</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card :padded="false">
            <div class="overflow-x-auto">
                <table class="gfm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Invoice</th>
                            <th scope="col">Proyek &amp; Klien</th>
                            <th scope="col" class="text-center">Jatuh Tempo</th>
                            <th scope="col">Total Tagihan</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            @php
                                $statusLabel = match ($invoice->status_invoice) {
                                    'belum_dibayar' => 'Belum Dibayar',
                                    'dibayar_sebagian' => 'Dibayar Sebagian',
                                    'lunas' => 'Lunas',
                                    default => $invoice->status_invoice,
                                };
                                $statusTone = match ($invoice->status_invoice) {
                                    'belum_dibayar' => 'warning',
                                    'dibayar_sebagian' => 'info',
                                    'lunas' => 'success',
                                    default => 'neutral',
                                };
                                $transaksi = $invoice->kontrak?->transaksi;
                                $projectName = $transaksi?->nama_proyek ?: '-';
                                $clientName = $transaksi?->klien?->nama_perusahaan ?: '-';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium tabular-nums text-ink">
                                    <a href="{{ route('keuangan.invoice.show', $invoice) }}" class="hover:underline">
                                        {{ $invoice->nomor_invoice }}
                                    </a>
                                </td>
                                <td>
                                    <span class="block max-w-[220px] truncate font-medium text-ink" title="{{ $projectName }}">{{ $projectName }}</span>
                                    <span class="mt-0.5 block max-w-[220px] truncate text-xs text-muted" title="{{ $clientName }}">{{ $clientName }}</span>
                                </td>
                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                    @if ($transaksi?->skema_pembayaran === 'dp_lunas')
                                        <span class="block text-xs">DP: {{ $transaksi->tanggal_jatuh_tempo_dp?->format('d/m/Y') ?: '-' }}</span>
                                        <span class="block text-xs">Pelunasan: {{ $transaksi->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: '-' }}</span>
                                    @else
                                        {{ $transaksi?->tanggal_jatuh_tempo_pelunasan?->format('d/m/Y') ?: '-' }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums text-ink">Rp{{ number_format((float) $invoice->total_tagihan, 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap text-center">
                                    <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                                </td>
                                <td class="whitespace-nowrap text-center">
                                    <x-button :href="route('keuangan.invoice.show', $invoice)" variant="secondary" size="sm">Lihat</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="gfm-pagination">
                    {{ $invoices->links() }}
                </div>
            @endif
        </x-card>
    @endif
</x-app-layout>
