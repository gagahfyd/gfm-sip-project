@php
    $isDirector = (bool) ($isDirector ?? false);
    $transaksiRoute = $isDirector ? 'direktur.transaksi-pengadaan.show' : 'administrasi.transaksi-pengadaan.show';

    $placementStatusMap = [
        'direncanakan' => ['Direncanakan', 'info'],
        'berlangsung' => ['Berlangsung', 'warning'],
        'selesai' => ['Selesai', 'success'],
    ];

    $statusLabel = $pks->statusLabel();
    $statusTone = $pks->statusTone();
    $hasSignedDocument = is_string($pks->file_pks) && $pks->file_pks !== '';
    $hasDraftPdf = \Illuminate\Support\Facades\Storage::disk(\App\Services\Workforce\PksService::PRIVATE_DISK)->exists($pks->draftPdfPath());
    $hasPreparedDraftPdf = $hasDraftPdf
        && \Illuminate\Support\Facades\Storage::disk(\App\Services\Workforce\PksService::PRIVATE_DISK)->exists($pks->stagedApprovedPdfPath());
    $hasApprovedPdf = in_array($pks->status_pks, [\App\Models\Pks::STATUS_DISETUJUI, \App\Models\Pks::STATUS_MENUNGGU_TANDA_TANGAN, \App\Models\Pks::STATUS_DITANDATANGANI], true)
        && \Illuminate\Support\Facades\Storage::disk(\App\Services\Workforce\PksService::PRIVATE_DISK)->exists($pks->approvedPdfPath());
    $isDraft = $pks->status_pks === \App\Models\Pks::STATUS_DRAFT;
    $isSubmitted = $pks->status_pks === \App\Models\Pks::STATUS_DIAJUKAN;
    $isRejected = $pks->status_pks === \App\Models\Pks::STATUS_DITOLAK;
    $isApproved = $pks->status_pks === \App\Models\Pks::STATUS_DISETUJUI;
    $isWaiting = $pks->status_pks === \App\Models\Pks::STATUS_MENUNGGU_TANDA_TANGAN;
    $isSigned = $pks->status_pks === \App\Models\Pks::STATUS_DITANDATANGANI;
    $placement = $pks->penempatanSdm;
    $transaksi = $pks->transaksi;
    $worker = $pks->tenagaKerja;
@endphp

<x-app-layout
    :title="$pks->nomor_pks"
    :description="'Perjanjian Kerja Sama untuk '.($worker?->nama ?: '-')"
>
    <x-slot:actions>
        <x-button :href="route('pks.index')" variant="secondary">Daftar PKS</x-button>
        @if ($transaksi && Route::has($transaksiRoute))
            <x-button :href="route($transaksiRoute, $transaksi)" variant="secondary">Lihat Transaksi</x-button>
        @endif
        @if (! $isDirector && $isDraft && $placement === null)
            <x-button :href="route('administrasi.pks.edit', $pks)" variant="primary">Edit Draft</x-button>
        @endif
    </x-slot:actions>

    <x-validation-errors title="Tindakan tidak dapat diproses:" />

    <x-card title="Ringkasan PKS">
        <x-slot:actions>
            <x-status-badge :tone="$statusTone">{{ $statusLabel }}</x-status-badge>
        </x-slot:actions>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PKS</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $pks->nomor_pks }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Pembuatan</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $pks->tanggal_pembuatan?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tanggal Penandatanganan</dt>
                <dd class="mt-0.5 text-[13px] tabular-nums text-ink">{{ $pks->tanggal_penandatanganan?->format('d/m/Y') ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Status Dokumen</dt>
                <dd class="mt-0.5 text-[13px] text-ink">
                    @if ($hasSignedDocument)
                        Dokumen bertanda tangan tersedia
                    @elseif ($hasApprovedPdf)
                        Disetujui Direktur (siap tanda tangan tenaga kerja)
                    @elseif ($hasDraftPdf)
                        PDF pengajuan tersedia
                    @else
                        Belum tersedia
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Transaksi Pengadaan</dt>
                <dd class="mt-0.5 text-[13px] font-medium tabular-nums text-ink">{{ $transaksi?->nomor_transaksi ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Proyek &amp; Klien</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $transaksi?->nama_proyek ?: '-' }}</dd>
                @if ($transaksi?->klien?->nama_perusahaan)
                    <dd class="mt-0.5 text-xs text-muted">{{ $transaksi->klien->nama_perusahaan }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Tenaga Kerja</dt>
                <dd class="mt-0.5 text-[13px] font-semibold text-ink">{{ $worker?->nama ?: '-' }}</dd>
                <dd class="mt-0.5 text-xs text-muted">{{ $worker?->keahlian ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Status Tenaga Kerja</dt>
                <dd class="mt-0.5 font-mono text-[13px] text-ink">{{ $worker?->status ?: '-' }}</dd>
            </div>
        </dl>

        @if ($hasSignedDocument || $hasApprovedPdf || $hasDraftPdf)
            <div class="mt-4 flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-muted">
                    @if ($hasSignedDocument)
                        Dokumen PKS bertanda tangan lengkap tersimpan pada penyimpanan privat.
                    @elseif ($hasApprovedPdf)
                        Unduh PDF PKS bertanda tangan Direktur dan stempel perusahaan untuk ditandatangani tenaga kerja.
                    @else
                        Unduh dokumen PDF PKS pengajuan yang tersimpan pada penyimpanan privat.
                    @endif
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($hasSignedDocument)
                        <x-button :href="route('pks.dokumen', $pks)" variant="secondary">Unduh Dokumen PKS</x-button>
                    @elseif ($hasApprovedPdf)
                        <x-button :href="route('pks.pdf.disetujui', $pks)" variant="secondary" target="_blank" rel="noopener">Unduh PKS</x-button>
                    @elseif ($hasDraftPdf)
                        <x-button :href="route('pks.pdf.draft', $pks)" variant="secondary" target="_blank" rel="noopener">Unduh PKS</x-button>
                    @endif
                </div>
            </div>
        @endif
    </x-card>

    @if ($isRejected && $pks->catatan_penolakan)
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
            <p class="font-semibold">PKS Ditolak oleh Direktur</p>
            <p class="mt-0.5 whitespace-pre-line">{{ $pks->catatan_penolakan }}</p>
        </div>
    @endif

    @if ($isDirector)
        @if ($isSubmitted)
            <x-card title="Keputusan Direktur untuk PKS" description="Tinjau dokumen PDF PKS yang diajukan Admin sebelum menyetujui atau menolak.">
                @if ($hasDraftPdf)
                    <div class="mb-5">
                        <x-button :href="route('pks.pdf.draft', $pks)" variant="secondary" size="md" target="_blank" rel="noopener">Buka PDF PKS Pengajuan</x-button>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <section class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4">
                        <h3 class="text-[13px] font-semibold text-ink">Setujui PKS</h3>
                        <p class="mt-1 text-[13px] text-muted">Persetujuan akan menerbitkan PDF PKS bertanda tangan Direktur dan stempel perusahaan untuk ditandatangani tenaga kerja.</p>
                        <form method="POST" action="{{ route('direktur.pks.setujui', $pks) }}" class="mt-3.5" onsubmit="return confirm('Setujui PKS ini dan terbitkan PDF bertanda tangan Direktur?');">
                            @csrf
                            <x-button type="submit">Setujui PKS</x-button>
                        </form>
                    </section>

                    <section class="rounded-lg border border-red-200 bg-red-50/50 p-4">
                        <h3 class="text-[13px] font-semibold text-ink">Tolak PKS</h3>
                        <form method="POST" action="{{ route('direktur.pks.tolak', $pks) }}" class="mt-3 space-y-3">
                            @csrf
                            <x-form-field label="Alasan Penolakan" name="catatan_penolakan" :required="true">
                                <textarea
                                    id="catatan_penolakan"
                                    name="catatan_penolakan"
                                    rows="3"
                                    required
                                    placeholder="Tuliskan alasan penolakan atau revisi yang diperlukan."
                                    class="gfm-textarea"
                                >{{ old('catatan_penolakan') }}</textarea>
                            </x-form-field>
                            <x-button type="submit" variant="danger">Tolak PKS</x-button>
                        </form>
                    </section>
                </div>
            </x-card>
        @endif

        @if ($placement)
            @php
                [$plLabel, $plTone] = $placementStatusMap[$placement->status_penempatan] ?? [$placement->status_penempatan, 'neutral'];
            @endphp
            <x-card title="Penempatan SDM Terkait">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-ink">{{ $placement->posisi_pekerjaan }}</p>
                            <x-status-badge :tone="$plTone">{{ $plLabel }}</x-status-badge>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            Lokasi: {{ $placement->lokasi_proyek }} &middot; Mulai: {{ $placement->tanggal_mulai?->format('d/m/Y') ?: '-' }}
                            @if ($placement->tanggal_selesai)
                                &middot; Selesai: {{ $placement->tanggal_selesai->format('d/m/Y') }}
                            @endif
                        </p>
                    </div>
                    <x-button :href="route('penempatan-sdm.show', $placement)" variant="secondary" size="md">Lihat Penempatan SDM</x-button>
                </div>
            </x-card>
        @endif

        <x-card>
            <p class="text-xs text-muted">
                Mode tinjauan Direktur: Direktur dapat memantau detail PKS, memutuskan persetujuan/penolakan saat berstatus Diajukan, dan mengunduh dokumen PDF terkait tanpa mengubah atau menghapus data PKS.
            </p>
        </x-card>
    @elseif ($isDraft && $hasPreparedDraftPdf)
        <x-card
            title="Ajukan Draft PKS ke Direktur"
            description="Dokumen PDF draft PKS sudah tersedia dari proses pembuatan draft. Tinjau PDF lalu ajukan langsung ke Direktur tanpa mengisi ulang ketentuan kerja."
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-button :href="route('pks.pdf.draft', $pks)" variant="secondary" size="md" target="_blank" rel="noopener">Pratinjau PDF Draft PKS</x-button>

                <form method="POST" action="{{ route('administrasi.pks.ajukan', $pks) }}" onsubmit="return confirm('Ajukan dokumen draft PKS ini kepada Direktur?');">
                    @csrf
                    <x-button type="submit" variant="primary" size="md">Ajukan ke Direktur</x-button>
                </form>
            </div>
        </x-card>

        <x-card
            title="Kelola Status Draft PKS"
            description="Opsi langsung ke Menunggu Tanda Tangan atau hapus draft selama belum memiliki penempatan."
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="POST" action="{{ route('administrasi.pks.menunggu-tanda-tangan', $pks) }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="secondary" size="md">Ajukan Tanda Tangan</x-button>
                </form>

                @if ($placement === null)
                    <form
                        method="POST"
                        action="{{ route('administrasi.pks.destroy', $pks) }}"
                        onsubmit="return confirm('Hapus draft PKS ini?');"
                    >
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="md">Hapus Draft PKS</x-button>
                    </form>
                @endif
            </div>
        </x-card>
    @elseif ($isDraft || $isRejected)
        <x-card
            title="{{ $isRejected ? 'Ajukan Ulang PKS ke Direktur' : 'Siapkan & Ajukan PDF PKS ke Direktur' }}"
            description="Isi ketentuan kerja sementara untuk menghasilkan PDF PKS yang diajukan ke Direktur. Input ketentuan kerja tidak disimpan di database."
        >
            <form method="POST" action="{{ route('administrasi.pks.ajukan', $pks) }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form-field label="Upah (Rp)" name="upah" :required="true">
                        <x-rupiah-input name="upah" :value="old('upah')" :required="true" />
                    </x-form-field>

                    <x-form-field label="Satuan Upah" name="satuan_upah" :required="true">
                        <input
                            id="satuan_upah"
                            name="satuan_upah"
                            type="text"
                            maxlength="50"
                            required
                            value="{{ old('satuan_upah', 'bulan') }}"
                            placeholder="Contoh: bulan, hari, proyek"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Jadwal Kerja" name="jadwal_kerja" :required="true">
                        <input
                            id="jadwal_kerja"
                            name="jadwal_kerja"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('jadwal_kerja') }}"
                            placeholder="Contoh: Senin - Sabtu, 08.00 - 17.00 WIB"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Waktu Istirahat" name="waktu_istirahat" :required="true">
                        <input
                            id="waktu_istirahat"
                            name="waktu_istirahat"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('waktu_istirahat') }}"
                            placeholder="Contoh: 12.00 - 13.00 WIB"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Ketentuan Lembur" name="ketentuan_lembur" :required="true">
                        <input
                            id="ketentuan_lembur"
                            name="ketentuan_lembur"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('ketentuan_lembur') }}"
                            placeholder="Contoh: Sesuai persetujuan koordinator lapangan"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Lokasi Penempatan" name="lokasi_penempatan" :required="true">
                        <input
                            id="lokasi_penempatan"
                            name="lokasi_penempatan"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('lokasi_penempatan') }}"
                            placeholder="Contoh: Lokasi proyek klien di Sragen"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Durasi Kerja" name="durasi_kerja" :required="true">
                        <input
                            id="durasi_kerja"
                            name="durasi_kerja"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('durasi_kerja') }}"
                            placeholder="Contoh: 3 bulan (Januari - Maret 2027)"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Fasilitas Kerja (Opsional)" name="fasilitas">
                        <input
                            id="fasilitas"
                            name="fasilitas"
                            type="text"
                            maxlength="500"
                            value="{{ old('fasilitas') }}"
                            placeholder="Contoh: APD standar dan perlengkapan kerja"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Ketentuan Tambahan (Opsional)" name="ketentuan_tambahan" class="sm:col-span-2">
                        <textarea
                            id="ketentuan_tambahan"
                            name="ketentuan_tambahan"
                            rows="3"
                            maxlength="2000"
                            placeholder="Tambahan klausul bila diperlukan."
                            class="gfm-textarea"
                        >{{ old('ketentuan_tambahan') }}</textarea>
                    </x-form-field>
                </div>

                <div class="gfm-form-footer">
                    <x-button type="submit" variant="primary">
                        {{ $isRejected ? 'Ajukan Ulang ke Direktur' : 'Buat PDF & Ajukan ke Direktur' }}
                    </x-button>
                </div>
            </form>
        </x-card>

        @if ($isDraft)
            <x-card
                title="Kelola Status Draft PKS"
                description="Opsi langsung ke Menunggu Tanda Tangan atau hapus draft selama belum memiliki penempatan."
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <form method="POST" action="{{ route('administrasi.pks.menunggu-tanda-tangan', $pks) }}">
                        @csrf
                        @method('PATCH')
                        <x-button type="submit" variant="secondary" size="md">Ajukan Tanda Tangan</x-button>
                    </form>

                    @if ($placement === null)
                        <form
                            method="POST"
                            action="{{ route('administrasi.pks.destroy', $pks) }}"
                            onsubmit="return confirm('Hapus draft PKS ini?');"
                        >
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" size="md">Hapus Draft PKS</x-button>
                        </form>
                    @endif
                </div>
            </x-card>
        @endif
    @elseif ($isSubmitted)
        <x-card title="Menunggu Persetujuan Direktur" description="Dokumen PKS telah diajukan kepada Direktur. Admin dapat meninjau PDF pengajuan sementara menunggu keputusan Direktur.">
            @if ($hasDraftPdf)
                <x-button :href="route('pks.pdf.draft', $pks)" variant="secondary" size="md" target="_blank" rel="noopener">Lihat PDF PKS Pengajuan</x-button>
            @endif
        </x-card>
    @elseif ($isApproved || $isWaiting)
        @if ($hasApprovedPdf)
            <x-card title="Dokumen PKS Disetujui Direktur" description="Unduh PDF PKS yang telah memuat tanda tangan Direktur dan stempel perusahaan untuk ditandatangani secara manual oleh tenaga kerja.">
                <x-button :href="route('pks.pdf.disetujui', $pks)" variant="secondary" size="md" target="_blank" rel="noopener">Unduh PDF PKS Disetujui (GFM)</x-button>
            </x-card>
        @endif

        <x-card
            title="Unggah Dokumen PKS Bertanda Tangan"
            description="Unggah dokumen bertanda tangan tenaga kerja berformat PDF, JPG, atau PNG (maksimal 5 MB). Setelah berhasil, status PKS otomatis berubah menjadi Ditandatangani dan bersifat permanen."
        >
            <form
                method="POST"
                action="{{ route('administrasi.pks.unggah', $pks) }}"
                enctype="multipart/form-data"
                class="space-y-4"
            >
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form-field label="File Dokumen PKS (PDF/JPG/PNG, maks 5 MB)" name="file_pks" :required="true">
                        <input
                            id="file_pks"
                            type="file"
                            name="file_pks"
                            accept=".pdf,.jpg,.jpeg,.png"
                            required
                            class="gfm-file-input"
                        >
                    </x-form-field>

                    <x-form-field label="Tanggal Penandatanganan" name="tanggal_penandatanganan">
                        <input
                            id="tanggal_penandatanganan"
                            type="date"
                            name="tanggal_penandatanganan"
                            value="{{ old('tanggal_penandatanganan', now('Asia/Jakarta')->toDateString()) }}"
                            class="gfm-input tabular-nums"
                        >
                    </x-form-field>
                </div>

                <div class="gfm-form-footer">
                    <x-button type="submit" variant="primary">Unggah &amp; Finalisasi PKS</x-button>
                </div>
            </form>
        </x-card>
    @elseif ($isSigned)
        <x-card title="Penempatan SDM Terkait">
            @if ($placement)
                @php
                    [$plLabel, $plTone] = $placementStatusMap[$placement->status_penempatan] ?? [$placement->status_penempatan, 'neutral'];
                @endphp
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-ink">{{ $placement->posisi_pekerjaan }}</p>
                            <x-status-badge :tone="$plTone">{{ $plLabel }}</x-status-badge>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            Lokasi: {{ $placement->lokasi_proyek }} &middot; Mulai: {{ $placement->tanggal_mulai?->format('d/m/Y') ?: '-' }}
                            @if ($placement->tanggal_selesai)
                                &middot; Selesai: {{ $placement->tanggal_selesai->format('d/m/Y') }}
                            @endif
                        </p>
                    </div>
                    <x-button :href="route('penempatan-sdm.show', $placement)" variant="secondary" size="md">Lihat Penempatan SDM</x-button>
                </div>
            @elseif ($worker?->status === \App\Models\TenagaKerja::STATUS_TIDAK_AKTIF)
                <p class="text-sm text-muted">Tenaga kerja berstatus Tidak Aktif sehingga tidak dapat dibuatkan penempatan baru.</p>
            @else
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-muted">PKS ini sudah ditandatangani dan belum memiliki catatan penempatan SDM.</p>
                    <x-button :href="route('administrasi.penempatan-sdm.create', ['pks' => $pks->id_pks])" variant="primary" size="md">Buat Penempatan SDM</x-button>
                </div>
            @endif
        </x-card>
    @endif
</x-app-layout>
