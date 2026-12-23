<?php

namespace App\Services\Procurement;

use App\Exceptions\Procurement\PurchaseOrderConcurrencyException;
use App\Exceptions\Procurement\PurchaseOrderNumberRetryExhaustedException;
use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Finance\ConcurrencyFailure;
use App\Support\Money;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    private const MAX_NUMBER_ATTEMPTS = 5;

    private const MAX_CONFLICT_ATTEMPTS = 3;

    public function __construct(private readonly PurchaseOrderNumberGenerator $numbers)
    {
    }

    /**
     * @param  array<int, array{id_detail_pengadaan:int|string, jumlah_pesan:int|string}>  $items
     */
    public function create(
        TransaksiPengadaan $transaksi,
        User $admin,
        array $items,
        ?int $requestedVendorId = null
    ): PurchaseOrder {
        $normalizedItems = $this->normalizeItems($items);
        $numberAttempts = 0;
        $conflictAttempts = 0;

        while (true) {
            $issuedAt = now('Asia/Jakarta')->toImmutable();
            $year = (int) $issuedAt->format('Y');

            try {
                $po = $this->numbers->withYearLock(
                    $year,
                    fn (): PurchaseOrder => DB::transaction(fn (): PurchaseOrder => $this->createInTransaction(
                        $transaksi,
                        $admin,
                        $normalizedItems,
                        $requestedVendorId,
                        $issuedAt->toDateString(),
                        $year
                    ))
                );

                app(TransactionLifecycleService::class)->syncById((int) $po->id_transaksi);

                return $po;
            } catch (UniqueConstraintViolationException $exception) {
                if (! ConcurrencyFailure::isUniqueViolationOn($exception, 'nomor_po')) {
                    throw $exception;
                }

                if (++$numberAttempts >= self::MAX_NUMBER_ATTEMPTS) {
                    throw new PurchaseOrderNumberRetryExhaustedException;
                }
            } catch (QueryException|DeadlockException $exception) {
                if (! ConcurrencyFailure::isRetryable($exception)) {
                    throw $exception;
                }

                if (++$conflictAttempts >= self::MAX_CONFLICT_ATTEMPTS) {
                    throw new PurchaseOrderConcurrencyException(
                        'Purchase Order belum dapat diterbitkan karena data sedang diproses oleh permintaan lain. Periksa data terbaru lalu coba lagi.',
                        $exception
                    );
                }

                ConcurrencyFailure::backoff($conflictAttempts);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{index:int, id_detail_pengadaan:int, jumlah_pesan:int}>
     */
    private function normalizeItems(array $items): array
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu detail barang harus dipilih untuk membuat Purchase Order.',
            ]);
        }

        $normalized = [];
        $seenDetailIds = [];

        foreach (array_values($items) as $index => $item) {
            $detailId = isset($item['id_detail_pengadaan']) ? (int) $item['id_detail_pengadaan'] : 0;
            $qty = isset($item['jumlah_pesan']) ? (int) $item['jumlah_pesan'] : 0;

            if ($detailId <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => 'Detail pengadaan tidak valid.',
                ]);
            }

            if (isset($seenDetailIds[$detailId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => 'Detail pengadaan tidak boleh diduplikasi dalam satu Purchase Order.',
                ]);
            }

            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah_pesan" => 'Jumlah pesan harus lebih besar dari 0.',
                ]);
            }

            $seenDetailIds[$detailId] = true;
            $normalized[] = [
                'index' => $index,
                'id_detail_pengadaan' => $detailId,
                'jumlah_pesan' => $qty,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array{index:int, id_detail_pengadaan:int, jumlah_pesan:int}>  $items
     */
    private function createInTransaction(
        TransaksiPengadaan $transaksi,
        User $admin,
        array $items,
        ?int $requestedVendorId,
        string $tanggalPo,
        int $year
    ): PurchaseOrder {
        $lockedTransaksi = TransaksiPengadaan::query()
            ->whereKey($transaksi->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedTransaksi->jenis_pengadaan !== 'barang') {
            throw ValidationException::withMessages([
                'purchase_order' => 'Purchase Order hanya dapat diterbitkan untuk transaksi pengadaan barang.',
            ]);
        }

        $kontrak = Kontrak::query()
            ->where('id_transaksi', $lockedTransaksi->id_transaksi)
            ->lockForUpdate()
            ->first();

        if ($kontrak === null || $kontrak->status_kontrak !== 'valid' || $kontrak->tanggal_validasi === null) {
            throw ValidationException::withMessages([
                'purchase_order' => 'Purchase Order hanya dapat diterbitkan setelah kontrak berstatus Valid.',
            ]);
        }

        $detailIds = array_column($items, 'id_detail_pengadaan');
        sort($detailIds);

        $lockedDetails = DetailPengadaan::query()
            ->whereIn('id_detail_pengadaan', $detailIds)
            ->orderBy('id_detail_pengadaan')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_detail_pengadaan');

        $resolvedVendorId = null;
        $preparedLines = [];

        foreach ($items as $item) {
            $index = $item['index'];
            $detailId = $item['id_detail_pengadaan'];
            $requestedQty = $item['jumlah_pesan'];

            /** @var DetailPengadaan|null $detail */
            $detail = $lockedDetails->get($detailId);

            if ($detail === null || (int) $detail->id_transaksi !== (int) $lockedTransaksi->id_transaksi) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => 'Detail pengadaan tidak ditemukan pada transaksi ini.',
                ]);
            }

            $selectedOffers = PenawaranVendor::query()
                ->where('id_detail_pengadaan', $detail->id_detail_pengadaan)
                ->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)
                ->lockForUpdate()
                ->get();

            if ($selectedOffers->count() !== 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => "Detail {$detail->nama_kebutuhan} belum memiliki tepat satu penawaran vendor terpilih.",
                ]);
            }

            /** @var PenawaranVendor $selectedOffer */
            $selectedOffer = $selectedOffers->first();
            $offerVendorId = (int) $selectedOffer->id_vendor;

            if ($requestedVendorId !== null && $requestedVendorId !== $offerVendorId) {
                throw ValidationException::withMessages([
                    'id_vendor' => "Vendor yang dipilih bukan vendor terpilih untuk {$detail->nama_kebutuhan}.",
                ]);
            }

            if ($resolvedVendorId === null) {
                $resolvedVendorId = $offerVendorId;
            } elseif ($resolvedVendorId !== $offerVendorId) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => 'Satu Purchase Order hanya boleh memuat barang dari satu vendor terpilih yang sama.',
                ]);
            }

            $offerPriceCents = Money::toCents($selectedOffer->harga_penawaran);
            $detailPriceCents = Money::toCents($detail->harga_beli);

            if ($offerPriceCents <= 0 || $offerPriceCents !== $detailPriceCents) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_detail_pengadaan" => "Harga beli pada detail {$detail->nama_kebutuhan} tidak konsisten dengan penawaran vendor terpilih.",
                ]);
            }

            $orderedBefore = (int) DetailPurchaseOrder::query()
                ->where('id_detail_pengadaan', $detail->id_detail_pengadaan)
                ->sum('jumlah_pesan');

            $remainingQty = (int) $detail->jumlah - $orderedBefore;

            if ($requestedQty > $remainingQty) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah_pesan" => "Jumlah pesan untuk {$detail->nama_kebutuhan} melebihi sisa kebutuhan ({$remainingQty} {$detail->satuan}).",
                ]);
            }

            $preparedLines[] = [
                'index' => $index,
                'detail' => $detail,
                'jumlah_pesan' => $requestedQty,
                'harga_beli' => Money::toDecimal($offerPriceCents),
            ];
        }

        $purchaseOrder = PurchaseOrder::create([
            'id_transaksi' => $lockedTransaksi->id_transaksi,
            'id_vendor' => $resolvedVendorId,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => $this->numbers->next($year),
            'tanggal_po' => $tanggalPo,
            'status_po' => PurchaseOrder::STATUS_DITERBITKAN,
        ]);

        foreach ($preparedLines as $line) {
            /** @var DetailPengadaan $detail */
            $detail = $line['detail'];

            DetailPurchaseOrder::create([
                'id_po' => $purchaseOrder->id_po,
                'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                'nama_barang' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah_pesan' => $line['jumlah_pesan'],
                'satuan' => $detail->satuan,
                'harga_beli' => $line['harga_beli'],
            ]);

            $orderedAfter = (int) DetailPurchaseOrder::query()
                ->where('id_detail_pengadaan', $detail->id_detail_pengadaan)
                ->sum('jumlah_pesan');

            if ($orderedAfter > (int) $detail->jumlah) {
                throw ValidationException::withMessages([
                    "items.{$line['index']}.jumlah_pesan" => "Jumlah pesan untuk {$detail->nama_kebutuhan} melebihi batas kebutuhan.",
                ]);
            }
        }

        return $purchaseOrder->load(['transaksi', 'vendor', 'admin', 'details']);
    }
}
