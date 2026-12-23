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

class PurchaseOrderAdminUiTest extends TestCase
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

    private function adminUser(): User
    {
        return User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
    }

    private function createTransaction(User $admin, string $jenis, string $contractStatus, string $project): TransaksiPengadaan
    {
        $klien = Klien::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => $jenis,
            'nama_proyek' => $project,
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => $contractStatus,
            'tanggal_validasi' => $contractStatus === 'valid' ? '2026-12-01' : null,
        ]);

        return $transaksi;
    }

    private function addSelectedOfferDetail(
        TransaksiPengadaan $transaksi,
        Vendor $vendor,
        string $name,
        int $qty,
        string $price
    ): DetailPengadaan {
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => $name,
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Spesifikasi '.$name,
            'jumlah' => $qty,
            'satuan' => 'unit',
            'harga_beli' => $price,
            'persentase_markup' => '10.00',
            'harga_jual' => TransaksiPengadaan::calculateUnitSellingPrice((float) $price, 10.0),
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => $price,
            'jumlah_ditawarkan' => $qty,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        return $detail;
    }

    public function test_admin_can_view_po_index_empty_state_search_and_status_filter(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('purchase-order.index'))
            ->assertOk()
            ->assertSee('Belum ada Purchase Order')
            ->assertSee('Buat Purchase Order');

        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Sumber Barang']);
        $transaksi = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Pengadaan Laptop');
        $detail = $this->addSelectedOfferDetail($transaksi, $vendor, 'Laptop Bisnis', 10, '150000.00');

        $po = app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);

        $this->actingAs($admin)
            ->get(route('purchase-order.index'))
            ->assertOk()
            ->assertSee($po->nomor_po)
            ->assertSee('15/12/2026')
            ->assertSee('Proyek Pengadaan Laptop')
            ->assertSee('PT Sumber Barang')
            ->assertSee('Diterbitkan')
            ->assertSee('Rp600.000,00')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false);

        $this->actingAs($admin)
            ->get(route('purchase-order.index', ['search' => 'Sumber Barang', 'status' => 'diterbitkan']))
            ->assertOk()
            ->assertSee($po->nomor_po);

        $this->actingAs($admin)
            ->get(route('purchase-order.index', ['status' => 'diterima']))
            ->assertOk()
            ->assertSee('Belum ada Purchase Order')
            ->assertDontSee($po->nomor_po);
    }

    public function test_create_form_offers_only_eligible_barang_valid_transactions_and_accurate_remaining_qty(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Terpilih']);

        $eligible = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Barang Valid');
        $jasaValid = $this->createTransaction($admin, 'jasa', 'valid', 'Proyek Jasa Valid');
        $barangDraft = $this->createTransaction($admin, 'barang', 'draft', 'Proyek Barang Draft');

        $detail = $this->addSelectedOfferDetail($eligible, $vendor, 'Printer Laser', 10, '200000.00');

        app(PurchaseOrderService::class)->create($eligible, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 3],
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create'))
            ->assertOk()
            ->assertSee('Proyek Barang Valid')
            ->assertDontSee('Proyek Jasa Valid')
            ->assertDontSee('Proyek Barang Draft');

        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create', ['transaksi' => $jasaValid->id_transaksi]))
            ->assertOk()
            ->assertSee('tidak memenuhi syarat penerbitan PO');

        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create', ['transaksi' => $eligible->id_transaksi]))
            ->assertOk()
            ->assertSee('PT Vendor Terpilih')
            ->assertSee('Printer Laser')
            ->assertSee('Rp200.000,00')
            ->assertSee('10 unit')
            ->assertSee('3 unit')
            ->assertSee('7 unit');
    }

    public function test_admin_html_form_submission_enforces_backend_rules_and_displays_immutable_detail_page(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Utama']);
        $transaksi = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Jaringan');
        $detail = $this->addSelectedOfferDetail($transaksi, $vendor, 'Switch Gigabit', 5, '500000.00');

        $this->actingAs($admin)
            ->from(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 6],
                ],
            ])
            ->assertRedirect(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertSessionHasErrors('items.0.jumlah_pesan');

        $this->assertDatabaseCount('purchase_order', 0);

        $response = $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'nomor_po' => 'GFM/PO/2026/999',
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 3],
                ],
            ]);

        $po = PurchaseOrder::query()->sole();
        $this->assertSame('GFM/PO/2026/001', $po->nomor_po);

        $response->assertRedirect(route('purchase-order.show', $po))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertSee('GFM/PO/2026/001')
            ->assertSee('Diterbitkan')
            ->assertSee('PT Vendor Utama')
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Switch Gigabit')
            ->assertSee('3 unit')
            ->assertSee('Rp500.000,00')
            ->assertSee('Rp1.500.000,00')
            ->assertSee('tidak dapat diubah atau dihapus')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false);
    }

    public function test_non_admin_cannot_access_admin_po_create_page(): void
    {
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $this->actingAs($director)->get(route('administrasi.purchase-order.create'))->assertForbidden();
        $this->actingAs($field)->get(route('administrasi.purchase-order.create'))->assertForbidden();
    }

    public function test_create_form_defaults_quantity_to_remaining_and_hides_fully_allocated_transactions(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Sumber Stok']);

        $fullyAllocated = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Sudah Penuh');
        $fullDetail = $this->addSelectedOfferDetail($fullyAllocated, $vendor, 'Kabel LAN', 5, '100000.00');
        app(PurchaseOrderService::class)->create($fullyAllocated, $admin, [
            ['id_detail_pengadaan' => $fullDetail->id_detail_pengadaan, 'jumlah_pesan' => 5],
        ]);

        $partiallyAllocated = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Masih Sebagian');
        $partialDetail = $this->addSelectedOfferDetail($partiallyAllocated, $vendor, 'Access Point', 10, '250000.00');
        app(PurchaseOrderService::class)->create($partiallyAllocated, $admin, [
            ['id_detail_pengadaan' => $partialDetail->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);

        // Selector hides fully allocated transaction and keeps partially allocated transaction selectable
        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create'))
            ->assertOk()
            ->assertSee('Proyek Masih Sebagian')
            ->assertDontSee('Proyek Sudah Penuh');

        // Direct query for fully allocated transaction shows clear notice
        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create', ['transaksi' => $fullyAllocated->id_transaksi]))
            ->assertOk()
            ->assertSee('sudah terpenuhi dalam Purchase Order yang ada');

        // Loading partially allocated transaction defaults quantity input to remaining (6)
        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create', ['transaksi' => $partiallyAllocated->id_transaksi]))
            ->assertOk()
            ->assertSee('10 unit')
            ->assertSee('4 unit')
            ->assertSee('6 unit')
            ->assertSee('id="qty_'.$partialDetail->id_detail_pengadaan.'"', false)
            ->assertSee('value="6"', false);
    }

    public function test_partial_ordering_and_stale_form_over_order_protection(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Parsial']);
        $transaksi = $this->createTransaction($admin, 'barang', 'valid', 'Proyek Parsial Stale');
        $detail = $this->addSelectedOfferDetail($transaksi, $vendor, 'Monitor 24 Inch', 10, '1500000.00');

        // Partial order: Admin reduces default 10 down to 4
        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Another PO consumes 5 more units before a stale form submits 6
        app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 5],
        ]);

        // Stale form submission requesting 6 (only 1 remaining) is rejected by backend
        $this->actingAs($admin)
            ->from(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 6],
                ],
            ])
            ->assertRedirect(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertSessionHasErrors('items.0.jumlah_pesan');

        // Consuming the final 1 unit succeeds and removes the transaction from selector
        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('administrasi.purchase-order.create'))
            ->assertOk()
            ->assertDontSee('Proyek Parsial Stale');

        // Stale form submitting after transaction is fully allocated (0 remaining) is safely rejected
        $this->actingAs($admin)
            ->from(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $vendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertRedirect(route('administrasi.purchase-order.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertSessionHasErrors('items.0.jumlah_pesan');
    }
}
