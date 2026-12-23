<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class FinanceAuthorizationTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_every_finance_read_route(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $payment = $this->paymentFor($invoice, '100000.00');
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->get(route('keuangan.invoice.index'))->assertRedirect(route('login'));
        $this->get(route('keuangan.invoice.show', $invoice))->assertRedirect(route('login'));
        $this->get(route('keuangan.kuitansi.index'))->assertRedirect(route('login'));
        $this->get(route('keuangan.kuitansi.show', $receipt))->assertRedirect(route('login'));
        $this->get(route('keuangan.pembayaran.create', $invoice))->assertRedirect(route('login'));
        $this->get(route('keuangan.pembayaran.bukti', $payment))->assertRedirect(route('login'));
    }

    public function test_admin_can_read_finance_pages_and_record_payment(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $invoice = $this->invoiceFor($this->validKontrak('1100000.00', [], $admin));
        $payment = $this->paymentFor($invoice, '100000.00');
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->actingAs($admin)->get(route('keuangan.invoice.index'))
            ->assertOk()
            ->assertSee($invoice->nomor_invoice)
            ->assertSee('Invoice');

        $this->actingAs($admin)->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->nomor_invoice)
            ->assertSee('Catat Pembayaran')
            ->assertDontSee('Unduh PDF');

        $this->actingAs($admin)->get(route('keuangan.kuitansi.index'))
            ->assertOk()
            ->assertSee($receipt->nomor_kuitansi);

        $this->actingAs($admin)->get(route('keuangan.kuitansi.show', $receipt))
            ->assertOk()
            ->assertSee($receipt->nomor_kuitansi)
            ->assertSee('Kuitansi');

        $this->actingAs($admin)->get(route('keuangan.pembayaran.create', $invoice))
            ->assertOk()
            ->assertSee('Simpan Pembayaran')
            ->assertSee('Kembali ke Invoice')
            ->assertDontSee('Batal');
    }

    public function test_director_can_read_invoices_receipts_and_download_proof_but_cannot_mutate(): void
    {
        Storage::fake('local');
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $invoice = $this->invoiceFor($kontrak);
        Storage::disk('local')->put('bukti-pembayaran/bukti-director.pdf', '%PDF-1.4');
        $payment = $this->paymentFor($invoice, '100000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/bukti-director.pdf',
        ]);
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->actingAs($director)->get(route('keuangan.invoice.index'))
            ->assertOk()
            ->assertSee($invoice->nomor_invoice)
            ->assertSee(route('direktur.kontrak.index'), false)
            ->assertDontSee(route('administrasi.kontrak.index'), false);

        $this->actingAs($director)->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->nomor_invoice)
            ->assertSee('Unduh Bukti')
            ->assertDontSee('Catat Pembayaran')
            ->assertDontSee('Ganti Bukti')
            ->assertDontSee('PDF');

        $this->actingAs($director)->get(route('keuangan.kuitansi.index'))->assertOk();
        $this->actingAs($director)->get(route('keuangan.kuitansi.show', $receipt))->assertOk();
        $this->actingAs($director)
            ->get(route('keuangan.pembayaran.bukti', $payment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$payment->id_pembayaran.'.pdf');

        $this->actingAs($director)->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Lihat Invoice');

        $this->actingAs($director)->get(route('keuangan.pembayaran.create', $invoice))->assertForbidden();
        $this->actingAs($director)->post(route('keuangan.pembayaran.store', $invoice), [])->assertForbidden();
        $this->actingAs($director)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertForbidden();

        $another = $this->validKontrak('500000.00', [], $admin);
        $this->actingAs($director)->post(route('keuangan.invoice.store', $another))->assertForbidden();

        $this->assertSame(0, \App\Models\Pembayaran::query()->where('keterangan', 'like', '%director%')->count());
        $this->assertSame('bukti-pembayaran/bukti-director.pdf', $payment->fresh()->file_bukti_pembayaran);
    }

    public function test_field_staff_gets_forbidden_on_all_finance_routes_and_has_no_finance_menu(): void
    {
        Storage::fake('local');
        $admin = $this->userWithRole(UserRole::ADMIN);
        $field = $this->userWithRole(UserRole::PENERIMA_LAPANGAN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $invoice = $this->invoiceFor($kontrak);
        Storage::disk('local')->put('bukti-pembayaran/bukti-rahasia.pdf', '%PDF-1.4');
        $payment = $this->paymentFor($invoice, '100000.00', [
            'file_bukti_pembayaran' => 'bukti-pembayaran/bukti-rahasia.pdf',
        ]);
        $receipt = $this->receiptFor($payment, 'GFM/KWT/2026/001');

        $this->actingAs($field)->get(route('keuangan.invoice.index'))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.invoice.show', $invoice))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.kuitansi.index'))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.kuitansi.show', $receipt))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.pembayaran.create', $invoice))->assertForbidden();
        $this->actingAs($field)->post(route('keuangan.pembayaran.store', $invoice), [])->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.pembayaran.bukti', $payment))->assertForbidden();
        $this->actingAs($field)->post(route('keuangan.pembayaran.bukti.store', $payment), [
            'file_bukti_pembayaran' => $this->fakePaymentProof(),
        ])->assertForbidden();
        $this->actingAs($field)->post(route('keuangan.invoice.store', $kontrak))->assertForbidden();

        $this->actingAs($field)->get(route('lapangan.index'))
            ->assertOk()
            ->assertDontSee('Invoice')
            ->assertDontSee('Kuitansi')
            ->assertDontSee('Bukti Pembayaran');
    }

    public function test_finance_pdf_edit_delete_cancel_and_manual_receipt_routes_are_absent(): void
    {
        foreach ([
            'keuangan.invoice.pdf',
            'keuangan.kuitansi.pdf',
            'keuangan.invoice.edit',
            'keuangan.invoice.update',
            'keuangan.invoice.destroy',
            'keuangan.invoice.cancel',
            'keuangan.pembayaran.edit',
            'keuangan.pembayaran.update',
            'keuangan.pembayaran.destroy',
            'keuangan.pembayaran.cancel',
            'keuangan.pembayaran.pdf',
            'keuangan.kuitansi.create',
            'keuangan.kuitansi.store',
        ] as $routeName) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($routeName), 'Route tidak seharusnya ada: '.$routeName);
        }
    }
}
