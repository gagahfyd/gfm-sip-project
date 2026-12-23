<?php

namespace App\Services\Procurement;

use App\Exceptions\TransactionNumberLockException;
use App\Models\TransaksiPengadaan;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionNumberGenerator
{
    // Long enough for a normal insert queue, short enough to avoid pinning a worker indefinitely.
    private const LOCK_TIMEOUT_SECONDS = 10;

    /**
     * Hold a MySQL advisory lock for one database and fiscal year while allocating and inserting.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withYearLock(int $year, Closure $callback): mixed
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'mysql') {
            return $callback();
        }

        $lockName = sprintf(
            'gfm_sip:trx:%s:%04d',
            substr(hash('sha256', $connection->getDatabaseName()), 0, 16),
            $year,
        );
        $pdo = $connection->getPdo();

        try {
            $statement = $pdo->prepare('SELECT GET_LOCK(?, ?)');
            $statement->execute([$lockName, self::LOCK_TIMEOUT_SECONDS]);
            $acquired = $statement->fetchColumn();
        } catch (Throwable $exception) {
            throw new TransactionNumberLockException(
                'Lock penomoran transaksi tidak dapat diperoleh. Silakan coba lagi.',
                previous: $exception,
            );
        }

        if ((int) $acquired !== 1) {
            throw new TransactionNumberLockException(
                'Nomor transaksi sedang diproses oleh pengguna lain. Silakan coba lagi.'
            );
        }

        try {
            return $callback();
        } finally {
            try {
                $statement = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $statement->execute([$lockName]);
                $statement->fetchColumn();
            } catch (Throwable $exception) {
                // A dropped MySQL connection releases its advisory locks.
                report($exception);
            }
        }
    }

    public function next(int $year): string
    {
        $start = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $end = $start->addYear();
        $prefix = sprintf('GFM/TRX/%04d/', $year);
        $pattern = '/^'.preg_quote($prefix, '/').'(\d{3,})$/';

        $numbers = TransaksiPengadaan::query()
            ->whereNotNull('created_at')
            ->where('created_at', '>=', $start->format('Y-m-d H:i:s'))
            ->where('created_at', '<', $end->format('Y-m-d H:i:s'))
            ->pluck('nomor_transaksi');

        $highest = 0;

        foreach ($numbers as $number) {
            if (! is_string($number) || ! preg_match($pattern, $number, $matches)) {
                continue;
            }

            $highest = max($highest, (int) $matches[1]);
        }

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }
}
