<?php

namespace Tests\Unit;

use App\Models\TransaksiPengadaan;
use App\Support\PaymentSchedule;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentScheduleTest extends TestCase
{
    #[DataProvider('halfUpCases')]
    public function test_dp_uses_half_up_rounding_to_whole_rupiah(
        int $totalCents,
        int $basisPoints,
        int $expectedDpCents,
        int $expectedSisaCents,
    ): void {
        $result = PaymentSchedule::calculate($totalCents, $basisPoints);

        $this->assertSame($expectedDpCents, $result['dpCents']);
        $this->assertSame($expectedSisaCents, $result['sisaCents']);
        $this->assertSame($totalCents, $result['dpCents'] + $result['sisaCents']);
    }

    public static function halfUpCases(): array
    {
        return [
            'below half rounds down' => [1_000_499, 5_000, 500_200, 500_299],
            'exact half rounds up' => [1_000_500, 5_000, 500_300, 500_200],
            'above half rounds up' => [1_000_501, 5_000, 500_300, 500_201],
            'minimum total with 99.99 percent' => [100, 9_999, 100, 0],
            'decimal maximum' => [999_999_999_999_999, 9_999, 999_900_000_000_000, 99_999_999_999],
        ];
    }

    public function test_negative_remainder_is_rejected_instead_of_clamped(): void
    {
        $this->expectException(DomainException::class);

        PaymentSchedule::calculate(199, 9_999);
    }

    public function test_total_below_one_rupiah_is_rejected_for_dp(): void
    {
        $this->expectException(DomainException::class);

        PaymentSchedule::calculate(99, 9_999);
    }

    public function test_percentage_is_converted_to_basis_points_without_float(): void
    {
        $this->assertSame(3_000, PaymentSchedule::basisPoints('30'));
        $this->assertSame(3_000, PaymentSchedule::basisPoints('30.00'));
        $this->assertSame(3_050, PaymentSchedule::basisPoints('30.5'));
        $this->assertSame(9_999, PaymentSchedule::basisPoints('99.99'));
    }

    #[DataProvider('invalidPercentages')]
    public function test_invalid_percentage_is_rejected(string $percentage): void
    {
        $this->expectException(DomainException::class);

        PaymentSchedule::basisPoints($percentage);
    }

    public static function invalidPercentages(): array
    {
        return [
            ['0'],
            ['0.00'],
            ['100'],
            ['100.00'],
            ['30.001'],
            ['-1'],
            ['abc'],
            ['1,5'],
        ];
    }

    public function test_lunas_scheme_does_not_use_dp_minimum_or_calculation(): void
    {
        $transaksi = new TransaksiPengadaan([
            'skema_pembayaran' => 'lunas',
            'total_harga_jual' => '0.01',
        ]);

        $this->assertNull(PaymentSchedule::forTransaction($transaksi));
    }

    public function test_dp_scheme_with_zero_total_waits_for_detail_prices(): void
    {
        $transaksi = new TransaksiPengadaan([
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'total_harga_jual' => '0.00',
        ]);

        $this->assertNull(PaymentSchedule::forTransaction($transaksi));
    }

    public function test_contract_submission_requires_a_complete_and_safe_schedule(): void
    {
        $transaksi = new TransaksiPengadaan([
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '99.99',
            'tanggal_jatuh_tempo_dp' => '2026-12-01',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-10',
            'total_harga_jual' => '1.99',
        ]);

        $this->expectException(DomainException::class);

        PaymentSchedule::assertReadyForContract($transaksi);
    }

    public function test_dp_contract_with_zero_total_is_rejected(): void
    {
        $transaksi = new TransaksiPengadaan([
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'total_harga_jual' => '0.00',
        ]);

        $this->expectException(DomainException::class);

        PaymentSchedule::assertReadyForContract($transaksi);
    }

    public function test_lunas_contract_requires_no_dp_fields(): void
    {
        $transaksi = new TransaksiPengadaan([
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-10',
            'total_harga_jual' => '0.01',
        ]);

        $this->expectNotToPerformAssertions();

        PaymentSchedule::assertReadyForContract($transaksi);
    }
}
