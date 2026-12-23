<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PurchaseOrderRoleUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, transaksi:TransaksiPengadaan, vendor:Vendor, po:PurchaseOrder}
     */
    private function seedPoScenario(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin GFM']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur GFM']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan GFM']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Proyek']);
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'PT Vendor Barang',
            'nama_kontak' => 'Budi Santoso',
            'nomor_telepon' => '081234567890',
        ]);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Pengadaan Komputer Kantor',
            'total_harga_beli' => '1250005.00',
            'total_harga_jual' => '1375005.50',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'PC Workstation',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Core i7 RAM 32GB SSD 1TB',
            'jumlah' => 10,
            'satuan' => 'unit',
            'harga_beli' => '125000.50',
            'persentase_markup' => '10.00',
            'harga_jual' => '137500.55',
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '125000.50',
            'jumlah_ditawarkan' => 10,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $po = app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);

        return compact('admin', 'director', 'field', 'transaksi', 'vendor', 'po');
    }

    public function test_director_can_view_read_only_po_index_and_detail_with_financials_and_sidebar_link(): void
    {
        ['director' => $director, 'transaksi' => $transaksi, 'po' => $po] = $this->seedPoScenario();

        $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertSee('Purchase Order')
            ->assertSee(route('purchase-order.index'), false);

        $this->actingAs($director)
            ->get(route('purchase-order.index'))
            ->assertOk()
            ->assertViewIs('direktur.purchase-order.index')
            ->assertSee($po->nomor_po)
            ->assertSee('15/12/2026')
            ->assertSee('Pengadaan Komputer Kantor')
            ->assertSee('PT Vendor Barang')
            ->assertSee('Diterbitkan')
            ->assertSee('Rp500.002,00')
            ->assertDontSee('Buat Purchase Order')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false);

        $this->actingAs($director)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertViewIs('direktur.purchase-order.show')
            ->assertSee($po->nomor_po)
            ->assertSee('PC Workstation')
            ->assertSee('Core i7 RAM 32GB SSD 1TB')
            ->assertSee('4 unit')
            ->assertSee('Rp125.000,50')
            ->assertSee('Rp500.002,00')
            ->assertSee(route('direktur.transaksi-pengadaan.show', $transaksi), false)
            ->assertDontSee(route('administrasi.transaksi-pengadaan.show', $transaksi), false)
            ->assertDontSee('Buat Purchase Order')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false);
    }

    public function test_field_staff_can_view_operational_po_index_and_detail_with_zero_financial_data_in_html_and_json(): void
    {
        ['field' => $field, 'transaksi' => $transaksi, 'po' => $po] = $this->seedPoScenario();

        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertSee('Purchase Order')
            ->assertSee(route('purchase-order.index'), false);

        $indexHtml = $this->actingAs($field)
            ->get(route('purchase-order.index'))
            ->assertOk()
            ->assertViewIs('lapangan.purchase-order.index')
            ->assertSee($po->nomor_po)
            ->assertSee('15/12/2026')
            ->assertSee('Pengadaan Komputer Kantor')
            ->assertSee('PT Vendor Barang')
            ->assertSee('Diterbitkan')
            ->assertDontSee('Buat Purchase Order')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false)
            ->getContent();

        $showHtml = $this->actingAs($field)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertViewIs('lapangan.purchase-order.show')
            ->assertSee($po->nomor_po)
            ->assertSee('15/12/2026')
            ->assertSee('PT Vendor Barang')
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Pengadaan Komputer Kantor')
            ->assertSee('PC Workstation')
            ->assertSee('Core i7 RAM 32GB SSD 1TB')
            ->assertSee('4')
            ->assertSee('unit')
            ->assertSee('Diterbitkan')
            ->assertDontSee(route('administrasi.transaksi-pengadaan.show', $transaksi), false)
            ->assertDontSee(route('direktur.transaksi-pengadaan.show', $transaksi), false)
            ->assertDontSee('Buat Purchase Order')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false)
            ->getContent();

        $indexJson = $this->actingAs($field)->getJson(route('purchase-order.index'))->assertOk()->getContent();
        $showJson = $this->actingAs($field)->getJson(route('purchase-order.show', $po))->assertOk()->getContent();

        foreach ([$indexHtml, $showHtml, $indexJson, $showJson] as $payload) {
            foreach ([
                'Harga Beli',
                'harga_beli',
                'Subtotal',
                'subtotal',
                'Total Nilai',
                'total_nilai',
                'Harga Jual',
                'harga_jual',
                'persentase_markup',
                'Margin',
                'margin',
                '125.000',
                '125000',
                '500.002',
                '500002',
                '1.375.005',
                '1375005',
                'Rp',
            ] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, (string) $payload);
            }
        }
    }

    public function test_admin_retains_7c_ui_and_guest_is_redirected_to_login(): void
    {
        ['admin' => $admin, 'po' => $po] = $this->seedPoScenario();

        $this->actingAs($admin)
            ->get(route('purchase-order.index'))
            ->assertOk()
            ->assertViewIs('administrasi.purchase-order.index')
            ->assertSee('Buat Purchase Order')
            ->assertSee('Rp500.002,00');

        $this->actingAs($admin)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertViewIs('administrasi.purchase-order.show')
            ->assertSee('Rp125.000,50')
            ->assertSee('Rp500.002,00');

        auth()->logout();

        $this->get(route('purchase-order.index'))->assertRedirect(route('login'));
        $this->get(route('purchase-order.show', $po))->assertRedirect(route('login'));
    }
}
