@php
    $isDirector = (bool) ($isDirector ?? false);
    $transaksiRoute = $isDirector ? 'direktur.transaksi-pengadaan.show' : 'administrasi.transaksi-pengadaan.show';

    $statusMap = [
        'direncanakan' => ['Direncanakan', 'info'],
        'berlangsung' => ['Berlangsung', 'warning'],
        'selesai' => ['Selesai', 'success'],
    ];

    [$statusLabel, $statusTone] = $statusMap[$placement->status_penempatan] ?? [$placement->status_penempatan, 'neutral'];
    $pks = $placement->pks;
    $worker = $pks?->tenagaKerja;
    $transaksi = $pks?->transaksi;
    $isPlanned = $placement->status_penempatan === \App\Models\PenempatanSdm::STATUS_DIRENCANAKAN;
    $isActive = $placement->status_penempatan === \App\Models\PenempatanSdm::STATUS_BERLANGSUNG;
    $isCompleted = $placement->status_penempatan === \App\Models\PenempatanSdm::STATUS_SELESAI;
@endphp

<x-app-layout
    :title="'Penempatan '.($worker?->nama ?: '#'.$placement->id_penempatan)"
    :description="$placement->posisi_pekerjaan.' - '.$placement->lokasi_proyek"
>
    <x-slot:actions>
        <x-button :href="route('penempatan-sdm.index')" variant="secondary">Daftar Penempatan SDM</x-button>
        @if ($pks)
            <x-button :href="route('pks.show', $pks)" variant="secondary">Lihat PKS</x-button>
        @endif
        @if ($transaksi && Route::has($transaksiRoute))
            <x-button :href="route($transaksiRoute, $transaksi)" variant="secondary">Lihat Transaksi</x-button>
        @endif
    </x-slot:actions>

    <x-validation-errors title="Tindakan tidak dapat diproses:" />

    <x-card title="Ringkasan Penempatan SDM">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
                <span class="font-mono text-[11px] text-muted">{{ $placement->status_penempatan }}</span>
            </div>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Tenaga Kerja</dt>
                <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $worker?->nama ?: '-' }}</dd>
                <dd class="mt-0.5 text-xs text-muted">{{ $worker?->keahlian ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Status Tenaga Kerja</dt>
                <dd class="mt-0.5 font-mono text-[13px] text-ink">{{ $worker?->status ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PKS</dt>
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">
                    @if ($pks)
                        <a
                            href="{{ route('pks.show', $pks) }}"
                            class="text-navy underline decoration-[#EAB308] decoration-2 underline-offset-4 hover:text-[#1E293B]"
                        >
                            {{ $pks->nomor_pks }}
                        </a>
                    @else
                        -
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Transaksi &amp; Proyek</dt>
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ $transaksi?->nomor_transaksi ?: '-' }}</dd>
                <dd class="mt-0.5 text-xs text-muted">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Posisi Pekerjaan</dt>
                <dd class="mt-0.5 text-[13px] font-medium text-ink">{{ $placement->posisi_pekerjaan }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Lokasi Proyek</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $placement->lokasi_proyek }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Mulai</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $placement->tanggal_mulai?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Selesai</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $placement->tanggal_selesai?->format('d/m/Y') ?: '-' }}</dd>
            </div>
        </dl>
    </x-card>

    @if ($isDirector)
        <x-card>
            <p class="text-xs text-muted">
                Mode baca saja: Direktur dapat memantau detail dan status penempatan SDM tanpa mengaktifkan atau menyelesaikan penempatan.
            </p>
        </x-card>
    @elseif ($isPlanned)
        <x-card
            title="Aktivasi Penempatan SDM"
            description="Mengaktifkan penempatan akan mengubah status penempatan menjadi berlangsung dan menyinkronkan status tenaga kerja menjadi ditempatkan."
        >
            <form method="POST" action="{{ route('administrasi.penempatan-sdm.aktifkan', $placement) }}">
                @csrf
                @method('PATCH')
                <x-button type="submit" variant="primary">Aktifkan Penempatan</x-button>
            </form>
        </x-card>
    @elseif ($isActive)
        <x-card
            title="Penyelesaian Penempatan SDM"
            description="Menyelesaikan penempatan akan menetapkan tanggal selesai dan mengembalikan status tenaga kerja menjadi tersedia apabila tidak ada penempatan berlangsung lainnya."
        >
            <form method="POST" action="{{ route('administrasi.penempatan-sdm.selesai', $placement) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                @method('PATCH')

                <x-form-field label="Tanggal Selesai" name="tanggal_selesai" class="w-full sm:w-56">
                    <input
                        id="tanggal_selesai"
                        type="date"
                        name="tanggal_selesai"
                        value="{{ old('tanggal_selesai', now('Asia/Jakarta')->toDateString()) }}"
                        class="gfm-input tabular-nums"
                    >
                </x-form-field>

                <x-button type="submit" variant="primary">Selesaikan Penempatan</x-button>
            </form>
        </x-card>
    @elseif ($isCompleted)
        <x-card>
            <p class="text-[13px] font-medium text-emerald-800">
                Penempatan SDM ini telah berstatus Selesai (<span class="font-mono text-xs">selesai</span>) dan bersifat permanen.
            </p>
        </x-card>
    @endif
</x-app-layout>
