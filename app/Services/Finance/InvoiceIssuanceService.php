<?php

namespace App\Services\Finance;

use App\Exceptions\Finance\DocumentNumberRetryExhaustedException;
use App\Exceptions\Finance\FinanceConcurrencyException;
use App\Exceptions\Finance\InvoiceAlreadyExistsException;
use App\Models\Invoice;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Support\Money;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceIssuanceService
{
    private const MAX_NUMBER_ATTEMPTS = 5;

    private const MAX_CONFLICT_ATTEMPTS = 3;

    public function __construct(private readonly DocumentNumberGenerator $numbers)
    {
    }

    public function ensureIssuedForValidContract(Kontrak $kontrak): ?Invoice
    {
        if ($kontrak->status_kontrak !== 'valid' || $kontrak->tanggal_validasi === null) {
            return null;
        }

        $existing = Invoice::query()
            ->where('id_kontrak', $kontrak->id_kontrak)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $totalTagihan = Money::toCents(
            TransaksiPengadaan::query()
                ->whereKey($kontrak->id_transaksi)
                ->value('total_harga_jual')
        );

        if ($totalTagihan <= 0) {
            return null;
        }

        try {
            return $this->issue($kontrak);
        } catch (InvoiceAlreadyExistsException $exception) {
            return $exception->invoice;
        }
    }

    public function issue(Kontrak $kontrak): Invoice
    {
        $numberAttempts = 0;
        $conflictAttempts = 0;

        while (true) {
            try {
                return DB::transaction(fn (): Invoice => $this->createInvoice($kontrak));
            } catch (UniqueConstraintViolationException $exception) {
                if (ConcurrencyFailure::isUniqueViolationOn($exception, 'nomor_invoice')) {
                    if (++$numberAttempts >= self::MAX_NUMBER_ATTEMPTS) {
                        throw new DocumentNumberRetryExhaustedException('invoice');
                    }

                    continue;
                }

                $existing = Invoice::query()
                    ->where('id_kontrak', $kontrak->id_kontrak)
                    ->first();

                if ($existing !== null) {
                    throw new InvoiceAlreadyExistsException($existing);
                }

                throw $exception;
            } catch (QueryException|DeadlockException $exception) {
                if (! ConcurrencyFailure::isRetryable($exception)) {
                    throw $exception;
                }

                if (++$conflictAttempts >= self::MAX_CONFLICT_ATTEMPTS) {
                    throw new FinanceConcurrencyException(
                        'Invoice belum dapat diterbitkan karena kontrak sedang diproses oleh permintaan lain. Periksa daftar invoice, lalu coba lagi bila belum terbit.',
                        $exception
                    );
                }

                ConcurrencyFailure::backoff($conflictAttempts);
            }
        }
    }

    private function createInvoice(Kontrak $kontrak): Invoice
    {
        $locked = Kontrak::query()
            ->whereKey($kontrak->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status_kontrak !== 'valid') {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice hanya dapat diterbitkan untuk kontrak berstatus Valid.',
            ]);
        }

        if ($locked->tanggal_validasi === null) {
            throw ValidationException::withMessages([
                'invoice' => 'Kontrak Valid belum memiliki tanggal validasi yang konsisten.',
            ]);
        }

        $existing = Invoice::query()
            ->where('id_kontrak', $locked->id_kontrak)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            throw new InvoiceAlreadyExistsException($existing);
        }

        $totalTagihan = Money::toCents(
            TransaksiPengadaan::query()
                ->whereKey($locked->id_transaksi)
                ->value('total_harga_jual')
        );

        if ($totalTagihan <= 0) {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice tidak dapat diterbitkan karena nilai tagihan transaksi adalah Rp0.',
            ]);
        }

        $issuedAt = now('Asia/Jakarta');
        $year = (int) $issuedAt->format('Y');

        return Invoice::create([
            'id_kontrak' => $locked->id_kontrak,
            'nomor_invoice' => $this->numbers->nextInvoiceNumber($year),
            'tanggal_terbit' => $issuedAt->toDateString(),
            'total_tagihan' => Money::toDecimal($totalTagihan),
            'total_terbayar' => '0.00',
            'status_invoice' => 'belum_dibayar',
        ]);
    }
}