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
use App\Services\Procurement\PurchaseOrderReadService;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Tests\TestCase;

class PurchaseOrderAuthorizationTest extends TestCase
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
     * @return array{admin:User, director:User, field:User, transaksi:TransaksiPengadaan, detail:DetailPengadaan, vendor:Vendor, po:PurchaseOrder}
     */
    private function seedIssuedPo(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Operasional']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Pengadaan Perangkat Kantor',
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
            'nama_kebutuhan' => 'Laptop Kerja',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'RAM 16GB SSD 512GB',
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

        return compact('admin', 'director', 'field', 'transaksi', 'detail', 'vendor', 'po');
    }

    public function test_policy_enforces_exact_role_capabilities_for_purchase_orders(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'po' => $po] = $this->seedIssuedPo();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', PurchaseOrder::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $po));
        $this->assertTrue(Gate::forUser($admin)->allows('viewFinancials', $po));
        $this->assertTrue(Gate::forUser($admin)->allows('create', PurchaseOrder::class));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $po));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $po));

        $this->assertTrue(Gate::forUser($director)->allows('viewAny', PurchaseOrder::class));
        $this->assertTrue(Gate::forUser($director)->allows('view', $po));
        $this->assertTrue(Gate::forUser($director)->allows('viewFinancials', $po));
        $this->assertFalse(Gate::forUser($director)->allows('create', PurchaseOrder::class));
        $this->assertFalse(Gate::forUser($director)->allows('update', $po));
        $this->assertFalse(Gate::forUser($director)->allows('delete', $po));

        $this->assertTrue(Gate::forUser($field)->allows('viewAny', PurchaseOrder::class));
        $this->assertTrue(Gate::forUser($field)->allows('view', $po));
        $this->assertFalse(Gate::forUser($field)->allows('viewFinancials', $po));
        $this->assertFalse(Gate::forUser($field)->allows('create', PurchaseOrder::class));
        $this->assertFalse(Gate::forUser($field)->allows('update', $po));
        $this->assertFalse(Gate::forUser($field)->allows('delete', $po));
    }

    public function test_guest_cannot_read_or_create_purchase_orders_and_is_redirected_to_login(): void
    {
        ['transaksi' => $transaksi, 'detail' => $detail, 'po' => $po] = $this->seedIssuedPo();

        $this->get(route('purchase-order.index'))->assertRedirect(route('login'));
        $this->get(route('purchase-order.show', $po))->assertRedirect(route('login'));
        $this->post(route('administrasi.purchase-order.store', $transaksi), [
            'items' => [
                ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
            ],
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('purchase_order', 1);
    }

    public function test_admin_can_create_and_read_purchase_orders_with_financial_fields(): void
    {
        ['admin' => $admin, 'transaksi' => $transaksi, 'detail' => $detail, 'po' => $po] = $this->seedIssuedPo();

        $this->actingAs($admin)
            ->getJson(route('purchase-order.index'))
            ->assertOk()
            ->assertJsonPath('data.0.nomor_po', $po->nomor_po)
            ->assertJsonPath('data.0.total_nilai', '500002.00');

        $this->actingAs($admin)
            ->getJson(route('purchase-order.show', $po))
            ->assertOk()
            ->assertJsonPath('nomor_po', $po->nomor_po)
            ->assertJsonPath('total_nilai', '500002.00')
            ->assertJsonPath('details.0.harga_beli', '125000.50')
            ->assertJsonPath('details.0.subtotal', '500002.00');

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/002');
    }

    public function test_director_can_read_po_with_financials_but_cannot_create_po(): void
    {
        ['director' => $director, 'transaksi' => $transaksi, 'detail' => $detail, 'po' => $po] = $this->seedIssuedPo();

        $this->actingAs($director)
            ->getJson(route('purchase-order.index'))
            ->assertOk()
            ->assertJsonPath('data.0.nomor_po', $po->nomor_po)
            ->assertJsonPath('data.0.total_nilai', '500002.00');

        $this->actingAs($director)
            ->getJson(route('purchase-order.show', $po))
            ->assertOk()
            ->assertJsonPath('nomor_po', $po->nomor_po)
            ->assertJsonPath('total_nilai', '500002.00')
            ->assertJsonPath('details.0.harga_beli', '125000.50')
            ->assertJsonPath('details.0.subtotal', '500002.00');

        $this->actingAs($director)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($director)
            ->postJson(route('administrasi.purchase-order.store', 999999), [])
            ->assertForbidden();

        $this->assertDatabaseCount('purchase_order', 1);
    }

    public function test_field_staff_can_read_only_operational_po_fields_and_cannot_create_po(): void
    {
        ['field' => $field, 'transaksi' => $transaksi, 'detail' => $detail, 'vendor' => $vendor, 'po' => $po] = $this->seedIssuedPo();

        $indexResponse = $this->actingAs($field)
            ->getJson(route('purchase-order.index'))
            ->assertOk()
            ->assertJsonPath('data.0.nomor_po', $po->nomor_po)
            ->assertJsonPath('data.0.tanggal_po', '2026-12-15')
            ->assertJsonPath('data.0.vendor.nama_vendor', $vendor->nama_vendor)
            ->assertJsonMissingPath('data.0.total_nilai');

        $showResponse = $this->actingAs($field)
            ->getJson(route('purchase-order.show', $po))
            ->assertOk()
            ->assertJsonPath('nomor_po', $po->nomor_po)
            ->assertJsonPath('tanggal_po', '2026-12-15')
            ->assertJsonPath('vendor.nama_vendor', $vendor->nama_vendor)
            ->assertJsonPath('details.0.nama_barang', 'Laptop Kerja')
            ->assertJsonPath('details.0.spesifikasi', 'RAM 16GB SSD 512GB')
            ->assertJsonPath('details.0.jumlah_pesan', 4)
            ->assertJsonPath('details.0.satuan', 'unit')
            ->assertJsonMissingPath('total_nilai')
            ->assertJsonMissingPath('details.0.harga_beli')
            ->assertJsonMissingPath('details.0.subtotal');

        foreach ([$indexResponse->getContent(), $showResponse->getContent()] as $rawJson) {
            foreach ([
                'harga_beli',
                'subtotal',
                'total_nilai',
                'harga_jual',
                'persentase_markup',
                'margin',
                'total_harga_beli',
                'total_harga_jual',
                '125000.50',
                '500002.00',
                '1375005.50',
            ] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, (string) $rawJson);
            }
        }

        $this->actingAs($field)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($field)
            ->postJson(route('administrasi.purchase-order.store', 999999), [])
            ->assertForbidden();

        $this->assertDatabaseCount('purchase_order', 1);
    }

    public function test_field_staff_projection_excludes_financial_columns_from_sql_models_relations_and_serialization(): void
    {
        ['field' => $field, 'po' => $po] = $this->seedIssuedPo();
        $reader = app(PurchaseOrderReadService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $projected = $reader->loadFor($po, $field);

        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();

        foreach ($queries as $entry) {
            $sql = strtolower($entry['query']);
            $this->assertStringNotContainsString('harga_beli', $sql);
            $this->assertStringNotContainsString('total_harga_beli', $sql);
            $this->assertStringNotContainsString('total_harga_jual', $sql);
            $this->assertStringNotContainsString('persentase_markup', $sql);
        }

        $serialized = json_encode($projected->toArray(), JSON_THROW_ON_ERROR);
        foreach (['harga_beli', 'harga_jual', 'persentase_markup', 'total_harga_beli', 'total_harga_jual', '125000.50'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $serialized);
        }

        $detail = $projected->details->sole();
        $this->assertArrayNotHasKey('harga_beli', $detail->getAttributes());
        $this->assertFalse($detail->relationLoaded('detailPengadaan'));
        $this->assertArrayNotHasKey('total_harga_beli', $projected->transaksi->getAttributes());
        $this->assertArrayNotHasKey('total_harga_jual', $projected->transaksi->getAttributes());
        $this->assertArrayNotHasKey('persentase_markup', $projected->transaksi->getAttributes());

        $this->expectException(LogicException::class);
        $detail->subtotalCents();
    }
}
