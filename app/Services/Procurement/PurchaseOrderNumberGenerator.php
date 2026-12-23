<?php

namespace App\Services\Procurement;

use App\Exceptions\Procurement\PurchaseOrderConcurrencyException;
use App\Models\PurchaseOrder;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

class PurchaseOrderNumberGenerator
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
            'gfm_sip:po:%s:%04d',
            substr(hash('sha256', $connection->getDatabaseName()), 0, 16),
            $year,
        );
        $pdo = $connection->getPdo();

        try {
            $statement = $pdo->prepare('SELECT GET_LOCK(?, ?)');
            $statement->execute([$lockName, self::LOCK_TIMEOUT_SECONDS]);
            $acquired = $statement->fetchColumn();
        } catch (Throwable $exception) {
            throw new PurchaseOrderConcurrencyException(
                'Lock penomoran Purchase Order tidak dapat diperoleh. Silakan coba lagi.',
                $exception,
            );
        }

        if ((int) $acquired !== 1) {
            throw new PurchaseOrderConcurrencyException(
                'Nomor Purchase Order sedang diproses oleh pengguna lain. Silakan coba lagi.'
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
        $prefix = sprintf('GFM/PO/%04d/', $year);

        $numbers = PurchaseOrder::query()
            ->toBase()
            ->where('nomor_po', 'like', $prefix.'%')
            ->pluck('nomor_po');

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
