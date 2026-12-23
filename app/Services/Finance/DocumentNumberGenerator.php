<?php

namespace App\Services\Finance;

use App\Models\Invoice;
use App\Models\Kuitansi;
use Illuminate\Database\Eloquent\Builder;

class DocumentNumberGenerator
{
    public function nextInvoiceNumber(int $year): string
    {
        return $this->nextNumber(Invoice::query(), 'nomor_invoice', 'GFM/INV/'.$year.'/');
    }

    public function nextReceiptNumber(int $year): string
    {
        return $this->nextNumber(Kuitansi::query(), 'nomor_kuitansi', 'GFM/KWT/'.$year.'/');
    }

    /**
     * Hanya membaca kolom nomor berprefix tahun aktif tanpa batas jumlah baris
     * dan tanpa fungsi SQL khusus satu database, agar tetap akurat dan portabel
     * di MySQL maupun SQLite walaupun terdapat banyak data historis non-numerik.
     */
    private function nextNumber(Builder $query, string $column, string $prefix): string
    {
        $numbers = $query
            ->toBase()
            ->where($column, 'like', $prefix.'%')
            ->pluck($column);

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
