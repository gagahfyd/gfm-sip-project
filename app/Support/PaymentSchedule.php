<?php

namespace App\Support;

use App\Models\TransaksiPengadaan;
use DomainException;

final class PaymentSchedule
{
    public const MIN_DP_TOTAL_CENTS = 100;

    public const MAX_TOTAL_CENTS = 999_999_999_999_999;

    public const DEFAULT_PERCENTAGE = '30.00';

    /**
     * Calculate the DP and the remaining balance from a DECIMAL(15,2) total.
     *
     * The total is split into whole rupiah and cents before multiplication so
     * the intermediate integer values stay within the 64-bit PHP limit.
     *
     * @return array{basisPoints:int,dpCents:int,sisaCents:int}
     */
    public static function calculate(int $totalCents, int $basisPoints): array
    {
        if ($totalCents < self::MIN_DP_TOTAL_CENTS) {
            throw new DomainException('Total transaksi untuk DP minimal Rp1,00.');
        }

        if ($totalCents > self::MAX_TOTAL_CENTS) {
            throw new DomainException('Total transaksi melebihi batas nilai yang didukung.');
        }

        if ($basisPoints <= 0 || $basisPoints >= 10_000) {
            throw new DomainException('Persentase DP harus lebih besar dari 0% dan kurang dari 100%.');
        }

        $q = intdiv($totalCents, 1_000_000);
        $r = $totalCents % 1_000_000;

        $dpRupiah = ($q * $basisPoints)
            + intdiv(($r * $basisPoints) + 500_000, 1_000_000);

        $dpCents = $dpRupiah * 100;
        $sisaCents = $totalCents - $dpCents;

        if ($sisaCents < 0) {
            throw new DomainException('Nominal DP melebihi total transaksi setelah pembulatan.');
        }

        return [
            'basisPoints' => $basisPoints,
            'dpCents' => $dpCents,
            'sisaCents' => $sisaCents,
        ];
    }

    public static function basisPoints(string $percentage): int
    {
        $value = trim($percentage);

        if (! preg_match('/^(\d{1,2})(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw new DomainException('Persentase DP harus berupa angka dengan maksimal dua desimal.');
        }

        $fraction = str_pad($matches[2] ?? '', 2, '0');
        $basisPoints = ((int) $matches[1] * 100) + (int) $fraction;

        if ($basisPoints <= 0 || $basisPoints >= 10_000) {
            throw new DomainException('Persentase DP harus lebih besar dari 0% dan kurang dari 100%.');
        }

        return $basisPoints;
    }

    /**
     * @return array{basisPoints:int,dpCents:int,sisaCents:int}|null
     */
    public static function forTransaction(TransaksiPengadaan $transaksi): ?array
    {
        if ($transaksi->skema_pembayaran !== 'dp_lunas') {
            return null;
        }

        if ($transaksi->persentase_dp === null || $transaksi->persentase_dp === '') {
            throw new DomainException('Persentase DP belum diisi.');
        }

        $totalCents = Money::toCents($transaksi->total_harga_jual);

        if ($totalCents === 0) {
            return null;
        }

        return self::calculate($totalCents, self::basisPoints((string) $transaksi->persentase_dp));
    }

    public static function assertReadyForContract(TransaksiPengadaan $transaksi): void
    {
        if (! in_array($transaksi->skema_pembayaran, ['lunas', 'dp_lunas'], true)) {
            throw new DomainException('Skema pembayaran transaksi belum diisi.');
        }

        if ($transaksi->tanggal_jatuh_tempo_pelunasan === null) {
            throw new DomainException('Tanggal jatuh tempo pelunasan wajib diisi.');
        }

        if ($transaksi->skema_pembayaran === 'lunas') {
            if ($transaksi->persentase_dp !== null || $transaksi->tanggal_jatuh_tempo_dp !== null) {
                throw new DomainException('Transaksi lunas tidak boleh memiliki data DP.');
            }

            return;
        }

        if ($transaksi->persentase_dp === null || $transaksi->tanggal_jatuh_tempo_dp === null) {
            throw new DomainException('Persentase dan tanggal jatuh tempo DP wajib diisi.');
        }

        if ($transaksi->tanggal_jatuh_tempo_dp->gte($transaksi->tanggal_jatuh_tempo_pelunasan)) {
            throw new DomainException('Tanggal jatuh tempo DP harus lebih awal daripada pelunasan.');
        }

        self::calculate(
            Money::toCents($transaksi->total_harga_jual),
            self::basisPoints((string) $transaksi->persentase_dp),
        );
    }
}
