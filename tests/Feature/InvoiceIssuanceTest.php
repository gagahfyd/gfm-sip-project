<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Services\Finance\DocumentNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\Support\FakeDocumentNumberGenerator;
use Tests\TestCase;

class InvoiceIssuanceTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_valid_contract_creates_invoice_with_defaults_copied_total_and_no_separate_due_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);

        $response = $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak));

        $invoice = Invoice::query()->sole();

        $response->assertRedirect(route('keuangan.invoice.show', $invoice));
        $response->assertSessionHas('success');
        $this->assertFalse(Schema::hasColumn('invoice', 'tanggal_jatuh_tempo'));
        $this->assertSame('GFM/INV/2026/001', $invoice->nomor_invoice);
        $this->assertSame('2026-12-15', $invoice->tanggal_terbit->toDateString());
        $this->assertSame('1100000.00', $invoice->total_tagihan);
        $this->assertSame('0.00', $invoice->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
        $this->assertSame($kontrak->id_kontrak, $invoice->id_kontrak);
    }

    public function test_invoice_is_rejected_for_every_non_valid_contract_status(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        foreach (['draft', 'diajukan', 'ditolak', 'disetujui', 'dibatalkan'] as $status) {
            $kontrak = $this->validKontrak('1100000.00', [], $admin);
            $kontrak->update([
                'status_kontrak' => $status,
                'tanggal_validasi' => null,
            ]);

            $this->actingAs($admin)
                ->post(route('keuangan.invoice.store', $kontrak))
                ->assertSessionHasErrors('invoice');

            $this->assertDatabaseMissing('invoice', ['id_kontrak' => $kontrak->id_kontrak]);
        }
    }

    public function test_valid_contract_without_validation_date_is_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', ['tanggal_validasi' => null], $admin);

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseCount('invoice', 0);
    }

    public function test_contract_can_only_have_one_invoice(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $invoice = $this->invoiceFor($kontrak);

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertRedirect(route('keuangan.invoice.show', $invoice))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('invoice', 1);
    }

    public function test_invoice_with_zero_total_is_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('0.00', [], $admin);

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseCount('invoice', 0);
    }

    public function test_invoice_number_restarts_at_001_for_the_next_year(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->validKontrak('1100000.00', [], $admin);
        $this->invoiceFor($first, ['nomor_invoice' => 'GFM/INV/2026/001']);

        Carbon::setTestNow(Carbon::parse('2027-01-01 10:00:00', 'Asia/Jakarta'));
        $second = $this->validKontrak('1200000.00', [], $admin);

        $this->actingAs($admin)->post(route('keuangan.invoice.store', $second));

        $invoice = Invoice::query()->where('id_kontrak', $second->id_kontrak)->sole();

        $this->assertSame('GFM/INV/2027/001', $invoice->nomor_invoice);
        $this->assertSame('2027-01-01', $invoice->tanggal_terbit->toDateString());
    }

    public function test_invoice_sequence_continues_to_four_digits_without_upper_bound(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->validKontrak('1100000.00', [], $admin);
        $this->invoiceFor($first, ['nomor_invoice' => 'GFM/INV/2026/999']);
        $second = $this->validKontrak('1200000.00', [], $admin);

        $this->actingAs($admin)->post(route('keuangan.invoice.store', $second));

        $invoice = Invoice::query()->where('id_kontrak', $second->id_kontrak)->sole();

        $this->assertSame('GFM/INV/2026/1000', $invoice->nomor_invoice);
    }

    public function test_invoice_number_uses_one_jakarta_timestamp_across_year_boundary(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);

        Carbon::setTestNow(Carbon::parse('2026-12-31 23:59:59', 'Asia/Jakarta'));
        $first = $this->validKontrak('1100000.00', [], $admin);
        $this->actingAs($admin)->post(route('keuangan.invoice.store', $first));
        $invoice2026 = Invoice::query()->where('id_kontrak', $first->id_kontrak)->sole();

        $this->assertSame('GFM/INV/2026/001', $invoice2026->nomor_invoice);
        $this->assertSame('2026-12-31', $invoice2026->tanggal_terbit->toDateString());

        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:00', 'Asia/Jakarta'));
        $second = $this->validKontrak('1200000.00', [], $admin);
        $this->actingAs($admin)->post(route('keuangan.invoice.store', $second));
        $invoice2027 = Invoice::query()->where('id_kontrak', $second->id_kontrak)->sole();

        $this->assertSame('GFM/INV/2027/001', $invoice2027->nomor_invoice);
        $this->assertSame('2027-01-01', $invoice2027->tanggal_terbit->toDateString());
    }

    public function test_invoice_mutation_routes_do_not_exist_while_pdf_routes_are_available(): void
    {
        foreach ([
            'keuangan.invoice.edit',
            'keuangan.invoice.update',
            'keuangan.invoice.destroy',
            'keuangan.invoice.cancel',
            'keuangan.kuitansi.create',
            'keuangan.kuitansi.store',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), 'Route tidak seharusnya ada: '.$routeName);
        }

        $this->assertTrue(Route::has('keuangan.invoice.pdf'));
        $this->assertTrue(Route::has('keuangan.kuitansi.pdf'));
    }

    public function test_invoice_request_cannot_override_numbers_totals_status_or_contract(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $other = $this->validKontrak('500000.00', [], $admin);

        $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak), [
            'id_kontrak' => $other->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/999',
            'total_tagihan' => '1.00',
            'total_terbayar' => '999999.00',
            'status_invoice' => 'lunas',
        ]);

        $invoice = Invoice::query()->sole();

        $this->assertSame($kontrak->id_kontrak, $invoice->id_kontrak);
        $this->assertSame('GFM/INV/2026/001', $invoice->nomor_invoice);
        $this->assertSame('1100000.00', $invoice->total_tagihan);
        $this->assertSame('0.00', $invoice->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
    }

    public function test_valid_contract_detail_hides_manual_issuance_and_offers_invoice_pdf_action(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1100000.00', [], $admin);
        $invoice = $this->invoiceFor($kontrak);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertDontSee('Terbitkan Invoice')
            ->assertSee(route('keuangan.invoice.show', $invoice), false)
            ->assertSee(route('keuangan.invoice.pdf', $invoice), false);
    }

    public function test_invoice_number_collision_restarts_transaction_and_uses_next_candidate(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->validKontrak('1100000.00', [], $admin);
        $this->invoiceFor($first, ['nomor_invoice' => 'GFM/INV/2026/001']);
        $second = $this->validKontrak('1200000.00', [], $admin);

        $this->app->instance(DocumentNumberGenerator::class, new FakeDocumentNumberGenerator([
            'GFM/INV/2026/001',
            'GFM/INV/2026/002',
        ]));

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $second))
            ->assertSessionHas('success');

        $invoice = Invoice::query()->where('id_kontrak', $second->id_kontrak)->sole();

        $this->assertSame('GFM/INV/2026/002', $invoice->nomor_invoice);
        $this->assertDatabaseCount('invoice', 2);
    }

    public function test_invoice_number_retry_exhaustion_leaves_no_invoice_for_contract(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $first = $this->validKontrak('1100000.00', [], $admin);
        $this->invoiceFor($first, ['nomor_invoice' => 'GFM/INV/2026/001']);
        $second = $this->validKontrak('1200000.00', [], $admin);

        $this->app->instance(DocumentNumberGenerator::class, new FakeDocumentNumberGenerator(
            array_fill(0, 5, 'GFM/INV/2026/001')
        ));

        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $second))
            ->assertRedirect(route('administrasi.kontrak.show', $second))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('invoice', ['id_kontrak' => $second->id_kontrak]);
        $this->assertDatabaseCount('invoice', 1);
    }

    public function test_lunas_invoice_displays_single_due_date_from_transaction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $kontrak = $this->validKontrak('1000000.00', [], $admin, [
            'skema_pembayaran' => 'lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
        ]);
        $invoice = $this->invoiceFor($kontrak, ['tanggal_terbit' => '2026-12-10']);

        $this->actingAs($admin)
            ->get(route('keuangan.invoice.index'))
            ->assertOk()
            ->assertSee('28/12/2026')
            ->assertDontSee('12/12/2026');

        $this->actingAs($admin)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('Jadwal Pembayaran')
            ->assertSee('Pelunasan (Lunas)')
            ->assertSee('28/12/2026')
            ->assertSee('Rp1.000.000,00')
            ->assertDontSee('12/12/2026');

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Jatuh tempo pelunasan 28/12/2026.');

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Jatuh tempo pelunasan 28/12/2026.');
    }

    public function test_dp_lunas_invoice_displays_dp_and_settlement_schedule_from_transaction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00:00', 'Asia/Jakarta'));
        $admin = $this->userWithRole(UserRole::ADMIN);
        $director = $this->userWithRole(UserRole::DIREKTUR);
        $kontrak = $this->validKontrak('2000000.00', [], $admin, [
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
        ]);
        $invoice = $this->invoiceFor($kontrak, ['tanggal_terbit' => '2026-12-10']);

        $this->assertSame('2000000.00', $invoice->total_tagihan);

        $this->actingAs($admin)
            ->get(route('keuangan.invoice.index'))
            ->assertOk()
            ->assertSee('DP: 15/12/2026')
            ->assertSee('Pelunasan: 30/12/2026');

        $this->actingAs($director)
            ->get(route('keuangan.invoice.show', $invoice))
            ->assertOk()
            ->assertSee('DP + Lunas')
            ->assertSee('DP (30.00%)')
            ->assertSee('Rp600.000,00')
            ->assertSee('15/12/2026')
            ->assertSee('Sisa Pelunasan')
            ->assertSee('Rp1.400.000,00')
            ->assertSee('30/12/2026')
            ->assertSee('Rp2.000.000,00');

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Jadwal pembayaran: DP 15/12/2026, pelunasan 30/12/2026.');

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Jadwal pembayaran: DP 15/12/2026, pelunasan 30/12/2026.');
    }

    public function test_schedule_changes_on_valid_contract_remain_locked_with_423_when_invoice_exists(): void
    {
        $admin = $this->userWithRole(UserRole::ADMIN);
        $kontrak = $this->validKontrak('1500000.00', [], $admin, [
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '25.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
        ]);
        $invoice = $this->invoiceFor($kontrak);
        $transaksi = $kontrak->transaksi;

        $this->actingAs($admin)->put(route('administrasi.transaksi-pengadaan.update', $transaksi), [
            'tanggal_transaksi' => $transaksi->tanggal_transaksi->toDateString(),
            'id_klien' => $transaksi->id_klien,
            'nama_proyek' => $transaksi->nama_proyek,
            'jenis_pengadaan' => $transaksi->jenis_pengadaan,
            'status_transaksi' => $transaksi->status_transaksi,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2027-01-15',
            'deskripsi' => $transaksi->deskripsi,
        ])->assertStatus(423);

        $transaksi->refresh();
        $this->assertSame('dp_lunas', $transaksi->skema_pembayaran);
        $this->assertSame('2026-12-15', $transaksi->tanggal_jatuh_tempo_dp?->toDateString());
        $this->assertSame('2026-12-30', $transaksi->tanggal_jatuh_tempo_pelunasan?->toDateString());
        $this->assertSame('1500000.00', $invoice->fresh()->total_tagihan);
    }
}