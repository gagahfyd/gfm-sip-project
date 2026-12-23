<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Exceptions\Finance\FinanceConcurrencyException;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Services\Finance\ConcurrencyFailure;
use App\Services\Finance\DocumentNumberGenerator;
use App\Services\Finance\InvoiceIssuanceService;
use App\Services\Finance\PaymentService;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class FinanceConcurrencyHardeningTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Invoice::flushEventListeners();
        Pembayaran::flushEventListeners();
        Kuitansi::flushEventListeners();
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function mysqlFailure(int $driverCode, string $sqlState, string $detail): QueryException
    {
        $pdo = new PDOException("SQLSTATE[{$sqlState}]: General error: {$driverCode} {$detail}", $driverCode);
        $pdo->errorInfo = [$sqlState, $driverCode, $detail];

        return new QueryException('mysql', 'insert into `invoice` (`nomor_invoice`) values (?)', [], $pdo);
    }

    private function lockTimeout(): QueryException
    {
        return $this->mysqlFailure(1205, 'HY000', 'Lock wait timeout exceeded; try restarting transaction');
    }

    private function deadlockError(): DeadlockException
    {
        return new DeadlockException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction');
    }

    private function uniqueViolation(string $driverMessage): UniqueConstraintViolationException
    {
        $pdo = new PDOException($driverMessage, 23000);
        $pdo->errorInfo = ['23000', 1062, $driverMessage];

        return new UniqueConstraintViolationException(
            'mysql',
            'insert into `invoice` (`id_kontrak`, `nomor_invoice`) values (?, ?)',
            [],
            $pdo
        );
    }

    public function test_concurrency_failure_classifies_deadlock_lock_timeout_and_serialization_errors(): void
    {
        $this->assertTrue(ConcurrencyFailure::isRetryable($this->deadlockError()));
        $this->assertTrue(ConcurrencyFailure::isRetryable($this->lockTimeout()));
        $this->assertTrue(ConcurrencyFailure::isRetryable(
            $this->mysqlFailure(1213, '40001', 'Deadlock found when trying to get lock; try restarting transaction')
        ));
        $this->assertTrue(ConcurrencyFailure::isRetryable(
            $this->mysqlFailure(0, '40001', 'Serialization failure')
        ));
    }

    public function test_concurrency_failure_does_not_classify_other_errors_as_retryable(): void
    {
        $this->assertFalse(ConcurrencyFailure::isRetryable(
            $this->mysqlFailure(1064, '42000', 'You have an error in your SQL syntax')
        ));
        $this->assertFalse(ConcurrencyFailure::isRetryable(
            $this->uniqueViolation("Duplicate entry 'x' for key 'invoice.invoice_nomor_invoice_unique'")
        ));
        $this->assertFalse(ConcurrencyFailure::isRetryable(new \RuntimeException('deadlock')));
    }

    public function test_unique_violation_is_matched_on_driver_message_not_on_sql_text(): void
    {
        $contractDuplicate = $this->uniqueViolation("Duplicate entry '7' for key 'invoice.invoice_id_kontrak_unique'");
        $numberDuplicate = $this->uniqueViolation("Duplicate entry 'GFM/INV/2026/001' for key 'invoice.invoice_nomor_invoice_unique'");

        $this->assertStringContainsString('nomor_invoice', $contractDuplicate->getMessage());
        $this->assertFalse(ConcurrencyFailure::isUniqueViolationOn($contractDuplicate, 'nomor_invoice'));
        $this->assertTrue(ConcurrencyFailure::isUniqueViolationOn($numberDuplicate, 'nomor_invoice'));
    }

    public function test_invoice_issuance_retries_once_after_deadlock_and_creates_exactly_one_invoice(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $calls = 0;

        Invoice::creating(function () use (&$calls): void {
            $calls++;

            if ($calls === 1) {
                throw $this->deadlockError();
            }
        });

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertSessionHas('success');

        $invoice = Invoice::query()->sole();

        $this->assertSame(2, $calls);
        $this->assertSame($kontrak->id_kontrak, $invoice->id_kontrak);
        $this->assertSame('GFM/INV/2026/001', $invoice->nomor_invoice);
        $this->assertSame('1100000.00', $invoice->total_tagihan);
        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);
    }

    public function test_invoice_issuance_stops_after_three_lock_timeouts_with_safe_message(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $calls = 0;

        Invoice::creating(function () use (&$calls): void {
            $calls++;

            throw $this->lockTimeout();
        });

        $response = $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak));

        $response->assertRedirect(route('administrasi.kontrak.show', $kontrak));
        $response->assertSessionHas('error');

        $message = (string) session('error');

        $this->assertSame(3, $calls);
        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('insert into', strtolower($message));
        $this->assertStringNotContainsString('1205', $message);
        $this->assertDatabaseCount('invoice', 0);
        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);
    }

    public function test_invoice_issuance_does_not_retry_or_hide_non_concurrency_query_errors(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $calls = 0;

        Invoice::creating(function () use (&$calls): void {
            $calls++;

            throw $this->mysqlFailure(1064, '42000', 'You have an error in your SQL syntax');
        });

        try {
            app(InvoiceIssuanceService::class)->issue($kontrak);
            $this->fail('Kesalahan query non-concurrency harus diteruskan.');
        } catch (QueryException $exception) {
            $this->assertNotInstanceOf(FinanceConcurrencyException::class, $exception);
        }

        $this->assertSame(1, $calls);
        $this->assertDatabaseCount('invoice', 0);
    }

    public function test_invoice_issuance_for_existing_invoice_redirects_without_creating_duplicate(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);

        $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak))->assertSessionHas('success');
        $invoice = Invoice::query()->sole();

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('error', 'Kontrak ini sudah memiliki invoice.');

        $this->assertDatabaseCount('invoice', 1);
    }

    public function test_payment_retries_once_after_deadlock_without_duplicate_payment_receipt_or_file(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);
        $calls = 0;

        Pembayaran::creating(function () use (&$calls): void {
            $calls++;

            if ($calls === 1) {
                throw $this->deadlockError();
            }
        });

        $this->submitPayment($admin, $invoice, $token, ['jumlah_pembayaran' => '400000.00'])
            ->assertSessionHas('success');

        $this->assertSame(2, $calls);
        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertDatabaseCount('kuitansi', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertSame(
            Pembayaran::query()->sole()->file_bukti_pembayaran,
            Storage::disk('local')->allFiles()[0]
        );
        $this->assertSame('400000.00', $invoice->refresh()->total_terbayar);
        $this->assertSame('dibayar_sebagian', $invoice->status_invoice);
    }

    public function test_payment_stops_after_three_lock_timeouts_and_cleans_proof_with_safe_message(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);
        $calls = 0;

        Pembayaran::creating(function () use (&$calls): void {
            $calls++;

            throw $this->lockTimeout();
        });

        $response = $this->submitPayment($admin, $invoice, $token);

        $response->assertRedirect(route('keuangan.invoice.show', $invoice));
        $response->assertSessionHas('error');

        $message = (string) session('error');

        $this->assertSame(3, $calls);
        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('insert into', strtolower($message));
        $this->assertStringNotContainsString('1205', $message);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('kuitansi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('0.00', $invoice->refresh()->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
    }

    public function test_payment_does_not_retry_non_concurrency_query_errors_and_cleans_proof(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);
        $calls = 0;

        Pembayaran::creating(function () use (&$calls): void {
            $calls++;

            throw $this->mysqlFailure(1064, '42000', 'You have an error in your SQL syntax');
        });

        try {
            app(PaymentService::class)->record($invoice, [
                'tanggal_pembayaran' => '2026-12-05',
                'jumlah_pembayaran' => '100000.00',
                'metode_pembayaran' => 'cash',
                'keterangan' => null,
            ], $admin, $token, $this->fakePaymentProof());

            $this->fail('Kesalahan query non-concurrency harus diteruskan.');
        } catch (QueryException $exception) {
            $this->assertNotInstanceOf(FinanceConcurrencyException::class, $exception);
        }

        $this->assertSame(1, $calls);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_second_payment_from_stale_form_cannot_overpay_invoice(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('10000000.00', [], $admin));

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '4000000.00',
        ])->assertSessionHas('success');

        $tokenA = $this->paymentToken($admin, $invoice);
        $tokenB = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $tokenA, ['jumlah_pembayaran' => '4000000.00'])
            ->assertSessionHas('success');

        $this->submitPayment($admin, $invoice, $tokenB, ['jumlah_pembayaran' => '4000000.00'])
            ->assertRedirect(route('keuangan.pembayaran.create', $invoice))
            ->assertSessionHasErrors(['jumlah_pembayaran' => 'Jumlah pembayaran melebihi sisa tagihan invoice.']);

        $invoice->refresh();

        $this->assertSame('8000000.00', $invoice->total_terbayar);
        $this->assertSame('dibayar_sebagian', $invoice->status_invoice);
        $this->assertSame('8000000.00', number_format((float) Pembayaran::query()->sum('jumlah_pembayaran'), 2, '.', ''));
        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertDatabaseCount('kuitansi', 2);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_receipt_numbers_stay_unique_for_payments_on_different_invoices(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $second = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));

        $this->submitPayment($admin, $first, $this->paymentToken($admin, $first), ['jumlah_pembayaran' => '100000.00'])
            ->assertSessionHas('success');
        $this->submitPayment($admin, $second, $this->paymentToken($admin, $second), ['jumlah_pembayaran' => '100000.00'])
            ->assertSessionHas('success');

        $numbers = Kuitansi::query()->orderBy('id_kuitansi')->pluck('nomor_kuitansi')->all();

        $this->assertSame(['GFM/KWT/2026/001', 'GFM/KWT/2026/002'], $numbers);
        $this->assertCount(count(array_unique($numbers)), $numbers);
    }

    public function test_invoice_number_generator_uses_only_numbers_with_current_year_prefix(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['GFM/INV/2025/007', 'GFM/INV/2026/002', 'GFM/INV/2026/010', 'GFM/INV/2027/050'] as $number) {
            $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => $number]);
        }

        $generator = new DocumentNumberGenerator;

        $this->assertSame('GFM/INV/2026/011', $generator->nextInvoiceNumber(2026));
        $this->assertSame('GFM/INV/2025/008', $generator->nextInvoiceNumber(2025));
        $this->assertSame('GFM/INV/2027/051', $generator->nextInvoiceNumber(2027));
        $this->assertSame('GFM/INV/2028/001', $generator->nextInvoiceNumber(2028));
    }

    public function test_invoice_number_generator_handles_four_digits_and_ignores_malformed_history(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['GFM/INV/2026/999', 'GFM/INV/2026/1000', 'GFM/INV/2026/ABC', 'GFM/INV/2026/'] as $number) {
            $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => $number]);
        }

        $this->assertSame('GFM/INV/2026/1001', (new DocumentNumberGenerator)->nextInvoiceNumber(2026));
    }

    public function test_receipt_number_generator_uses_only_numbers_with_current_year_prefix(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        foreach (['GFM/KWT/2025/020', 'GFM/KWT/2026/003', 'GFM/KWT/2026/1000'] as $number) {
            $this->receiptFor($this->paymentFor($invoice, '1000.00'), $number);
        }

        $generator = new DocumentNumberGenerator;

        $this->assertSame('GFM/KWT/2026/1001', $generator->nextReceiptNumber(2026));
        $this->assertSame('GFM/KWT/2025/021', $generator->nextReceiptNumber(2025));
        $this->assertSame('GFM/KWT/2027/001', $generator->nextReceiptNumber(2027));
    }

    public function test_number_generator_queries_only_prefix_matches_for_active_year(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => 'GFM/INV/2026/001']);

        DB::flushQueryLog();
        DB::enableQueryLog();

        (new DocumentNumberGenerator)->nextInvoiceNumber(2026);
        (new DocumentNumberGenerator)->nextReceiptNumber(2026);

        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(2, $queries);

        foreach ($queries as $query) {
            $sql = strtolower($query['query']);
            $this->assertStringContainsString('like', $sql);
            $this->assertStringNotContainsString('limit', $sql);
            $this->assertStringContainsString('GFM/', (string) $query['bindings'][0]);
            $this->assertStringContainsString('/2026/%', (string) $query['bindings'][0]);
        }
    }

    public function test_number_generator_handles_standard_more_than_fifty_gaps_and_digit_transitions(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        for ($i = 1; $i <= 60; $i++) {
            $this->invoiceFor(
                $this->validKontrak('100000.00', [], $admin),
                ['nomor_invoice' => 'GFM/INV/2026/'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)]
            );
        }

        $generator = new DocumentNumberGenerator;
        $this->assertSame('GFM/INV/2026/061', $generator->nextInvoiceNumber(2026));

        $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => 'GFM/INV/2026/099']);
        $this->assertSame('GFM/INV/2026/100', $generator->nextInvoiceNumber(2026));

        $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => 'GFM/INV/2026/999']);
        $this->assertSame('GFM/INV/2026/1000', $generator->nextInvoiceNumber(2026));

        $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => 'GFM/INV/2026/1000']);
        $this->assertSame('GFM/INV/2026/1001', $generator->nextInvoiceNumber(2026));

        $receiptInvoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin), ['nomor_invoice' => 'GFM/INV/2026/2000']);

        foreach (array_merge(range(1, 55), [88]) as $seq) {
            $this->receiptFor(
                $this->paymentFor($receiptInvoice, '1000.00'),
                'GFM/KWT/2026/'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT)
            );
        }

        $this->assertSame('GFM/KWT/2026/089', $generator->nextReceiptNumber(2026));
        $this->assertSame('GFM/INV/2025/001', $generator->nextInvoiceNumber(2025));
        $this->assertSame('GFM/KWT/2025/001', $generator->nextReceiptNumber(2025));
    }

    public function test_number_generator_and_issuance_succeed_even_with_over_fifty_longer_non_numeric_suffixes(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['001', '002', '007'] as $validSeq) {
            $this->invoiceFor($this->validKontrak('100000.00', [], $admin), [
                'nomor_invoice' => 'GFM/INV/2026/'.$validSeq,
            ]);
        }

        for ($i = 1; $i <= 55; $i++) {
            $this->invoiceFor($this->validKontrak('100000.00', [], $admin), [
                'nomor_invoice' => 'GFM/INV/2026/LEGACY-HIST-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            ]);
        }

        foreach (['GFM/INV/2026/', 'GFM/INV/2026/ABC', 'GFM/INV/2026/12A'] as $malformed) {
            $this->invoiceFor($this->validKontrak('100000.00', [], $admin), ['nomor_invoice' => $malformed]);
        }

        $generator = new DocumentNumberGenerator;
        $this->assertSame('GFM/INV/2026/008', $generator->nextInvoiceNumber(2026));

        $targetContract = $this->validKontrak('250000.00', [], $admin);
        $issued = app(InvoiceIssuanceService::class)->issue($targetContract);
        $this->assertSame('GFM/INV/2026/008', $issued->nomor_invoice);

        $receiptInvoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin), [
            'nomor_invoice' => 'GFM/INV/2026/099',
        ]);

        foreach (['001', '004'] as $validSeq) {
            $this->receiptFor($this->paymentFor($receiptInvoice, '1000.00'), 'GFM/KWT/2026/'.$validSeq);
        }

        for ($i = 1; $i <= 55; $i++) {
            $this->receiptFor(
                $this->paymentFor($receiptInvoice, '1000.00'),
                'GFM/KWT/2026/LEGACY-KWT-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)
            );
        }

        foreach (['GFM/KWT/2026/', 'GFM/KWT/2026/XYZ', 'GFM/KWT/2026/9B'] as $malformed) {
            $this->receiptFor($this->paymentFor($receiptInvoice, '1000.00'), $malformed);
        }

        $this->assertSame('GFM/KWT/2026/005', $generator->nextReceiptNumber(2026));
        $this->assertSame('GFM/INV/2027/001', $generator->nextInvoiceNumber(2027));
        $this->assertSame('GFM/KWT/2027/001', $generator->nextReceiptNumber(2027));
    }

    public function test_payment_method_label_is_defensive_on_invoice_and_receipt_pages(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $invoice = $this->invoiceFor($this->validKontrak('1000000.00', [], $admin));

        $cash = $this->paymentFor($invoice, '100000.00', ['metode_pembayaran' => 'cash']);
        $transfer = $this->paymentFor($invoice, '100000.00', ['metode_pembayaran' => 'transfer_bank']);
        $legacy = $this->paymentFor($invoice, '100000.00', ['metode_pembayaran' => 'tunai']);

        $receipts = [
            'cash' => $this->receiptFor($cash, 'GFM/KWT/2026/001'),
            'transfer' => $this->receiptFor($transfer, 'GFM/KWT/2026/002'),
            'legacy' => $this->receiptFor($legacy, 'GFM/KWT/2026/003'),
        ];

        $this->assertSame('Tunai', $cash->metodePembayaranLabel());
        $this->assertSame('Transfer Bank', $transfer->metodePembayaranLabel());
        $this->assertSame('Tidak dikenal (tunai)', $legacy->metodePembayaranLabel());

        $this->actingAs($director)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('Tunai', false)
            ->assertSee('Transfer Bank', false)
            ->assertSee('Tidak dikenal (tunai)', false);

        $this->actingAs($director)
            ->get(route('keuangan.kuitansi.show', $receipts['legacy']))
            ->assertOk()
            ->assertSee('Tidak dikenal (tunai)', false)
            ->assertDontSee('Transfer Bank', false);

        $this->actingAs($director)
            ->get(route('keuangan.kuitansi.show', $receipts['cash']))
            ->assertOk()
            ->assertSee('Tunai', false)
            ->assertDontSee('Tidak dikenal', false);

        $this->actingAs($director)
            ->get(route('keuangan.kuitansi.show', $receipts['transfer']))
            ->assertOk()
            ->assertSee('Transfer Bank', false);

        $this->assertSame('tunai', $legacy->fresh()->metode_pembayaran);
    }
}
