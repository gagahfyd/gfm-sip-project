<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Services\Finance\DocumentNumberGenerator;
use App\Services\Finance\PaymentService;
use Tests\Support\FakeDocumentNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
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
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_first_payment_records_partial_status_and_creates_matching_receipt(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $response = $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-12-05',
            'jumlah_pembayaran' => '400000.00',
            'metode_pembayaran' => 'transfer_bank',
            'keterangan' => 'DP tahap 1',
        ]);

        $payment = Pembayaran::query()->sole();
        $receipt = Kuitansi::query()->sole();
        $invoice->refresh();

        $response->assertRedirect(route('keuangan.kuitansi.show', $receipt));
        $response->assertSessionHas('success');
        $this->assertSame('400000.00', $payment->jumlah_pembayaran);
        $this->assertSame('transfer_bank', $payment->metode_pembayaran);
        $this->assertSame('DP tahap 1', $payment->keterangan);
        $this->assertSame('2026-12-05', $payment->tanggal_pembayaran->toDateString());
        $this->assertSame($payment->id_pembayaran, $receipt->id_pembayaran);
        $this->assertSame($payment->jumlah_pembayaran, $receipt->jumlah_pembayaran);
        $this->assertSame('GFM/KWT/2026/001', $receipt->nomor_kuitansi);
        $this->assertSame('2026-12-15', $receipt->tanggal_terbit->toDateString());
        $this->assertNull($receipt->file_kuitansi);
        $this->assertSame('400000.00', $invoice->total_terbayar);
        $this->assertSame('dibayar_sebagian', $invoice->status_invoice);
    }

    public function test_payments_accumulate_until_invoice_is_lunas(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '400000.00',
        ])->assertSessionHas('success');

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '700000.00',
        ])->assertSessionHas('success');

        $invoice->refresh();

        $this->assertSame('1100000.00', $invoice->total_terbayar);
        $this->assertSame('lunas', $invoice->status_invoice);
        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertDatabaseCount('kuitansi', 2);
        $this->assertSame(
            ['GFM/KWT/2026/001', 'GFM/KWT/2026/002'],
            Kuitansi::query()->orderBy('id_kuitansi')->pluck('nomor_kuitansi')->all()
        );
    }

    public function test_payment_over_remaining_balance_is_rejected_without_debit(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'jumlah_pembayaran' => '1100000.01',
        ])->assertRedirect(route('keuangan.pembayaran.create', $invoice))
            ->assertSessionHasErrors('jumlah_pembayaran');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('kuitansi', 0);
        $this->assertSame('0.00', $invoice->refresh()->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
    }

    public function test_zero_negative_and_more_than_two_decimal_amounts_are_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));

        foreach (['0', '-1', '100.001'] as $amount) {
            $token = $this->paymentToken($admin, $invoice);

            $this->submitPayment($admin, $invoice, $token, [
                'jumlah_pembayaran' => $amount,
            ])->assertSessionHasErrors('jumlah_pembayaran');

            $this->assertDatabaseCount('pembayaran', 0);
        }
    }

    public function test_edge_amounts_are_rejected_before_token_claim_and_token_remains_usable(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['0', '0.00', '0.0', '-1', '.5', '5.', '0.001', 'abc'] as $amount) {
            $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
            $token = $this->paymentToken($admin, $invoice);
            $paymentsBefore = Pembayaran::query()->count();
            $receiptsBefore = Kuitansi::query()->count();

            $response = $this->submitPayment($admin, $invoice, $token, [
                'jumlah_pembayaran' => $amount,
            ]);

            $response->assertRedirect(route('keuangan.pembayaran.create', $invoice));
            $response->assertSessionHasErrors([
                'jumlah_pembayaran' => in_array($amount, ['0', '0.00', '0.0'], true)
                    ? 'Jumlah pembayaran harus lebih besar dari 0.'
                    : 'Jumlah pembayaran harus berupa angka dengan maksimal dua angka desimal.',
            ]);

            $this->assertSame($paymentsBefore, Pembayaran::query()->count());
            $this->assertSame($receiptsBefore, Kuitansi::query()->count());
            $this->assertSame('0.00', $invoice->refresh()->total_terbayar);

            $this->submitPayment($admin, $invoice, $token, [
                'jumlah_pembayaran' => '100000.00',
            ])->assertSessionHas('success');

            $this->assertSame($paymentsBefore + 1, Pembayaran::query()->count());
            $this->assertSame($receiptsBefore + 1, Kuitansi::query()->count());
        }
    }

    public function test_whole_and_decimal_amount_formats_are_accepted(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));

        foreach ([['5', '5.00'], ['5.5', '5.50'], ['5.50', '5.50']] as [$input, $expected]) {
            $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
                'jumlah_pembayaran' => $input,
            ])->assertSessionHas('success');

            $this->assertSame($expected, Pembayaran::query()->latest('id_pembayaran')->value('jumlah_pembayaran'));
        }
    }

    public function test_only_cash_and_transfer_bank_methods_are_accepted(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '100000.00',
            'metode_pembayaran' => 'cash',
        ])->assertSessionHas('success');

        $this->submitPayment($admin, $invoice, $this->paymentToken($admin, $invoice), [
            'jumlah_pembayaran' => '100000.00',
            'metode_pembayaran' => 'transfer_bank',
        ])->assertSessionHas('success');

        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'jumlah_pembayaran' => '100000.00',
            'metode_pembayaran' => 'tunai',
        ])->assertSessionHasErrors('metode_pembayaran');

        $this->assertSame(
            ['cash', 'transfer_bank'],
            Pembayaran::query()->orderBy('id_pembayaran')->pluck('metode_pembayaran')->all()
        );
    }

    public function test_payment_date_is_required_and_stored_as_submitted(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-11-05',
        ])->assertSessionHas('success');

        $this->assertSame('2026-11-05', Pembayaran::query()->sole()->tanggal_pembayaran->toDateString());

        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '',
        ])->assertSessionHasErrors('tanggal_pembayaran');
    }

    public function test_same_token_cannot_be_used_twice(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token)->assertSessionHas('success');
        $this->submitPayment($admin, $invoice, $token)
            ->assertRedirect(route('keuangan.pembayaran.create', $invoice))
            ->assertSessionHasErrors('token_idempotensi');

        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertDatabaseCount('kuitansi', 1);
        $this->assertSame('400000.00', $invoice->refresh()->total_terbayar);
    }

    public function test_two_distinct_tokens_can_record_two_payments(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $firstToken = $this->paymentToken($admin, $invoice);
        $secondToken = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $firstToken, ['jumlah_pembayaran' => '100000.00']);
        $this->submitPayment($admin, $invoice, $secondToken, ['jumlah_pembayaran' => '200000.00']);

        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertSame('300000.00', $invoice->refresh()->total_terbayar);
    }

    public function test_forged_expired_and_cross_invoice_tokens_are_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $other = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));

        $this->submitPayment($admin, $invoice, 'forged-token')->assertSessionHasErrors('token_idempotensi');

        $expiredToken = $this->paymentToken($admin, $invoice);
        $this->travel(31)->minutes();
        $this->submitPayment($admin, $invoice, $expiredToken)->assertSessionHasErrors('token_idempotensi');

        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $crossToken = $this->paymentToken($admin, $invoice);
        $this->submitPayment($admin, $other, $crossToken)->assertSessionHasErrors('token_idempotensi');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame('0.00', $other->refresh()->total_terbayar);
    }

    public function test_payment_request_cannot_override_invoice_totals_status_or_receipt_fields(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $other = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token, [
            'jumlah_pembayaran' => '100000.00',
            'id_invoice' => $other->id_invoice,
            'id_pembayaran' => 999999,
            'total_tagihan' => '1.00',
            'total_terbayar' => '999999.00',
            'status_invoice' => 'lunas',
            'nomor_kuitansi' => 'GFM/KWT/2026/999',
            'file_kuitansi' => 'hack.pdf',
        ])->assertSessionHas('success');

        $payment = Pembayaran::query()->sole();
        $receipt = Kuitansi::query()->sole();
        $invoice->refresh();

        $this->assertSame($invoice->id_invoice, $payment->id_invoice);
        $this->assertSame('1100000.00', $invoice->total_tagihan);
        $this->assertSame('100000.00', $invoice->total_terbayar);
        $this->assertSame('dibayar_sebagian', $invoice->status_invoice);
        $this->assertSame('GFM/KWT/2026/001', $receipt->nomor_kuitansi);
        $this->assertNull($receipt->file_kuitansi);
        $this->assertSame('0.00', $other->refresh()->total_terbayar);
    }

    public function test_receipt_number_collision_rolls_back_payment_and_retries_with_next_number(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $existingPayment = $this->paymentFor($first, '100000.00');
        $this->receiptFor($existingPayment, 'GFM/KWT/2026/001');

        $second = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $this->app->instance(DocumentNumberGenerator::class, new FakeDocumentNumberGenerator(
            [],
            ['GFM/KWT/2026/001', 'GFM/KWT/2026/002']
        ));
        $token = $this->paymentToken($admin, $second);

        $this->submitPayment($admin, $second, $token, [
            'jumlah_pembayaran' => '100000.00',
        ])->assertSessionHas('success');

        $this->assertSame(1, Pembayaran::query()->where('id_invoice', $second->id_invoice)->count());
        $this->assertSame(
            'GFM/KWT/2026/002',
            Kuitansi::query()->whereHas('pembayaran', fn ($query) => $query->where('id_invoice', $second->id_invoice))->sole()->nomor_kuitansi
        );
        $this->assertDatabaseCount('kuitansi', 2);
        $this->assertSame('100000.00', $second->refresh()->total_terbayar);
    }

    public function test_receipt_number_retry_exhaustion_leaves_no_payment_or_receipt(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $existingPayment = $this->paymentFor($first, '100000.00');
        $this->receiptFor($existingPayment, 'GFM/KWT/2026/001');

        $second = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $this->app->instance(DocumentNumberGenerator::class, new FakeDocumentNumberGenerator(
            [],
            array_fill(0, 5, 'GFM/KWT/2026/001')
        ));
        $token = $this->paymentToken($admin, $second);

        $this->submitPayment($admin, $second, $token, [
            'jumlah_pembayaran' => '100000.00',
        ])->assertRedirect(route('keuangan.invoice.show', $second))
            ->assertSessionHas('error');

        $this->assertSame(0, Pembayaran::query()->where('id_invoice', $second->id_invoice)->count());
        $this->assertDatabaseCount('kuitansi', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('0.00', $second->refresh()->total_terbayar);
        $this->assertSame('belum_dibayar', $second->status_invoice);
    }

    public function test_receipt_creation_failure_rolls_back_payment_transaction(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $token = $this->paymentToken($admin, $invoice);

        Kuitansi::creating(function (): void {
            throw new RuntimeException('forced receipt failure');
        });

        try {
            app(PaymentService::class)->record($invoice, [
                'tanggal_pembayaran' => '2026-12-05',
                'jumlah_pembayaran' => '100000.00',
                'metode_pembayaran' => 'cash',
                'keterangan' => null,
            ], $admin, $token, $this->fakePaymentProof());

            $this->fail('Pembayaran seharusnya dibatalkan ketika kuitansi gagal dibuat.');
        } catch (RuntimeException $exception) {
            $this->assertSame('forced receipt failure', $exception->getMessage());
        } finally {
            Kuitansi::flushEventListeners();
        }

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('kuitansi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('0.00', $invoice->refresh()->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
    }

    public function test_receipt_sequence_continues_to_four_digits_and_resets_next_year(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $existingPayment = $this->paymentFor($first, '100000.00');
        $this->receiptFor($existingPayment, 'GFM/KWT/2026/999');

        $second = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $this->submitPayment($admin, $second, $this->paymentToken($admin, $second), [
            'jumlah_pembayaran' => '100000.00',
        ])->assertSessionHas('success');

        $this->assertSame('1000', substr(Kuitansi::query()->orderByDesc('id_kuitansi')->value('nomor_kuitansi'), -4));

        Carbon::setTestNow(Carbon::parse('2027-01-01 10:00:00', 'Asia/Jakarta'));
        $third = $this->invoiceFor($this->validKontrak('500000.00', [], $admin));
        $this->submitPayment($admin, $third, $this->paymentToken($admin, $third), [
            'jumlah_pembayaran' => '100000.00',
        ])->assertSessionHas('success');

        $this->assertSame(
            'GFM/KWT/2027/001',
            Kuitansi::query()->whereHas('pembayaran', fn ($query) => $query->where('id_invoice', $third->id_invoice))->sole()->nomor_kuitansi
        );
    }

    public function test_payment_routes_for_editing_deleting_cancelling_and_pdf_do_not_exist(): void
    {
        foreach ([
            'keuangan.pembayaran.edit',
            'keuangan.pembayaran.update',
            'keuangan.pembayaran.destroy',
            'keuangan.pembayaran.cancel',
            'keuangan.pembayaran.pdf',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName));
        }
    }

    public function test_payment_for_missing_invoice_returns_not_found(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        $this->actingAs($admin)
            ->get(route('keuangan.pembayaran.create', 999999))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('keuangan.pembayaran.store', 999999), [
                'tanggal_pembayaran' => '2026-12-05',
                'jumlah_pembayaran' => '100000.00',
                'metode_pembayaran' => 'cash',
                'token_idempotensi' => 'x',
            ])
            ->assertNotFound();
    }
}

