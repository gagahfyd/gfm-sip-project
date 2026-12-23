<?php

namespace App\Services\Finance;

use App\Exceptions\Finance\DocumentNumberRetryExhaustedException;
use App\Exceptions\Finance\FinanceConcurrencyException;
use App\Exceptions\Finance\PaymentProofStorageException;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\Procurement\TransactionLifecycleService;
use App\Support\Money;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentService
{
    private const MAX_NUMBER_ATTEMPTS = 5;

    private const MAX_CONFLICT_ATTEMPTS = 3;

    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly PaymentTokenService $tokens,
        private readonly PaymentProofStorage $proofStorage
    ) {
    }

    public function record(
        Invoice $invoice,
        array $data,
        User $user,
        string $token,
        UploadedFile $proof
    ): Pembayaran {
        $this->tokens->claim($invoice, $user, $token);

        $amount = Money::toCents($data['jumlah_pembayaran']);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'jumlah_pembayaran' => 'Jumlah pembayaran harus lebih besar dari 0.',
            ]);
        }

        $paymentDate = Carbon::parse((string) $data['tanggal_pembayaran'])->toDateString();
        $storedPath = $this->proofStorage->store($proof);

        try {
            $payment = $this->persistPayment($invoice, $data, $amount, $paymentDate, $storedPath);
        } catch (Throwable $exception) {
            $this->proofStorage->deleteQuietly($storedPath, [
                'reason' => 'payment_record_failed',
                'id_invoice' => $invoice->id_invoice,
            ]);

            throw $exception;
        }

        $transaksiId = (int) $invoice->kontrak()->value('id_transaksi');

        if ($transaksiId > 0) {
            app(TransactionLifecycleService::class)->syncById($transaksiId);
        }

        return $payment;
    }

    private function persistPayment(
        Invoice $invoice,
        array $data,
        int $amount,
        string $paymentDate,
        string $storedPath
    ): Pembayaran {
        $numberAttempts = 0;
        $conflictAttempts = 0;

        while (true) {
            try {
                return DB::transaction(fn (): Pembayaran => $this->createPayment(
                    $invoice,
                    $data,
                    $amount,
                    $paymentDate,
                    $storedPath
                ));
            } catch (UniqueConstraintViolationException $exception) {
                if (! ConcurrencyFailure::isUniqueViolationOn($exception, 'nomor_kuitansi')) {
                    throw $exception;
                }

                if (++$numberAttempts >= self::MAX_NUMBER_ATTEMPTS) {
                    throw new DocumentNumberRetryExhaustedException('kuitansi');
                }
            } catch (QueryException|DeadlockException $exception) {
                if (! ConcurrencyFailure::isRetryable($exception)) {
                    throw $exception;
                }

                if (++$conflictAttempts >= self::MAX_CONFLICT_ATTEMPTS) {
                    throw new FinanceConcurrencyException(
                        'Pembayaran belum tersimpan karena invoice sedang diproses oleh permintaan lain. Periksa riwayat pembayaran, lalu muat ulang formulir pembayaran.',
                        $exception
                    );
                }

                ConcurrencyFailure::backoff($conflictAttempts);
            }
        }
    }

    public function replaceProof(Pembayaran $pembayaran, UploadedFile $proof): Pembayaran
    {
        $newPath = $this->proofStorage->store($proof);
        $oldPath = null;

        try {
            $updated = DB::transaction(function () use ($pembayaran, $newPath, &$oldPath): Pembayaran {
                $locked = Pembayaran::query()
                    ->whereKey($pembayaran->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldPath = $locked->file_bukti_pembayaran;

                $locked->update([
                    'file_bukti_pembayaran' => $newPath,
                ]);

                return $locked;
            }, 3);
        } catch (Throwable $exception) {
            $this->proofStorage->deleteQuietly($newPath, [
                'reason' => 'proof_replace_db_failed',
                'id_pembayaran' => $pembayaran->id_pembayaran,
            ]);

            if ($exception instanceof DeadlockException || ($exception instanceof QueryException && ConcurrencyFailure::isRetryable($exception))) {
                throw new PaymentProofStorageException(
                    'Bukti pembayaran sedang diproses oleh permintaan lain. Silakan coba lagi.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
            $this->proofStorage->deleteQuietly($oldPath, [
                'reason' => 'replaced_payment_proof',
                'id_pembayaran' => $updated->id_pembayaran,
            ]);
        }

        return $updated;
    }

    private function createPayment(
        Invoice $invoice,
        array $data,
        int $amount,
        string $paymentDate,
        string $storedPath
    ): Pembayaran {
        $locked = Invoice::query()
            ->whereKey($invoice->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $totalTagihan = Money::toCents($locked->total_tagihan);

        if ($totalTagihan <= 0) {
            throw ValidationException::withMessages([
                'jumlah_pembayaran' => 'Invoice tidak memiliki nilai tagihan yang dapat dibayar.',
            ]);
        }

        $paidBefore = $this->paidAmount($locked->id_invoice);

        if ($paidBefore > $totalTagihan) {
            throw ValidationException::withMessages([
                'jumlah_pembayaran' => 'Data pembayaran invoice tidak konsisten. Hubungi administrator.',
            ]);
        }

        if ($paidBefore + $amount > $totalTagihan) {
            throw ValidationException::withMessages([
                'jumlah_pembayaran' => 'Jumlah pembayaran melebihi sisa tagihan invoice.',
            ]);
        }

        $receiptCreatedAt = now('Asia/Jakarta');

        $payment = Pembayaran::create([
            'id_invoice' => $locked->id_invoice,
            'tanggal_pembayaran' => $paymentDate,
            'jumlah_pembayaran' => Money::toDecimal($amount),
            'metode_pembayaran' => $data['metode_pembayaran'],
            'keterangan' => $data['keterangan'] ?? null,
            'file_bukti_pembayaran' => $storedPath,
        ]);

        Kuitansi::create([
            'id_pembayaran' => $payment->id_pembayaran,
            'nomor_kuitansi' => $this->numbers->nextReceiptNumber((int) $receiptCreatedAt->format('Y')),
            'tanggal_terbit' => $receiptCreatedAt->toDateString(),
            'jumlah_pembayaran' => Money::toDecimal($amount),
        ]);

        $paidAfter = $this->paidAmount($locked->id_invoice);

        if ($paidAfter > $totalTagihan) {
            throw ValidationException::withMessages([
                'jumlah_pembayaran' => 'Data pembayaran invoice tidak konsisten. Hubungi administrator.',
            ]);
        }

        $status = match (true) {
            $paidAfter === 0 => 'belum_dibayar',
            $paidAfter < $totalTagihan => 'dibayar_sebagian',
            $paidAfter === $totalTagihan => 'lunas',
        };

        $locked->update([
            'total_terbayar' => Money::toDecimal($paidAfter),
            'status_invoice' => $status,
        ]);

        return $payment->load('kuitansi');
    }

    private function paidAmount(int $invoiceId): int
    {
        return Pembayaran::query()
            ->where('id_invoice', $invoiceId)
            ->pluck('jumlah_pembayaran')
            ->sum(fn ($amount): int => Money::toCents($amount));
    }

}