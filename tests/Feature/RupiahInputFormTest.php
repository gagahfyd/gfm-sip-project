<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class RupiahInputFormTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    public function test_detail_pengadaan_forms_render_rupiah_inputs_for_monetary_fields_only(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
            ->assertOk()
            ->assertSee('x-data="rupiahInput(', false)
            ->assertDontSee('name="estimasi_harga_beli"', false)
            ->assertSee('name="harga_beli"', false)
            ->assertSee('id="harga_beli"', false)
            // Non-monetary numeric fields remain type="number"
            ->assertSee('name="jumlah"', false)
            ->assertSee('name="persentase_markup"', false);

        // Editing preserves existing values in plain numeric hidden input
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'harga_beli' => '1850000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '2035000.00',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
            ->assertOk()
            ->assertDontSee('name="estimasi_harga_beli"', false)
            ->assertSee('value="1850000.00"', false);
    }

    public function test_vendor_offer_form_renders_rupiah_input_and_preserves_backend_validation(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
        ]);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 2,
        ]);
        $vendor = Vendor::factory()->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('x-data="rupiahInput(', false)
            ->assertSee('name="harga_penawaran"', false)
            ->assertSee('id="harga_penawaran"', false);

        // Normalized plain numeric submission with 2 decimals succeeds
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $vendor->id_vendor,
                'tanggal_penawaran' => '2026-12-08',
                'harga_penawaran' => '2000000.50',
                'jumlah_ditawarkan' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $offer = PenawaranVendor::query()->sole();
        $this->assertSame('2000000.50', $offer->harga_penawaran);

        // Formatted string bypassed directly to backend is still rejected by backend validation
        $vendor2 = Vendor::factory()->create();
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $vendor2->id_vendor,
                'tanggal_penawaran' => '2026-12-08',
                'harga_penawaran' => 'Rp 2.000.000',
                'jumlah_ditawarkan' => 2,
            ])
            ->assertSessionHasErrors('harga_penawaran');
    }

    public function test_payment_form_renders_rupiah_input_and_accepts_normalized_numeric_submission(): void
    {
        Storage::fake('local');

        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.50',
        ]);

        $kontrak = Kontrak::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'nomor_kontrak' => 'GFM/KTR/2026/888',
            'tanggal_pengajuan' => '2026-12-01',
            'tanggal_persetujuan' => '2026-12-02',
            'tanggal_validasi' => '2026-12-03',
            'status_kontrak' => 'valid',
            'file_kontrak' => 'kontrak/test.pdf',
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/888',
            'tanggal_terbit' => '2026-12-04',
            'total_tagihan' => '2200000.50',
            'total_terbayar' => '0.00',
            'status_invoice' => 'belum_dibayar',
        ]);

        $this->actingAs($admin)
            ->get(route('keuangan.pembayaran.create', $invoice))
            ->assertOk()
            ->assertSee('x-data="rupiahInput(', false)
            ->assertSee('name="jumlah_pembayaran"', false)
            ->assertSee('id="jumlah_pembayaran"', false);

        $token = $this->paymentToken($admin, $invoice);
        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-12-08',
            'jumlah_pembayaran' => '2200000.50',
            'metode_pembayaran' => 'transfer_bank',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('lunas', $invoice->fresh()->status_invoice);
        $this->assertSame('2200000.50', $invoice->fresh()->total_terbayar);
    }
}
