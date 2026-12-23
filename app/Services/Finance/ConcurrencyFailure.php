<?php

namespace App\Services\Finance;

use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

final class ConcurrencyFailure
{
    /**
     * Deadlock (1213 / SQLSTATE 40001) dan lock wait timeout (1205) aman diulang
     * karena transaksi sudah di-rollback dan belum ada data yang commit.
     */
    public static function isRetryable(Throwable $exception): bool
    {
        if ($exception instanceof DeadlockException) {
            return true;
        }

        if (! $exception instanceof QueryException || $exception instanceof UniqueConstraintViolationException) {
            return false;
        }

        $driverCode = $exception->errorInfo[1] ?? null;
        $sqlState = $exception->errorInfo[0] ?? $exception->getCode();

        if (in_array($driverCode, [1205, 1213, '1205', '1213'], true)
            || in_array($sqlState, [40001, '40001'], true)) {
            return true;
        }

        $message = strtolower((string) ($exception->getPrevious()?->getMessage() ?? $exception->getMessage()));

        return str_contains($message, 'deadlock') || str_contains($message, 'lock wait timeout');
    }

    /**
     * Memeriksa kolom pada pesan driver saja, bukan pesan Laravel yang memuat SQL lengkap.
     */
    public static function isUniqueViolationOn(UniqueConstraintViolationException $exception, string $column): bool
    {
        $message = $exception->getPrevious()?->getMessage() ?? ($exception->errorInfo[2] ?? '');

        return str_contains(strtolower((string) $message), strtolower($column));
    }

    public static function backoff(int $attempt): void
    {
        usleep(random_int(20_000, 80_000) * $attempt);
    }
}
