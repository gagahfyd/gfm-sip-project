<?php

namespace App\Services\Workforce;

use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenempatanSdmService
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * @param  array{
     *     posisi_pekerjaan:string,
     *     lokasi_proyek:string,
     *     tanggal_mulai:string,
     *     tanggal_selesai?:?string
     * }  $data
     */
    public function create(Pks $pks, array $data): PenempatanSdm
    {
        $posisi = trim((string) ($data['posisi_pekerjaan'] ?? ''));
        $lokasi = trim((string) ($data['lokasi_proyek'] ?? ''));
        $tanggalMulaiRaw = trim((string) ($data['tanggal_mulai'] ?? ''));

        if ($posisi === '' || mb_strlen($posisi) > 100) {
            throw ValidationException::withMessages([
                'posisi_pekerjaan' => 'Posisi pekerjaan wajib diisi dan maksimal 100 karakter.',
            ]);
        }

        if ($lokasi === '' || mb_strlen($lokasi) > 150) {
            throw ValidationException::withMessages([
                'lokasi_proyek' => 'Lokasi proyek wajib diisi dan maksimal 150 karakter.',
            ]);
        }

        if ($tanggalMulaiRaw === '') {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal mulai penempatan wajib diisi.',
            ]);
        }

        $tanggalMulai = Carbon::parse($tanggalMulaiRaw, self::TIMEZONE)->toDateString();
        $tanggalSelesai = isset($data['tanggal_selesai']) && trim((string) $data['tanggal_selesai']) !== ''
            ? Carbon::parse((string) $data['tanggal_selesai'], self::TIMEZONE)->toDateString()
            : null;

        if ($tanggalSelesai !== null && $tanggalSelesai < $tanggalMulai) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai penempatan.',
            ]);
        }

        try {
            return DB::transaction(function () use ($pks, $posisi, $lokasi, $tanggalMulai, $tanggalSelesai): PenempatanSdm {
                $lockedWorker = TenagaKerja::query()
                    ->whereKey($pks->id_tenaga_kerja)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPks = Pks::query()
                    ->whereKey($pks->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPks->status_pks !== Pks::STATUS_DITANDATANGANI) {
                    throw ValidationException::withMessages([
                        'id_pks' => 'Penempatan SDM hanya dapat dibuat untuk PKS yang sudah berstatus Ditandatangani.',
                    ]);
                }

                if ($lockedPks->penempatanSdm()->exists()) {
                    throw ValidationException::withMessages([
                        'id_pks' => 'PKS ini sudah memiliki catatan penempatan SDM.',
                    ]);
                }

                if ($lockedWorker->status === TenagaKerja::STATUS_TIDAK_AKTIF) {
                    throw ValidationException::withMessages([
                        'id_tenaga_kerja' => 'Tenaga kerja berstatus Tidak Aktif tidak dapat dibuatkan penempatan SDM.',
                    ]);
                }

                $penempatan = PenempatanSdm::create([
                    'id_pks' => $lockedPks->id_pks,
                    'posisi_pekerjaan' => $posisi,
                    'lokasi_proyek' => $lokasi,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                    'status_penempatan' => PenempatanSdm::STATUS_DIRENCANAKAN,
                ]);

                return $penempatan->load(['pks.transaksi', 'pks.tenagaKerja']);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'id_pks' => 'PKS ini sudah memiliki catatan penempatan SDM.',
            ]);
        }
    }

    public function activate(PenempatanSdm $penempatan): PenempatanSdm
    {
        return DB::transaction(function () use ($penempatan): PenempatanSdm {
            $pksId = $penempatan->id_pks;
            $workerId = (int) Pks::query()->whereKey($pksId)->value('id_tenaga_kerja');

            $lockedWorker = TenagaKerja::query()
                ->whereKey($workerId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPks = Pks::query()
                ->whereKey($pksId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPenempatan = PenempatanSdm::query()
                ->whereKey($penempatan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenempatan->status_penempatan !== PenempatanSdm::STATUS_DIRENCANAKAN) {
                throw ValidationException::withMessages([
                    'status_penempatan' => 'Hanya penempatan berstatus Direncanakan yang dapat diaktifkan menjadi Berlangsung.',
                ]);
            }

            if ($lockedPks->status_pks !== Pks::STATUS_DITANDATANGANI) {
                throw ValidationException::withMessages([
                    'id_pks' => 'Penempatan hanya dapat diaktifkan jika PKS berstatus Ditandatangani.',
                ]);
            }

            if ($lockedWorker->status === TenagaKerja::STATUS_TIDAK_AKTIF) {
                throw ValidationException::withMessages([
                    'id_tenaga_kerja' => 'Tenaga kerja berstatus Tidak Aktif tidak dapat diaktifkan penempatannya.',
                ]);
            }

            if ($lockedWorker->hasActivePlacement($lockedPenempatan->id_penempatan)) {
                throw ValidationException::withMessages([
                    'id_tenaga_kerja' => 'Tenaga kerja sudah memiliki penempatan lain yang sedang berlangsung.',
                ]);
            }

            $lockedPenempatan->update([
                'status_penempatan' => PenempatanSdm::STATUS_BERLANGSUNG,
            ]);

            if ($lockedWorker->status !== TenagaKerja::STATUS_DITEMPATKAN) {
                $lockedWorker->update([
                    'status' => TenagaKerja::STATUS_DITEMPATKAN,
                ]);
            }

            return $lockedPenempatan->load(['pks.transaksi', 'pks.tenagaKerja']);
        });
    }

    public function complete(PenempatanSdm $penempatan, ?string $tanggalSelesai = null): PenempatanSdm
    {
        $completed = DB::transaction(function () use ($penempatan, $tanggalSelesai): PenempatanSdm {
            $pksId = $penempatan->id_pks;
            $workerId = (int) Pks::query()->whereKey($pksId)->value('id_tenaga_kerja');

            $lockedWorker = TenagaKerja::query()
                ->whereKey($workerId)
                ->lockForUpdate()
                ->firstOrFail();

            Pks::query()
                ->whereKey($pksId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPenempatan = PenempatanSdm::query()
                ->whereKey($penempatan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenempatan->status_penempatan !== PenempatanSdm::STATUS_BERLANGSUNG) {
                throw ValidationException::withMessages([
                    'status_penempatan' => 'Hanya penempatan berstatus Berlangsung yang dapat diselesaikan.',
                ]);
            }

            $endDate = $tanggalSelesai !== null && trim($tanggalSelesai) !== ''
                ? Carbon::parse($tanggalSelesai, self::TIMEZONE)->toDateString()
                : Carbon::now(self::TIMEZONE)->toDateString();

            if ($lockedPenempatan->tanggal_mulai !== null && $endDate < $lockedPenempatan->tanggal_mulai->toDateString()) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai penempatan.',
                ]);
            }

            $lockedPenempatan->update([
                'status_penempatan' => PenempatanSdm::STATUS_SELESAI,
                'tanggal_selesai' => $endDate,
            ]);

            if ($lockedWorker->status !== TenagaKerja::STATUS_TIDAK_AKTIF
                && ! $lockedWorker->hasActivePlacement($lockedPenempatan->id_penempatan)) {
                $lockedWorker->update([
                    'status' => TenagaKerja::STATUS_TERSEDIA,
                ]);
            }

            return $lockedPenempatan->load(['pks.transaksi', 'pks.tenagaKerja']);
        });

        $transaksiId = (int) ($completed->pks?->id_transaksi ?? 0);

        if ($transaksiId > 0) {
            app(TransactionLifecycleService::class)->syncById($transaksiId);
        }

        return $completed;
    }
}
