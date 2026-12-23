<?php

namespace App\Services\Receiving;

use App\Enums\UserRole;
use App\Exceptions\Receiving\GoodsReceivingConcurrencyException;
use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Finance\ConcurrencyFailure;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsReceivingService
{
    private const MAX_CONFLICT_ATTEMPTS = 3;

    /**
     * @param  array{
     *     nomor_surat_jalan:string,
     *     tanggal_terima:string,
     *     catatan_pemeriksaan?:?string,
     *     details:array<int, array{
     *         id_detail_po:int|string,
     *         jumlah_diterima:int|string,
     *         kondisi_barang:string,
     *         hasil_pemeriksaan:string,
     *         catatan?:?string,
     *         ketidaksesuaian?:array<int, array{
     *             jenis_ketidaksesuaian:string,
     *             jumlah_bermasalah:int|string,
     *             deskripsi:string
     *         }>
     *     }>
     * }  $payload
     */
    public function record(PurchaseOrder $purchaseOrder, User $fieldStaff, array $payload): PenerimaanBarang
    {
        if (! $fieldStaff->hasRole(UserRole::PENERIMA_LAPANGAN)) {
            throw new AuthorizationException('Hanya Staf Penerima Lapangan yang dapat mencatat penerimaan barang.');
        }

        $normalized = $this->normalizePayload($payload);
        $conflictAttempts = 0;

        while (true) {
            try {
                $penerimaan = DB::transaction(fn (): PenerimaanBarang => $this->recordInTransaction(
                    $purchaseOrder,
                    $fieldStaff,
                    $normalized
                ));

                app(TransactionLifecycleService::class)->syncById((int) $purchaseOrder->id_transaksi);

                return $penerimaan;
            } catch (UniqueConstraintViolationException $exception) {
                if (ConcurrencyFailure::isUniqueViolationOn($exception, 'id_po')
                    || ConcurrencyFailure::isUniqueViolationOn($exception, 'id_detail_po')) {
                    throw ValidationException::withMessages([
                        'penerimaan' => 'Purchase Order ini sudah memiliki catatan penerimaan barang.',
                    ]);
                }

                throw $exception;
            } catch (QueryException|DeadlockException $exception) {
                if (! ConcurrencyFailure::isRetryable($exception)) {
                    throw $exception;
                }

                if (++$conflictAttempts >= self::MAX_CONFLICT_ATTEMPTS) {
                    throw new GoodsReceivingConcurrencyException(previous: $exception);
                }

                ConcurrencyFailure::backoff($conflictAttempts);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     nomor_surat_jalan:string,
     *     tanggal_terima:string,
     *     catatan_pemeriksaan:?string,
     *     details:array<int, array{
     *         index:int,
     *         id_detail_po:int,
     *         jumlah_diterima:int,
     *         kondisi_barang:string,
     *         hasil_pemeriksaan:string,
     *         catatan:?string,
     *         ketidaksesuaian:array<int, array{
     *             index:int,
     *             jenis_ketidaksesuaian:string,
     *             jumlah_bermasalah:int,
     *             deskripsi:string
     *         }>
     *     }>
     * }
     */
    private function normalizePayload(array $payload): array
    {
        $nomorSuratJalan = trim((string) ($payload['nomor_surat_jalan'] ?? ''));

        if ($nomorSuratJalan === '' || mb_strlen($nomorSuratJalan) > 50) {
            throw ValidationException::withMessages([
                'nomor_surat_jalan' => 'Nomor surat jalan wajib diisi dan maksimal 50 karakter.',
            ]);
        }

        $rawDate = trim((string) ($payload['tanggal_terima'] ?? ''));

        if ($rawDate === '') {
            throw ValidationException::withMessages([
                'tanggal_terima' => 'Tanggal penerimaan wajib diisi.',
            ]);
        }

        $tanggalTerima = Carbon::parse($rawDate)->toDateString();
        $catatanPemeriksaan = isset($payload['catatan_pemeriksaan']) && trim((string) $payload['catatan_pemeriksaan']) !== ''
            ? trim((string) $payload['catatan_pemeriksaan'])
            : null;

        $rawDetails = $payload['details'] ?? null;

        if (! is_array($rawDetails) || $rawDetails === []) {
            throw ValidationException::withMessages([
                'details' => 'Seluruh detail barang pada Purchase Order wajib diperiksa.',
            ]);
        }

        $normalizedDetails = [];
        $seenDetailPoIds = [];

        foreach (array_values($rawDetails) as $index => $row) {
            $detailPoId = isset($row['id_detail_po']) ? (int) $row['id_detail_po'] : 0;

            if ($detailPoId <= 0) {
                throw ValidationException::withMessages([
                    "details.{$index}.id_detail_po" => 'Detail Purchase Order tidak valid.',
                ]);
            }

            if (isset($seenDetailPoIds[$detailPoId])) {
                throw ValidationException::withMessages([
                    "details.{$index}.id_detail_po" => 'Detail Purchase Order tidak boleh diduplikasi dalam satu penerimaan.',
                ]);
            }

            if (! array_key_exists('jumlah_diterima', $row) || ! is_numeric($row['jumlah_diterima']) || (int) $row['jumlah_diterima'] != $row['jumlah_diterima']) {
                throw ValidationException::withMessages([
                    "details.{$index}.jumlah_diterima" => 'Jumlah diterima harus berupa bilangan bulat.',
                ]);
            }

            $jumlahDiterima = (int) $row['jumlah_diterima'];

            if ($jumlahDiterima < 0) {
                throw ValidationException::withMessages([
                    "details.{$index}.jumlah_diterima" => 'Jumlah diterima tidak boleh negatif.',
                ]);
            }

            $kondisi = trim((string) ($row['kondisi_barang'] ?? ''));

            if ($kondisi === '' || mb_strlen($kondisi) > 100) {
                throw ValidationException::withMessages([
                    "details.{$index}.kondisi_barang" => 'Kondisi barang wajib diisi dan maksimal 100 karakter.',
                ]);
            }

            $hasil = (string) ($row['hasil_pemeriksaan'] ?? '');

            if (! in_array($hasil, [DetailPenerimaan::HASIL_SESUAI, DetailPenerimaan::HASIL_TIDAK_SESUAI], true)) {
                throw ValidationException::withMessages([
                    "details.{$index}.hasil_pemeriksaan" => 'Hasil pemeriksaan tidak valid.',
                ]);
            }

            $catatan = isset($row['catatan']) && trim((string) $row['catatan']) !== ''
                ? trim((string) $row['catatan'])
                : null;

            $rawDiscrepancies = $row['ketidaksesuaian'] ?? [];

            if (! is_array($rawDiscrepancies)) {
                throw ValidationException::withMessages([
                    "details.{$index}.ketidaksesuaian" => 'Format catatan ketidaksesuaian tidak valid.',
                ]);
            }

            $normalizedDiscrepancies = [];

            foreach (array_values($rawDiscrepancies) as $dIndex => $disc) {
                $jenis = (string) ($disc['jenis_ketidaksesuaian'] ?? '');

                if (! in_array($jenis, Ketidaksesuaian::JENIS_OPTIONS, true)) {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian.{$dIndex}.jenis_ketidaksesuaian" => 'Jenis ketidaksesuaian tidak valid.',
                    ]);
                }

                if (! array_key_exists('jumlah_bermasalah', $disc) || ! is_numeric($disc['jumlah_bermasalah']) || (int) $disc['jumlah_bermasalah'] != $disc['jumlah_bermasalah']) {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian.{$dIndex}.jumlah_bermasalah" => 'Jumlah bermasalah harus berupa bilangan bulat.',
                    ]);
                }

                $jumlahBermasalah = (int) $disc['jumlah_bermasalah'];

                if ($jumlahBermasalah < 1) {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian.{$dIndex}.jumlah_bermasalah" => 'Jumlah bermasalah minimal 1.',
                    ]);
                }

                $deskripsi = trim((string) ($disc['deskripsi'] ?? ''));

                if ($deskripsi === '') {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian.{$dIndex}.deskripsi" => 'Deskripsi ketidaksesuaian wajib diisi.',
                    ]);
                }

                $normalizedDiscrepancies[] = [
                    'index' => $dIndex,
                    'jenis_ketidaksesuaian' => $jenis,
                    'jumlah_bermasalah' => $jumlahBermasalah,
                    'deskripsi' => $deskripsi,
                ];
            }

            $seenDetailPoIds[$detailPoId] = true;
            $normalizedDetails[] = [
                'index' => $index,
                'id_detail_po' => $detailPoId,
                'jumlah_diterima' => $jumlahDiterima,
                'kondisi_barang' => $kondisi,
                'hasil_pemeriksaan' => $hasil,
                'catatan' => $catatan,
                'ketidaksesuaian' => $normalizedDiscrepancies,
            ];
        }

        return [
            'nomor_surat_jalan' => $nomorSuratJalan,
            'tanggal_terima' => $tanggalTerima,
            'catatan_pemeriksaan' => $catatanPemeriksaan,
            'details' => $normalizedDetails,
        ];
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    private function recordInTransaction(
        PurchaseOrder $purchaseOrder,
        User $fieldStaff,
        array $normalized
    ): PenerimaanBarang {
        $lockedPo = PurchaseOrder::query()
            ->whereKey($purchaseOrder->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPo->status_po !== PurchaseOrder::STATUS_DITERBITKAN) {
            throw ValidationException::withMessages([
                'penerimaan' => 'Penerimaan barang hanya dapat dicatat untuk Purchase Order berstatus Diterbitkan.',
            ]);
        }

        $existingReceiving = PenerimaanBarang::query()
            ->where('id_po', $lockedPo->id_po)
            ->lockForUpdate()
            ->exists();

        if ($existingReceiving) {
            throw ValidationException::withMessages([
                'penerimaan' => 'Purchase Order ini sudah memiliki catatan penerimaan barang.',
            ]);
        }

        // Hanya mengambil kolom operasional tanpa harga_beli.
        $poDetails = DetailPurchaseOrder::query()
            ->select(['id_detail_po', 'id_po', 'id_detail_pengadaan', 'nama_barang', 'spesifikasi', 'jumlah_pesan', 'satuan'])
            ->where('id_po', $lockedPo->id_po)
            ->orderBy('id_detail_po')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_detail_po');

        if ($poDetails->isEmpty()) {
            throw ValidationException::withMessages([
                'penerimaan' => 'Purchase Order tidak memiliki detail barang yang dapat diterima.',
            ]);
        }

        $submittedIds = array_column($normalized['details'], 'id_detail_po');
        $expectedIds = $poDetails->keys()->map(fn ($id): int => (int) $id)->all();

        foreach ($normalized['details'] as $detailInput) {
            if (! $poDetails->has($detailInput['id_detail_po'])) {
                throw ValidationException::withMessages([
                    "details.{$detailInput['index']}.id_detail_po" => 'Detail barang bukan bagian dari Purchase Order ini.',
                ]);
            }
        }

        $missingIds = array_diff($expectedIds, $submittedIds);

        if ($missingIds !== []) {
            throw ValidationException::withMessages([
                'details' => 'Penerimaan barang harus mencakup seluruh detail Purchase Order sekaligus (tidak boleh parsial).',
            ]);
        }

        $hasDiscrepancyOrMismatch = false;

        foreach ($normalized['details'] as $detailInput) {
            $index = $detailInput['index'];
            /** @var DetailPurchaseOrder $poDetail */
            $poDetail = $poDetails->get($detailInput['id_detail_po']);
            $orderedQty = (int) $poDetail->jumlah_pesan;
            $receivedQty = $detailInput['jumlah_diterima'];
            $discrepancies = $detailInput['ketidaksesuaian'];

            if ($receivedQty > $orderedQty) {
                throw ValidationException::withMessages([
                    "details.{$index}.jumlah_diterima" => "Jumlah diterima untuk {$poDetail->nama_barang} tidak boleh melebihi jumlah pesanan ({$orderedQty} {$poDetail->satuan}).",
                ]);
            }

            foreach ($discrepancies as $disc) {
                if ($disc['jumlah_bermasalah'] > $orderedQty) {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian.{$disc['index']}.jumlah_bermasalah" => "Jumlah bermasalah untuk {$poDetail->nama_barang} tidak boleh melebihi jumlah pesanan ({$orderedQty} {$poDetail->satuan}).",
                    ]);
                }
            }

            if ($receivedQty < $orderedQty) {
                $hasShortageDiscrepancy = collect($discrepancies)
                    ->contains(fn (array $disc): bool => $disc['jenis_ketidaksesuaian'] === Ketidaksesuaian::JENIS_KURANG_JUMLAH);

                if (! $hasShortageDiscrepancy) {
                    throw ValidationException::withMessages([
                        "details.{$index}.ketidaksesuaian" => "Jumlah diterima untuk {$poDetail->nama_barang} kurang dari pesanan; wajib mencatat minimal satu ketidaksesuaian jenis kurang_jumlah.",
                    ]);
                }
            }

            if ($detailInput['hasil_pemeriksaan'] === DetailPenerimaan::HASIL_TIDAK_SESUAI && $discrepancies === []) {
                throw ValidationException::withMessages([
                    "details.{$index}.ketidaksesuaian" => "Hasil pemeriksaan tidak sesuai untuk {$poDetail->nama_barang} wajib disertai minimal satu catatan ketidaksesuaian.",
                ]);
            }

            if ($detailInput['hasil_pemeriksaan'] === DetailPenerimaan::HASIL_TIDAK_SESUAI || $discrepancies !== []) {
                $hasDiscrepancyOrMismatch = true;
            }
        }

        $statusPenerimaan = $hasDiscrepancyOrMismatch
            ? PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN
            : PenerimaanBarang::STATUS_SESUAI;

        $recordedDate = now('Asia/Jakarta')->toDateString();

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $lockedPo->id_po,
            'id_pengguna' => $fieldStaff->id_pengguna,
            'nomor_surat_jalan' => $normalized['nomor_surat_jalan'],
            'tanggal_terima' => $normalized['tanggal_terima'],
            'catatan_pemeriksaan' => $normalized['catatan_pemeriksaan'],
            'status_penerimaan' => $statusPenerimaan,
        ]);

        foreach ($normalized['details'] as $detailInput) {
            $detailPenerimaan = DetailPenerimaan::create([
                'id_penerimaan' => $penerimaan->id_penerimaan,
                'id_detail_po' => $detailInput['id_detail_po'],
                'jumlah_diterima' => $detailInput['jumlah_diterima'],
                'kondisi_barang' => $detailInput['kondisi_barang'],
                'hasil_pemeriksaan' => $detailInput['hasil_pemeriksaan'],
                'catatan' => $detailInput['catatan'],
            ]);

            foreach ($detailInput['ketidaksesuaian'] as $disc) {
                Ketidaksesuaian::create([
                    'id_detail_penerimaan' => $detailPenerimaan->id_detail_penerimaan,
                    'id_pengguna' => $fieldStaff->id_pengguna,
                    'jenis_ketidaksesuaian' => $disc['jenis_ketidaksesuaian'],
                    'jumlah_bermasalah' => $disc['jumlah_bermasalah'],
                    'deskripsi' => $disc['deskripsi'],
                    'tanggal_catat' => $recordedDate,
                    'status' => Ketidaksesuaian::STATUS_BELUM_DITINDAKLANJUTI,
                ]);
            }
        }

        $lockedPo->update([
            'status_po' => PurchaseOrder::STATUS_DITERIMA,
        ]);

        return $penerimaan->load(['details.ketidaksesuaian']);
    }
}
