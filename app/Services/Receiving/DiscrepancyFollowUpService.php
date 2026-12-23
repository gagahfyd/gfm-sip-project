<?php

namespace App\Services\Receiving;

use App\Models\Ketidaksesuaian;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DiscrepancyFollowUpService
{
    /**
     * @param  array{
     *     jenis_tindak_lanjut:string,
     *     tanggal_tindak_lanjut:string,
     *     hasil_tindak_lanjut?:?string,
     *     keterangan?:?string
     * }  $data
     */
    public function create(Ketidaksesuaian $ketidaksesuaian, User $admin, array $data): TindakLanjut
    {
        Gate::forUser($admin)->authorize('create', TindakLanjut::class);

        $jenis = (string) ($data['jenis_tindak_lanjut'] ?? '');

        if (! in_array($jenis, TindakLanjut::JENIS_OPTIONS, true)) {
            throw ValidationException::withMessages([
                'jenis_tindak_lanjut' => 'Jenis tindak lanjut tidak valid.',
            ]);
        }

        $tanggal = Carbon::parse((string) $data['tanggal_tindak_lanjut'])->toDateString();
        $hasil = isset($data['hasil_tindak_lanjut']) && trim((string) $data['hasil_tindak_lanjut']) !== ''
            ? trim((string) $data['hasil_tindak_lanjut'])
            : null;
        $keterangan = isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
            ? trim((string) $data['keterangan'])
            : null;

        return DB::transaction(function () use ($ketidaksesuaian, $admin, $jenis, $tanggal, $hasil, $keterangan): TindakLanjut {
            $lockedDiscrepancy = Ketidaksesuaian::query()
                ->whereKey($ketidaksesuaian->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDiscrepancy->status === Ketidaksesuaian::STATUS_SELESAI) {
                throw ValidationException::withMessages([
                    'ketidaksesuaian' => 'Ketidaksesuaian yang sudah berstatus Selesai tidak dapat ditambah tindak lanjut baru.',
                ]);
            }

            $followUp = TindakLanjut::create([
                'id_ketidaksesuaian' => $lockedDiscrepancy->id_ketidaksesuaian,
                'id_pengguna' => $admin->id_pengguna,
                'jenis_tindak_lanjut' => $jenis,
                'tanggal_tindak_lanjut' => $tanggal,
                'hasil_tindak_lanjut' => $hasil,
                'status' => TindakLanjut::STATUS_DALAM_PROSES,
                'keterangan' => $keterangan,
            ]);

            if ($lockedDiscrepancy->status !== Ketidaksesuaian::STATUS_DALAM_PROSES) {
                $lockedDiscrepancy->update([
                    'status' => Ketidaksesuaian::STATUS_DALAM_PROSES,
                ]);
            }

            return $followUp->load(['ketidaksesuaian', 'pengguna:id_pengguna,nama,username,role']);
        });
    }

    /**
     * @param  array{
     *     status?:string,
     *     hasil_tindak_lanjut?:?string,
     *     keterangan?:?string
     * }  $data
     */
    public function updateStatus(TindakLanjut $tindakLanjut, User $admin, array $data): TindakLanjut
    {
        Gate::forUser($admin)->authorize('update', $tindakLanjut);

        $targetStatus = (string) ($data['status'] ?? '');

        if ($targetStatus !== TindakLanjut::STATUS_SELESAI) {
            throw ValidationException::withMessages([
                'status' => 'Status tindak lanjut hanya dapat diperbarui dari Dalam Proses menjadi Selesai.',
            ]);
        }

        return DB::transaction(function () use ($tindakLanjut, $data): TindakLanjut {
            Ketidaksesuaian::query()
                ->whereKey($tindakLanjut->id_ketidaksesuaian)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedFollowUp = TindakLanjut::query()
                ->whereKey($tindakLanjut->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedFollowUp->status !== TindakLanjut::STATUS_DALAM_PROSES) {
                throw ValidationException::withMessages([
                    'status' => 'Tindak lanjut yang sudah berstatus Selesai tidak dapat diubah kembali.',
                ]);
            }

            $updates = ['status' => TindakLanjut::STATUS_SELESAI];

            if (array_key_exists('hasil_tindak_lanjut', $data)) {
                $hasil = trim((string) $data['hasil_tindak_lanjut']);
                $updates['hasil_tindak_lanjut'] = $hasil !== '' ? $hasil : null;
            }

            if (array_key_exists('keterangan', $data)) {
                $ket = trim((string) $data['keterangan']);
                $updates['keterangan'] = $ket !== '' ? $ket : null;
            }

            $lockedFollowUp->update($updates);

            // Status ketidaksesuaian TIDAK otomatis berubah menjadi selesai di sini.
            return $lockedFollowUp->load(['ketidaksesuaian', 'pengguna:id_pengguna,nama,username,role']);
        });
    }

    public function completeDiscrepancy(Ketidaksesuaian $ketidaksesuaian, User $admin): Ketidaksesuaian
    {
        Gate::forUser($admin)->authorize('resolveDiscrepancy', TindakLanjut::class);

        $resolved = DB::transaction(function () use ($ketidaksesuaian): Ketidaksesuaian {
            $lockedDiscrepancy = Ketidaksesuaian::query()
                ->whereKey($ketidaksesuaian->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDiscrepancy->status === Ketidaksesuaian::STATUS_SELESAI) {
                throw ValidationException::withMessages([
                    'ketidaksesuaian' => 'Ketidaksesuaian ini sudah berstatus Selesai.',
                ]);
            }

            $followUps = TindakLanjut::query()
                ->where('id_ketidaksesuaian', $lockedDiscrepancy->id_ketidaksesuaian)
                ->lockForUpdate()
                ->get();

            if ($followUps->isEmpty()) {
                throw ValidationException::withMessages([
                    'ketidaksesuaian' => 'Ketidaksesuaian belum memiliki catatan tindak lanjut sehingga belum dapat diselesaikan.',
                ]);
            }

            $hasIncomplete = $followUps->contains(
                fn (TindakLanjut $followUp): bool => $followUp->status !== TindakLanjut::STATUS_SELESAI
            );

            if ($hasIncomplete) {
                throw ValidationException::withMessages([
                    'ketidaksesuaian' => 'Seluruh tindak lanjut harus berstatus Selesai sebelum ketidaksesuaian dapat ditutup.',
                ]);
            }

            $lockedDiscrepancy->update([
                'status' => Ketidaksesuaian::STATUS_SELESAI,
            ]);

            return $lockedDiscrepancy->load(['tindakLanjut', 'detailPenerimaan.penerimaanBarang.purchaseOrder']);
        });

        $transaksiId = (int) ($resolved->detailPenerimaan?->penerimaanBarang?->purchaseOrder?->id_transaksi ?? 0);

        if ($transaksiId > 0) {
            app(TransactionLifecycleService::class)->syncById($transaksiId);
        }

        return $resolved;
    }
}
