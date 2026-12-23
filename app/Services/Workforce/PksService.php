<?php

namespace App\Services\Workforce;

use App\Exceptions\Workforce\PksConcurrencyException;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Documents\PdfDocumentService;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class PksService
{
    public const PRIVATE_DISK = 'local';

    public const STORAGE_DIRECTORY = 'pks';

    private const TIMEZONE = 'Asia/Jakarta';

    private const MAX_NUMBER_RETRIES = 3;

    public function __construct(
        private readonly PksNumberGenerator $numberGenerator,
    ) {}

    /**
     * @param  array{
     *     id_tenaga_kerja:int|string,
     *     tanggal_pembuatan?:?string
     * }  $data
     */
    public function create(TransaksiPengadaan $transaksi, array $data): Pks
    {
        $idTenagaKerja = (int) ($data['id_tenaga_kerja'] ?? 0);

        if ($idTenagaKerja <= 0) {
            throw ValidationException::withMessages([
                'id_tenaga_kerja' => 'Tenaga kerja wajib dipilih.',
            ]);
        }

        $createdDate = isset($data['tanggal_pembuatan']) && trim((string) $data['tanggal_pembuatan']) !== ''
            ? Carbon::parse((string) $data['tanggal_pembuatan'], self::TIMEZONE)
            : Carbon::now(self::TIMEZONE);

        $year = (int) $createdDate->year;
        $tanggalPembuatan = $createdDate->toDateString();

        return $this->numberGenerator->withYearLock($year, function () use ($transaksi, $idTenagaKerja, $year, $tanggalPembuatan): Pks {
            $attempts = 0;

            while (true) {
                $attempts++;

                try {
                    return DB::transaction(function () use ($transaksi, $idTenagaKerja, $year, $tanggalPembuatan): Pks {
                        $lockedTransaksi = TransaksiPengadaan::query()
                            ->with(['kontrak', 'details'])
                            ->whereKey($transaksi->getKey())
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($lockedTransaksi->jenis_pengadaan !== 'jasa') {
                            throw ValidationException::withMessages([
                                'id_transaksi' => 'PKS hanya dapat dibuat untuk transaksi pengadaan berjenis jasa.',
                            ]);
                        }

                        if ($lockedTransaksi->kontrak?->status_kontrak !== 'valid') {
                            throw ValidationException::withMessages([
                                'id_transaksi' => 'PKS hanya dapat dibuat setelah kontrak transaksi berstatus Valid.',
                            ]);
                        }

                        $lockedWorker = TenagaKerja::query()
                            ->whereKey($idTenagaKerja)
                            ->lockForUpdate()
                            ->first();

                        if ($lockedWorker === null) {
                            throw ValidationException::withMessages([
                                'id_tenaga_kerja' => 'Tenaga kerja tidak ditemukan.',
                            ]);
                        }

                        if ($lockedWorker->status === TenagaKerja::STATUS_TIDAK_AKTIF) {
                            throw ValidationException::withMessages([
                                'id_tenaga_kerja' => 'Tenaga kerja berstatus Tidak Aktif tidak dapat dibuatkan PKS baru.',
                            ]);
                        }

                        $workerHasPks = Pks::query()
                            ->where('id_transaksi', $lockedTransaksi->id_transaksi)
                            ->where('id_tenaga_kerja', $lockedWorker->id_tenaga_kerja)
                            ->exists();

                        if ($workerHasPks) {
                            throw ValidationException::withMessages([
                                'id_tenaga_kerja' => 'Tenaga kerja tersebut sudah memiliki PKS pada transaksi pengadaan ini.',
                            ]);
                        }

                        $maxPks = (int) $lockedTransaksi->details->sum('jumlah');
                        $existingPksCount = Pks::query()
                            ->where('id_transaksi', $lockedTransaksi->id_transaksi)
                            ->count();

                        if ($maxPks <= 0 || $existingPksCount >= $maxPks) {
                            throw ValidationException::withMessages([
                                'id_transaksi' => 'Jumlah PKS sudah mencapai batas total kebutuhan tenaga kerja pada transaksi ini.',
                            ]);
                        }

                        $nomorPks = $this->numberGenerator->next($year);

                        $pks = Pks::create([
                            'id_transaksi' => $lockedTransaksi->id_transaksi,
                            'id_tenaga_kerja' => $lockedWorker->id_tenaga_kerja,
                            'nomor_pks' => $nomorPks,
                            'tanggal_pembuatan' => $tanggalPembuatan,
                            'tanggal_penandatanganan' => null,
                            'status_pks' => Pks::STATUS_DRAFT,
                            'file_pks' => null,
                        ]);

                        return $pks->load(['transaksi', 'tenagaKerja']);
                    });
                } catch (UniqueConstraintViolationException|QueryException $exception) {
                    if ($this->isUniqueViolation($exception) && $attempts < self::MAX_NUMBER_RETRIES) {
                        continue;
                    }

                    if ($this->isUniqueViolation($exception)) {
                        throw new PksConcurrencyException(
                            'Gagal menghasilkan nomor PKS unik karena bentrokan bersamaan. Silakan coba lagi.',
                            $exception,
                        );
                    }

                    throw $exception;
                }
            }
        });
    }

    /**
     * @param  array{
     *     id_tenaga_kerja?:int|string,
     *     tanggal_pembuatan?:string
     * }  $data
     */
    public function updateDraft(Pks $pks, array $data): Pks
    {
        return DB::transaction(function () use ($pks, $data): Pks {
            TransaksiPengadaan::query()
                ->whereKey($pks->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPks = Pks::query()
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPks->status_pks !== Pks::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'pks' => 'Hanya PKS berstatus Draft yang dapat diubah.',
                ]);
            }

            if ($lockedPks->penempatanSdm()->exists()) {
                throw ValidationException::withMessages([
                    'pks' => 'PKS yang sudah memiliki penempatan SDM tidak dapat diubah.',
                ]);
            }

            $updates = [];

            if (array_key_exists('id_tenaga_kerja', $data)) {
                $targetWorkerId = (int) $data['id_tenaga_kerja'];

                if ($targetWorkerId <= 0) {
                    throw ValidationException::withMessages([
                        'id_tenaga_kerja' => 'Tenaga kerja wajib dipilih.',
                    ]);
                }

                if ($targetWorkerId !== (int) $lockedPks->id_tenaga_kerja) {
                    $lockedWorker = TenagaKerja::query()
                        ->whereKey($targetWorkerId)
                        ->lockForUpdate()
                        ->first();

                    if ($lockedWorker === null) {
                        throw ValidationException::withMessages([
                            'id_tenaga_kerja' => 'Tenaga kerja tidak ditemukan.',
                        ]);
                    }

                    if ($lockedWorker->status === TenagaKerja::STATUS_TIDAK_AKTIF) {
                        throw ValidationException::withMessages([
                            'id_tenaga_kerja' => 'Tenaga kerja berstatus Tidak Aktif tidak dapat dipilih untuk PKS.',
                        ]);
                    }

                    $duplicateWorker = Pks::query()
                        ->where('id_transaksi', $lockedPks->id_transaksi)
                        ->where('id_tenaga_kerja', $lockedWorker->id_tenaga_kerja)
                        ->where('id_pks', '!=', $lockedPks->id_pks)
                        ->exists();

                    if ($duplicateWorker) {
                        throw ValidationException::withMessages([
                            'id_tenaga_kerja' => 'Tenaga kerja tersebut sudah memiliki PKS pada transaksi pengadaan ini.',
                        ]);
                    }

                    $updates['id_tenaga_kerja'] = $lockedWorker->id_tenaga_kerja;
                }
            }

            if (array_key_exists('tanggal_pembuatan', $data) && trim((string) $data['tanggal_pembuatan']) !== '') {
                $updates['tanggal_pembuatan'] = Carbon::parse((string) $data['tanggal_pembuatan'], self::TIMEZONE)->toDateString();
            }

            if ($updates !== []) {
                $lockedPks->update($updates);
            }

            return $lockedPks->load(['transaksi', 'tenagaKerja']);
        });
    }

    public function deleteDraft(Pks $pks): void
    {
        DB::transaction(function () use ($pks): void {
            $lockedPks = Pks::query()
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPks->status_pks !== Pks::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'pks' => 'Hanya PKS berstatus Draft yang dapat dihapus.',
                ]);
            }

            if ($lockedPks->penempatanSdm()->exists()) {
                throw ValidationException::withMessages([
                    'pks' => 'PKS yang sudah memiliki penempatan SDM tidak dapat dihapus.',
                ]);
            }

            $lockedPks->delete();
        });
    }

    public function markWaitingSignature(Pks $pks): Pks
    {
        return DB::transaction(function () use ($pks): Pks {
            $lockedPks = Pks::query()
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPks->status_pks !== Pks::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status_pks' => 'Hanya PKS berstatus Draft yang dapat diajukan ke Menunggu Tanda Tangan.',
                ]);
            }

            $lockedPks->update([
                'status_pks' => Pks::STATUS_MENUNGGU_TANDA_TANGAN,
            ]);

            return $lockedPks->load(['transaksi', 'tenagaKerja']);
        });
    }

    public function uploadSignedDocument(Pks $pks, UploadedFile $file, ?string $tanggalPenandatanganan = null): Pks
    {
        Validator::make(
            ['file_pks' => $file],
            ['file_pks' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']],
            [
                'file_pks.mimes' => 'Dokumen PKS bertanda tangan harus berformat PDF, JPG, atau PNG.',
                'file_pks.max' => 'Ukuran dokumen PKS maksimal 5 MB.',
            ]
        )->validate();

        $signedDate = $tanggalPenandatanganan !== null && trim($tanggalPenandatanganan) !== ''
            ? Carbon::parse($tanggalPenandatanganan, self::TIMEZONE)->toDateString()
            : Carbon::now(self::TIMEZONE)->toDateString();

        $storedPath = Storage::disk(self::PRIVATE_DISK)->putFile(self::STORAGE_DIRECTORY, $file);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file_pks' => 'Dokumen PKS gagal disimpan pada penyimpanan privat.',
            ]);
        }

        try {
            $signed = DB::transaction(function () use ($pks, $storedPath, $signedDate): Pks {
                $lockedPks = Pks::query()
                    ->whereKey($pks->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($lockedPks->status_pks, [Pks::STATUS_DISETUJUI, Pks::STATUS_MENUNGGU_TANDA_TANGAN], true)) {
                    throw ValidationException::withMessages([
                        'status_pks' => $lockedPks->status_pks === Pks::STATUS_DITANDATANGANI
                            ? 'PKS sudah berstatus Ditandatangani dan bersifat permanen.'
                            : 'Dokumen PKS bertanda tangan hanya dapat diunggah setelah PKS disetujui Direktur atau berstatus Menunggu Tanda Tangan.',
                    ]);
                }

                if ($lockedPks->tanggal_pembuatan !== null && $signedDate < $lockedPks->tanggal_pembuatan->toDateString()) {
                    throw ValidationException::withMessages([
                        'tanggal_penandatanganan' => 'Tanggal penandatanganan tidak boleh lebih awal dari tanggal pembuatan PKS.',
                    ]);
                }

                $lockedPks->update([
                    'status_pks' => Pks::STATUS_DITANDATANGANI,
                    'tanggal_penandatanganan' => $signedDate,
                    'file_pks' => $storedPath,
                ]);

                return $lockedPks->load(['transaksi', 'tenagaKerja']);
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PRIVATE_DISK)->delete($storedPath);

            throw $exception;
        }

        app(TransactionLifecycleService::class)->syncById((int) $signed->id_transaksi);

        return $signed;
    }

    /**
     * @param  array<string, mixed>  $terms
     */
    public function submitForApproval(Pks $pks, array $terms, PdfDocumentService $pdfs): Pks
    {
        $submitted = DB::transaction(function () use ($pks, $terms, $pdfs): Pks {
            $lockedPks = Pks::query()
                ->with(['transaksi.klien', 'transaksi.kontrak', 'tenagaKerja'])
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPks->status_pks, [Pks::STATUS_DRAFT, Pks::STATUS_DITOLAK], true)) {
                throw ValidationException::withMessages([
                    'status_pks' => 'PKS hanya dapat diajukan kepada Direktur dari status Draft atau Ditolak.',
                ]);
            }

            $today = Carbon::now(self::TIMEZONE)->toDateString();

            $lockedPks->update([
                'status_pks' => Pks::STATUS_DIAJUKAN,
                'tanggal_pengajuan' => $today,
                'id_pengguna' => null,
                'tanggal_persetujuan' => null,
            ]);

            $disk = Storage::disk(self::PRIVATE_DISK);

            if ($terms !== []) {
                $draftBinary = $pdfs->renderPks($lockedPks, $terms, false);
                $stagedApprovedBinary = $pdfs->renderPks($lockedPks, $terms, true);

                $disk->put($lockedPks->draftPdfPath(), $draftBinary);
                $disk->put($lockedPks->stagedApprovedPdfPath(), $stagedApprovedBinary);
            } elseif (! $disk->exists($lockedPks->draftPdfPath()) || ! $disk->exists($lockedPks->stagedApprovedPdfPath())) {
                throw ValidationException::withMessages([
                    'status_pks' => 'Dokumen draf PKS belum tersedia. Lengkapi ketentuan kerja terlebih dahulu sebelum mengajukan ke Direktur.',
                ]);
            }

            return $lockedPks->load(['transaksi', 'tenagaKerja', 'approver']);
        });

        app(TransactionLifecycleService::class)->syncById((int) $submitted->id_transaksi);

        return $submitted;
    }

    public function approve(Pks $pks, User $director): Pks
    {
        $approved = DB::transaction(function () use ($pks, $director): Pks {
            $lockedPks = Pks::query()
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPks->status_pks !== Pks::STATUS_DIAJUKAN) {
                throw ValidationException::withMessages([
                    'status_pks' => 'Hanya PKS berstatus Diajukan yang dapat disetujui oleh Direktur.',
                ]);
            }

            $disk = Storage::disk(self::PRIVATE_DISK);

            if (! $disk->exists($lockedPks->stagedApprovedPdfPath())) {
                throw ValidationException::withMessages([
                    'status_pks' => 'Dokumen PKS yang diajukan belum tersedia untuk disetujui. Minta Admin mengajukan ulang PKS.',
                ]);
            }

            $lockedPks->update([
                'status_pks' => Pks::STATUS_DISETUJUI,
                'id_pengguna' => $director->id_pengguna,
                'tanggal_persetujuan' => Carbon::now(self::TIMEZONE)->toDateString(),
                'catatan_penolakan' => null,
            ]);

            $disk->put($lockedPks->approvedPdfPath(), (string) $disk->get($lockedPks->stagedApprovedPdfPath()));
            $disk->delete($lockedPks->stagedApprovedPdfPath());

            return $lockedPks->load(['transaksi', 'tenagaKerja', 'approver']);
        });

        app(TransactionLifecycleService::class)->syncById((int) $approved->id_transaksi);

        return $approved;
    }

    public function reject(Pks $pks, string $reason): Pks
    {
        $rejected = DB::transaction(function () use ($pks, $reason): Pks {
            $lockedPks = Pks::query()
                ->whereKey($pks->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPks->status_pks !== Pks::STATUS_DIAJUKAN) {
                throw ValidationException::withMessages([
                    'status_pks' => 'Hanya PKS berstatus Diajukan yang dapat ditolak oleh Direktur.',
                ]);
            }

            $lockedPks->update([
                'status_pks' => Pks::STATUS_DITOLAK,
                'id_pengguna' => null,
                'tanggal_persetujuan' => null,
                'catatan_penolakan' => trim($reason),
            ]);

            Storage::disk(self::PRIVATE_DISK)->delete($lockedPks->stagedApprovedPdfPath());

            return $lockedPks->load(['transaksi', 'tenagaKerja', 'approver']);
        });

        app(TransactionLifecycleService::class)->syncById((int) $rejected->id_transaksi);

        return $rejected;
    }

    /**
     * Create individual Draft PKS records and draft PDFs for multiple workers grouped by category.
     * Work-condition inputs are rendered directly into each private draft PDF and never persisted in the database.
     *
     * @param  array<int, int|string>  $workerIds
     * @param  array<int, array<string, mixed>>  $categoriesPayload
     * @return Collection<int, Pks>
     */
    public function createBulkDrafts(
        TransaksiPengadaan $transaksi,
        array $workerIds,
        array $categoriesPayload,
        PdfDocumentService $pdfs,
        ?string $tanggalPembuatan = null,
        bool $submitImmediately = false
    ): Collection {
        $normalizedWorkerIds = array_values(array_map('intval', $workerIds));

        if ($normalizedWorkerIds === []) {
            throw ValidationException::withMessages([
                'worker_ids' => 'Minimal satu tenaga kerja harus dipilih.',
            ]);
        }

        if (count(array_unique($normalizedWorkerIds)) !== count($normalizedWorkerIds)) {
            throw ValidationException::withMessages([
                'worker_ids' => 'Tenaga kerja tidak boleh dipilih lebih dari sekali.',
            ]);
        }

        $termsByCategory = [];
        foreach ($categoriesPayload as $entry) {
            $key = mb_strtolower(trim((string) ($entry['kategori'] ?? '')));
            if ($key !== '') {
                $termsByCategory[$key] = [
                    'upah' => $entry['upah'],
                    'satuan_upah' => trim((string) $entry['satuan_upah']),
                    'jadwal_kerja' => trim((string) $entry['jadwal_kerja']),
                    'waktu_istirahat' => trim((string) $entry['waktu_istirahat']),
                    'ketentuan_lembur' => trim((string) $entry['ketentuan_lembur']),
                    'lokasi_penempatan' => trim((string) $entry['lokasi_penempatan']),
                    'durasi_kerja' => trim((string) $entry['durasi_kerja']),
                    'fasilitas' => isset($entry['fasilitas']) ? trim((string) $entry['fasilitas']) : null,
                    'ketentuan_tambahan' => isset($entry['ketentuan_tambahan']) ? trim((string) $entry['ketentuan_tambahan']) : null,
                ];
            }
        }

        $createdDate = $tanggalPembuatan !== null && trim($tanggalPembuatan) !== ''
            ? Carbon::parse($tanggalPembuatan, self::TIMEZONE)
            : Carbon::now(self::TIMEZONE);

        $year = (int) $createdDate->year;
        $dateString = $createdDate->toDateString();
        $submissionDate = $submitImmediately ? Carbon::now(self::TIMEZONE)->toDateString() : null;

        $createdList = $this->numberGenerator->withYearLock($year, function () use (
            $transaksi,
            $normalizedWorkerIds,
            $termsByCategory,
            $pdfs,
            $year,
            $dateString,
            $submitImmediately,
            $submissionDate
        ): Collection {
            $writtenPdfPaths = [];

            try {
                return DB::transaction(function () use (
                    $transaksi,
                    $normalizedWorkerIds,
                    $termsByCategory,
                    $pdfs,
                    $year,
                    $dateString,
                    $submitImmediately,
                    $submissionDate,
                    &$writtenPdfPaths
                ): Collection {
                    $lockedTransaksi = TransaksiPengadaan::query()
                        ->with(['klien', 'kontrak', 'details'])
                        ->whereKey($transaksi->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedTransaksi->jenis_pengadaan !== 'jasa') {
                        throw ValidationException::withMessages([
                            'id_transaksi' => 'PKS hanya dapat dibuat untuk transaksi pengadaan berjenis jasa.',
                        ]);
                    }

                    if ($lockedTransaksi->kontrak?->status_kontrak !== 'valid') {
                        throw ValidationException::withMessages([
                            'id_transaksi' => 'PKS hanya dapat dibuat setelah kontrak transaksi berstatus Valid.',
                        ]);
                    }

                    $sortedIds = $normalizedWorkerIds;
                    sort($sortedIds);

                    $lockedWorkers = TenagaKerja::query()
                        ->whereIn('id_tenaga_kerja', $sortedIds)
                        ->orderBy('id_tenaga_kerja')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_tenaga_kerja');

                    if ($lockedWorkers->count() !== count($normalizedWorkerIds)) {
                        throw ValidationException::withMessages([
                            'worker_ids' => 'Satu atau lebih tenaga kerja yang dipilih tidak ditemukan.',
                        ]);
                    }

                    $maxPks = (int) $lockedTransaksi->details->sum('jumlah');
                    $existingPksCount = Pks::query()
                        ->where('id_transaksi', $lockedTransaksi->id_transaksi)
                        ->count();

                    if ($maxPks <= 0 || ($existingPksCount + count($normalizedWorkerIds)) > $maxPks) {
                        $remaining = max(0, $maxPks - $existingPksCount);
                        throw ValidationException::withMessages([
                            'worker_ids' => "Jumlah tenaga kerja yang dipilih melebihi sisa kuota kebutuhan transaksi ({$remaining} orang).",
                        ]);
                    }

                    $existingWorkerIds = Pks::query()
                        ->where('id_transaksi', $lockedTransaksi->id_transaksi)
                        ->whereIn('id_tenaga_kerja', $sortedIds)
                        ->pluck('id_tenaga_kerja')
                        ->all();

                    if ($existingWorkerIds !== []) {
                        throw ValidationException::withMessages([
                            'worker_ids' => 'Satu atau lebih tenaga kerja yang dipilih sudah memiliki PKS pada transaksi ini.',
                        ]);
                    }

                    $created = collect();

                    foreach ($normalizedWorkerIds as $workerId) {
                        /** @var TenagaKerja $worker */
                        $worker = $lockedWorkers->get($workerId);

                        if ($worker->status === TenagaKerja::STATUS_TIDAK_AKTIF) {
                            throw ValidationException::withMessages([
                                'worker_ids' => "Tenaga kerja {$worker->nama} berstatus Tidak Aktif dan tidak dapat dibuatkan PKS.",
                            ]);
                        }

                        $categoryKey = mb_strtolower(trim((string) $worker->keahlian));

                        if (! isset($termsByCategory[$categoryKey])) {
                            throw ValidationException::withMessages([
                                'categories' => "Ketentuan kerja untuk kategori {$worker->keahlian} wajib dilengkapi.",
                            ]);
                        }

                        $nomorPks = $this->numberGenerator->next($year);

                        $pks = Pks::create([
                            'id_transaksi' => $lockedTransaksi->id_transaksi,
                            'id_tenaga_kerja' => $worker->id_tenaga_kerja,
                            'nomor_pks' => $nomorPks,
                            'tanggal_pembuatan' => $dateString,
                            'tanggal_pengajuan' => $submissionDate,
                            'tanggal_penandatanganan' => null,
                            'status_pks' => $submitImmediately ? Pks::STATUS_DIAJUKAN : Pks::STATUS_DRAFT,
                            'file_pks' => null,
                        ]);

                        $pks->setRelation('transaksi', $lockedTransaksi);
                        $pks->setRelation('tenagaKerja', $worker);

                        $draftBinary = $pdfs->renderPks($pks, $termsByCategory[$categoryKey], false);
                        $stagedApprovedBinary = $pdfs->renderPks($pks, $termsByCategory[$categoryKey], true);

                        $draftPath = $pks->draftPdfPath();
                        $stagedPath = $pks->stagedApprovedPdfPath();

                        Storage::disk(self::PRIVATE_DISK)->put($draftPath, $draftBinary);
                        $writtenPdfPaths[] = $draftPath;

                        Storage::disk(self::PRIVATE_DISK)->put($stagedPath, $stagedApprovedBinary);
                        $writtenPdfPaths[] = $stagedPath;

                        $created->push($pks);
                    }

                    return $created;
                });
            } catch (Throwable $exception) {
                if ($writtenPdfPaths !== []) {
                    Storage::disk(self::PRIVATE_DISK)->delete($writtenPdfPaths);
                }

                throw $exception;
            }
        });

        app(TransactionLifecycleService::class)->syncById((int) $transaksi->getKey());

        return $createdList;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        if ($exception instanceof UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [1062, 19, 2067], true);
    }
}
