<?php

namespace App\Services\Workforce;

use App\Exceptions\Workforce\PksConcurrencyException;
use App\Models\Pks;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

class PksNumberGenerator
{
    private const LOCK_TIMEOUT_SECONDS = 10;

    /**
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
            'gfm_sip:pks:%s:%04d',
            substr(hash('sha256', $connection->getDatabaseName()), 0, 16),
            $year,
        );
        $pdo = $connection->getPdo();

        try {
            $statement = $pdo->prepare('SELECT GET_LOCK(?, ?)');
            $statement->execute([$lockName, self::LOCK_TIMEOUT_SECONDS]);
            $acquired = $statement->fetchColumn();
        } catch (Throwable $exception) {
            throw new PksConcurrencyException(
                'Lock penomoran PKS tidak dapat diperoleh. Silakan coba lagi.',
                $exception,
            );
        }

        if ((int) $acquired !== 1) {
            throw new PksConcurrencyException(
                'Nomor PKS sedang diproses oleh pengguna lain. Silakan coba lagi.'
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
                report($exception);
            }
        }
    }

    public function next(int $year): string
    {
        $prefix = sprintf('GFM/PKS/%04d/', $year);

        $numbers = Pks::query()
            ->toBase()
            ->where('nomor_pks', 'like', $prefix.'%')
            ->pluck('nomor_pks');

        $highest = 0;

        foreach ($numbers as $number) {
            $number = (string) $number;

            if (! str_starts_with($number, $prefix)) {
                continue;
            }

            $suffix = substr($number, strlen($prefix));

            if ($suffix !== '' && ctype_digit($suffix)) {
                $highest = max($highest, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }
}
