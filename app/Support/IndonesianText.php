<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class IndonesianText
{
    private const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const UNITS = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    public static function dayName(?CarbonInterface $date): string
    {
        return $date === null ? '-' : (self::DAYS[$date->dayOfWeek] ?? '-');
    }

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? '-';
    }

    public static function formatDate(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '-';
        }

        return $date->day.' '.self::monthName($date->month).' '.$date->year;
    }

    public static function formatRupiah(float|int|string $amount, bool $withSpace = true): string
    {
        $prefix = $withSpace ? 'Rp ' : 'Rp';

        return $prefix.number_format((float) $amount, 2, ',', '.');
    }

    public static function terbilangRupiah(float|int|string $amount): string
    {
        $cents = Money::toCents($amount);

        if ($cents <= 0) {
            return 'Nol Rupiah';
        }

        $rupiah = intdiv($cents, 100);
        $sen = $cents % 100;

        $words = trim(self::spellInteger($rupiah)).' Rupiah';

        if ($sen > 0) {
            $words .= ' '.trim(self::spellInteger($sen)).' Sen';
        }

        return preg_replace('/\s+/', ' ', $words) ?? $words;
    }

    private static function spellInteger(int $number): string
    {
        if ($number < 12) {
            return self::UNITS[$number];
        }

        if ($number < 20) {
            return self::spellInteger($number - 10).' Belas';
        }

        if ($number < 100) {
            return self::spellInteger(intdiv($number, 10)).' Puluh '.self::spellInteger($number % 10);
        }

        if ($number < 200) {
            return 'Seratus '.self::spellInteger($number - 100);
        }

        if ($number < 1000) {
            return self::spellInteger(intdiv($number, 100)).' Ratus '.self::spellInteger($number % 100);
        }

        if ($number < 2000) {
            return 'Seribu '.self::spellInteger($number - 1000);
        }

        if ($number < 1000000) {
            return self::spellInteger(intdiv($number, 1000)).' Ribu '.self::spellInteger($number % 1000);
        }

        if ($number < 1000000000) {
            return self::spellInteger(intdiv($number, 1000000)).' Juta '.self::spellInteger($number % 1000000);
        }

        if ($number < 1000000000000) {
            return self::spellInteger(intdiv($number, 1000000000)).' Miliar '.self::spellInteger($number % 1000000000);
        }

        return self::spellInteger(intdiv($number, 1000000000000)).' Triliun '.self::spellInteger($number % 1000000000000);
    }
}
