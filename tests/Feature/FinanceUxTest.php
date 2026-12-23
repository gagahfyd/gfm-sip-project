<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Support\PaymentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class FinanceUxTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    public function test_payment_create_displays_only_settlement_schedule_for_lunas_scheme(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1500000.00', [], $admin, [
            'skema_pembayaran' => 'lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
        ]);
        $invoice = $this->invoiceFor($kontrak);

        $response = $this->actingAs($admin)->get(route('keuangan.pembayaran.create', $invoice));

        $response->assertOk()
            ->assertViewHas('paymentSchedule', null)
            ->assertViewHas('paymentScheduleError', null)
            ->assertSee('Jadwal Pembayaran')
            ->assertSee('Pelunasan (Lunas)')
            ->assertSee('28/12/2026')
            ->assertSee('Rp1.500.000,00')
            ->assertDontSee('DP (')
            ->assertDontSee('Sisa Pelunasan')
            ->assertDontSee('Jatuh Tempo DP');
    }

    public function test_payment_create_displays_separate_dp_and_settlement_schedule_from_payment_schedule(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('2000000.00', [], $admin, [
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
        ]);
        $invoice = $this->invoiceFor($kontrak);
        $expectedSchedule = PaymentSchedule::forTransaction($kontrak->transaksi);

        $response = $this->actingAs($admin)->get(route('keuangan.pembayaran.create', $invoice));

        $response->assertOk()
            ->assertViewHas('paymentSchedule', $expectedSchedule)
            ->assertViewHas('paymentScheduleError', null)
            ->assertSee('Jadwal Pembayaran')
            ->assertSee('DP + Lunas')
            ->assertSee('DP (30.00%)')
            ->assertSee('Rp600.000,00')
            ->assertSee('15/12/2026')
            ->assertSee('Sisa Pelunasan')
            ->assertSee('Rp1.400.000,00')
            ->assertSee('30/12/2026');

        $blade = file_get_contents(resource_path('views/keuangan/pembayaran/create.blade.php'));
        $this->assertNotFalse($blade);
        $this->assertStringNotContainsString('PaymentSchedule::', $blade);
    }

    public function test_invoice_detail_links_to_admin_contract_and_transaction_pages_for_admin(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1500000.00', [], $admin);
        $transaksi = $kontrak->transaksi;
        $invoice = $this->invoiceFor($kontrak);

        $adminKontrakUrl = route('administrasi.kontrak.show', $kontrak);
        $adminTransaksiUrl = route('administrasi.transaksi-pengadaan.show', $transaksi);

        $this->actingAs($admin)->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('href="'.$adminKontrakUrl.'"', false)
            ->assertSee('href="'.$adminTransaksiUrl.'"', false)
            ->assertSee($kontrak->nomor_kontrak)
            ->assertSee($transaksi->nomor_transaksi)
            ->assertDontSee(route('direktur.kontrak.show', $kontrak), false)
            ->assertDontSee(route('direktur.transaksi-pengadaan.show', $transaksi), false);

        $this->actingAs($admin)->get($adminKontrakUrl)
            ->assertOk()
            ->assertSee($kontrak->nomor_kontrak);

        $this->actingAs($admin)->get($adminTransaksiUrl)
            ->assertOk()
            ->assertSee($transaksi->nomor_transaksi);
    }

    public function test_invoice_detail_links_to_director_contract_and_transaction_pages_for_director(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $kontrak = $this->validKontrak('1500000.00', [], $admin);
        $transaksi = $kontrak->transaksi;
        $invoice = $this->invoiceFor($kontrak);

        $directorKontrakUrl = route('direktur.kontrak.show', $kontrak);
        $directorTransaksiUrl = route('direktur.transaksi-pengadaan.show', $transaksi);

        $this->actingAs($director)->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('href="'.$directorKontrakUrl.'"', false)
            ->assertSee('href="'.$directorTransaksiUrl.'"', false)
            ->assertSee($kontrak->nomor_kontrak)
            ->assertSee($transaksi->nomor_transaksi)
            ->assertDontSee(route('administrasi.kontrak.show', $kontrak), false)
            ->assertDontSee(route('administrasi.transaksi-pengadaan.show', $transaksi), false);

        $this->actingAs($director)->get($directorKontrakUrl)
            ->assertOk()
            ->assertSee($kontrak->nomor_kontrak);

        $this->actingAs($director)->get($directorTransaksiUrl)
            ->assertOk()
            ->assertSee($transaksi->nomor_transaksi);

        $kontrak->update(['status_kontrak' => 'draft']);

        $this->actingAs($director)->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee($kontrak->nomor_kontrak)
            ->assertDontSee($directorKontrakUrl, false)
            ->assertSee('href="'.$directorTransaksiUrl.'"', false);
    }

    public function test_field_staff_cannot_access_invoice_payment_form_or_contextual_target_routes(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $field = $this->userWithRole(UserRole::PENERIMA_LAPANGAN);
        $kontrak = $this->validKontrak('1500000.00', [], $admin);
        $transaksi = $kontrak->transaksi;
        $invoice = $this->invoiceFor($kontrak);

        $this->actingAs($field)->get(route('keuangan.invoice.show', $invoice))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.pembayaran.create', $invoice))->assertForbidden();
        $this->actingAs($field)->get(route('administrasi.kontrak.show', $kontrak))->assertForbidden();
        $this->actingAs($field)->get(route('direktur.kontrak.show', $kontrak))->assertForbidden();
        $this->actingAs($field)->get(route('administrasi.transaksi-pengadaan.show', $transaksi))->assertForbidden();
        $this->actingAs($field)->get(route('direktur.transaksi-pengadaan.show', $transaksi))->assertForbidden();
    }
}
