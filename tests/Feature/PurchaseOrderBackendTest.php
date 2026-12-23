<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Exceptions\Procurement\PurchaseOrderConcurrencyException;
use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderNumberGenerator;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use LogicException;
use PDOException;
use RuntimeException;
use Tests\Support\FakePurchaseOrderNumberGenerator;
use Tests\TestCase;

class PurchaseOrderBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        PurchaseOrder::flushEventListeners();
        DetailPurchaseOrder::flushEventListeners();
        PurchaseOrder::clearBootedModels();
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function adminUser(): User
    {
        return User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
    }

    /**
     * @return array{transaksi:TransaksiPengadaan, kontrak:Kontrak}
     */
    private function createProcurement(
        User $admin,
        string $jenis = 'barang',
        ?string $contractStatus = 'valid',
        ?string $tanggalValidasi = '2026-12-01'
    ): array {
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => $jenis,
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);

        $kontrak = null;

        if ($contractStatus !== null) {
            $kontrak = Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $contractStatus,
                'tanggal_validasi' => $contractStatus === 'valid' ? $tanggalValidasi : null,
            ]);
        }

        return ['transaksi' => $transaksi, 'kontrak' => $kontrak];
    }

    private function addBarangDetailWithSelectedVendor(
        TransaksiPengadaan $transaksi,
        Vendor $vendor,
        int $jumlah = 10,
        string $hargaBeli = '100000.00',
        string $nama = 'Laptop Kerja',
        ?string $spesifikasi = 'RAM 16GB SSD 512GB',
        string $satuan = 'unit'
    ): DetailPengadaan {
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => $nama,
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => $spesifikasi,
            'jumlah' => $jumlah,
            'satuan' => $satuan,
            'harga_beli' => $hargaBeli,
            'persentase_markup' => '10.00',
            'harga_jual' => TransaksiPengadaan::calculateUnitSellingPrice((float) $hargaBeli, 10.0),
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => $hargaBeli,
            'jumlah_ditawarkan' => $jumlah,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        return $detail;
    }

    public function test_service_procurement_transaction_is_rejected(): void
    {
        $admin = $this->adminUser();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'jasa', 'valid');
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'posisi_tenaga_kerja' => 'Teknisi Lapangan',
            'jumlah' => 2,
            'harga_beli' => '500000.00',
        ]);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('purchase_order');

        $this->assertDatabaseCount('purchase_order', 0);
        $this->assertDatabaseCount('detail_purchase_order', 0);
    }

    public function test_non_valid_and_missing_contracts_are_rejected(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();

        foreach ([null, 'draft', 'diajukan', 'ditolak', 'disetujui', 'dibatalkan'] as $status) {
            ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', $status);
            $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor);

            $this->actingAs($admin)
                ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                    'items' => [
                        ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                    ],
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('purchase_order');
        }

        ['transaksi' => $missingValidationDate] = $this->createProcurement($admin, 'barang', 'valid', null);
        $detail = $this->addBarangDetailWithSelectedVendor($missingValidationDate, $vendor);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $missingValidationDate), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('purchase_order');

        $this->assertDatabaseCount('purchase_order', 0);
    }

    public function test_valid_contract_can_issue_po_without_invoice_or_client_payment(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 10, '125000.50');

        $this->assertDatabaseCount('invoice', 0);
        $this->assertDatabaseCount('pembayaran', 0);

        $response = $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/001')
            ->assertJsonPath('tanggal_po', '2026-12-15')
            ->assertJsonPath('status_po', 'diterbitkan')
            ->assertJsonPath('id_vendor', $vendor->id_vendor)
            ->assertJsonPath('id_pengguna', $admin->id_pengguna)
            ->assertJsonPath('total_nilai', '500002.00')
            ->assertJsonPath('details.0.subtotal', '500002.00');

        $po = PurchaseOrder::query()->with('details')->sole();
        $this->assertSame('diterbitkan', $po->status_po);
        $this->assertSame('500002.00', $po->totalNilai());
        $this->assertSame('125000.50', $po->details->first()->harga_beli);
    }

    public function test_unselected_vendor_and_detail_without_selected_offer_are_rejected(): void
    {
        $admin = $this->adminUser();
        $selectedVendor = Vendor::factory()->create();
        $otherVendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');

        $detailWithOffer = $this->addBarangDetailWithSelectedVendor($transaksi, $selectedVendor, 5, '50000.00');
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detailWithOffer->id_detail_pengadaan,
            'id_vendor' => $otherVendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '45000.00',
            'jumlah_ditawarkan' => 5,
            'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
        ]);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'id_vendor' => $otherVendor->id_vendor,
                'items' => [
                    ['id_detail_pengadaan' => $detailWithOffer->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_vendor');

        $detailWithoutSelectedOffer = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 5,
            'harga_beli' => '50000.00',
        ]);
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detailWithoutSelectedOffer->id_detail_pengadaan,
            'id_vendor' => $otherVendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '50000.00',
            'jumlah_ditawarkan' => 5,
            'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
        ]);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailWithoutSelectedOffer->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.id_detail_pengadaan');

        $this->assertDatabaseCount('purchase_order', 0);
    }

    public function test_single_po_cannot_mix_items_from_different_selected_vendors(): void
    {
        $admin = $this->adminUser();
        $vendorA = Vendor::factory()->create();
        $vendorB = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');

        $detailA = $this->addBarangDetailWithSelectedVendor($transaksi, $vendorA, 5, '100000.00', 'Barang A');
        $detailB = $this->addBarangDetailWithSelectedVendor($transaksi, $vendorB, 5, '200000.00', 'Barang B');

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 2],
                    ['id_detail_pengadaan' => $detailB->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.1.id_detail_pengadaan');

        $this->assertDatabaseCount('purchase_order', 0);
        $this->assertDatabaseCount('detail_purchase_order', 0);
    }

    public function test_multiple_pos_across_vendors_and_split_quantities_work_until_limit_and_reject_excess(): void
    {
        $admin = $this->adminUser();
        $vendorA = Vendor::factory()->create();
        $vendorB = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');

        $detailA = $this->addBarangDetailWithSelectedVendor($transaksi, $vendorA, 10, '100000.00', 'Printer');
        $detailB = $this->addBarangDetailWithSelectedVendor($transaksi, $vendorB, 5, '250000.00', 'Scanner');

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 6],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/001')
            ->assertJsonPath('id_vendor', $vendorA->id_vendor);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailB->id_detail_pengadaan, 'jumlah_pesan' => 5],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/002')
            ->assertJsonPath('id_vendor', $vendorB->id_vendor);

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 4],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/003');

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detailA->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.jumlah_pesan');

        $this->assertDatabaseCount('purchase_order', 3);
        $this->assertSame(10, (int) DetailPurchaseOrder::query()->where('id_detail_pengadaan', $detailA->id_detail_pengadaan)->sum('jumlah_pesan'));
    }

    public function test_client_input_cannot_manipulate_prices_item_fields_creator_number_or_status(): void
    {
        $admin = $this->adminUser();
        $otherUser = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor(
            $transaksi,
            $vendor,
            8,
            '350000.00',
            'Monitor IPS',
            '27 inch 4K',
            'unit'
        );

        $response = $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'id_pengguna' => $otherUser->id_pengguna,
                'nomor_po' => 'GFM/PO/2026/999',
                'tanggal_po' => '2020-01-01',
                'status_po' => 'diterima',
                'total_nilai' => '1.00',
                'items' => [
                    [
                        'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                        'jumlah_pesan' => 3,
                        'nama_barang' => 'Barang Palsu',
                        'spesifikasi' => 'Spek Palsu',
                        'satuan' => 'lusin',
                        'harga_beli' => '1.00',
                        'subtotal' => '3.00',
                    ],
                ],
            ]);

        $response->assertCreated();

        $po = PurchaseOrder::query()->with('details')->sole();
        $line = $po->details->sole();

        $this->assertSame($admin->id_pengguna, $po->id_pengguna);
        $this->assertSame($vendor->id_vendor, $po->id_vendor);
        $this->assertSame('GFM/PO/2026/001', $po->nomor_po);
        $this->assertSame('2026-12-15', $po->tanggal_po->toDateString());
        $this->assertSame('diterbitkan', $po->status_po);
        $this->assertSame('Monitor IPS', $line->nama_barang);
        $this->assertSame('27 inch 4K', $line->spesifikasi);
        $this->assertSame('unit', $line->satuan);
        $this->assertSame('350000.00', $line->harga_beli);
        $this->assertSame('1050000.00', $line->subtotal());
        $this->assertSame('1050000.00', $po->totalNilai());
    }

    public function test_po_number_resets_per_jakarta_year_supports_four_digits_and_ignores_non_numeric_history(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 100, '10000.00');

        for ($i = 1; $i <= 55; $i++) {
            PurchaseOrder::create([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_vendor' => $vendor->id_vendor,
                'id_pengguna' => $admin->id_pengguna,
                'nomor_po' => 'GFM/PO/2026/LEGACY-HIST-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'tanggal_po' => '2026-12-01',
                'status_po' => 'diterbitkan',
            ]);
        }

        PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => 'GFM/PO/2026/999',
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-31 23:59:59', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/1000')
            ->assertJsonPath('tanggal_po', '2026-12-31');

        Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:00', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2027/001')
            ->assertJsonPath('tanggal_po', '2027-01-01');
    }

    public function test_issued_po_and_details_cannot_be_edited_or_deleted_and_mutation_routes_do_not_exist(): void
    {
        foreach ([
            'administrasi.purchase-order.edit',
            'administrasi.purchase-order.update',
            'administrasi.purchase-order.destroy',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), 'Route tidak seharusnya ada: '.$routeName);
        }

        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 5, '50000.00');

        $po = app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
        ]);
        $line = $po->details->sole();

        try {
            $po->update(['nomor_po' => 'GFM/PO/2026/888']);
            $this->fail('PO yang sudah diterbitkan tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame('GFM/PO/2026/001', $po->fresh()->nomor_po);
        }

        try {
            $po->delete();
            $this->fail('PO yang sudah diterbitkan tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('purchase_order', ['id_po' => $po->id_po]);
        }

        try {
            $line->update(['jumlah_pesan' => 5]);
            $this->fail('Detail PO yang sudah diterbitkan tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame(2, $line->fresh()->jumlah_pesan);
        }

        try {
            $line->delete();
            $this->fail('Detail PO yang sudah diterbitkan tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('detail_purchase_order', ['id_detail_po' => $line->id_detail_po]);
        }

        // Phase 8 status transition diterbitkan -> diterima remains allowed.
        $po->refresh()->update(['status_po' => PurchaseOrder::STATUS_DITERIMA]);
        $this->assertSame('diterima', $po->fresh()->status_po);
    }

    public function test_detail_creation_failure_rolls_back_entire_po_without_partial_records(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 5, '50000.00');

        DetailPurchaseOrder::creating(function (): void {
            throw new RuntimeException('forced detail failure');
        });

        try {
            app(PurchaseOrderService::class)->create($transaksi, $admin, [
                ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
            ]);
            $this->fail('Seharusnya transaksi dibatalkan saat detail PO gagal dibuat.');
        } catch (RuntimeException $exception) {
            $this->assertSame('forced detail failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('purchase_order', 0);
        $this->assertDatabaseCount('detail_purchase_order', 0);
    }

    public function test_po_number_collision_retries_and_exhaustion_returns_safe_conflict(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 10, '50000.00');

        PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => 'GFM/PO/2026/001',
            'tanggal_po' => '2026-12-15',
            'status_po' => 'diterbitkan',
        ]);

        $this->app->instance(PurchaseOrderNumberGenerator::class, new FakePurchaseOrderNumberGenerator([
            'GFM/PO/2026/001',
            'GFM/PO/2026/002',
        ]));

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/002');

        $this->app->instance(PurchaseOrderNumberGenerator::class, new FakePurchaseOrderNumberGenerator(
            array_fill(0, 5, 'GFM/PO/2026/001')
        ));

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Nomor Purchase Order gagal dialokasikan. Silakan coba lagi.');

        $this->assertDatabaseCount('purchase_order', 2);
        $this->assertDatabaseCount('detail_purchase_order', 1);
    }

    public function test_deadlock_retries_once_and_repeated_lock_timeout_stops_with_safe_message(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 10, '50000.00');

        $calls = 0;
        PurchaseOrder::creating(function () use (&$calls): void {
            $calls++;
            if ($calls === 1) {
                throw new DeadlockException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found');
            }
        });

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_po', 'GFM/PO/2026/001');

        $this->assertSame(2, $calls);

        PurchaseOrder::flushEventListeners();
        PurchaseOrder::clearBootedModels();
        $timeoutCalls = 0;
        PurchaseOrder::creating(function () use (&$timeoutCalls): void {
            $timeoutCalls++;
            $pdo = new PDOException('SQLSTATE[HY000]: General error: 1205 Lock wait timeout exceeded', 1205);
            $pdo->errorInfo = ['HY000', 1205, 'Lock wait timeout exceeded'];
            throw new QueryException('mysql', 'insert into `purchase_order` values (?)', [], $pdo);
        });

        $response = $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ]);

        $response->assertStatus(409);
        $message = (string) $response->json('message');
        $this->assertSame(3, $timeoutCalls);
        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('1205', $message);
        $this->assertDatabaseCount('purchase_order', 1);
    }

    public function test_interleaved_over_ordering_is_blocked_by_post_insert_invariant_and_rolled_back(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 10, '50000.00');

        // Simulasikan pemesanan 6 unit yang masuk tepat sebelum detail PO kedua disimpan.
        $injected = false;
        DetailPurchaseOrder::creating(function () use (&$injected, $transaksi, $vendor, $admin, $detail): void {
            if ($injected) {
                return;
            }
            $injected = true;

            $competingPoId = DB::table('purchase_order')->insertGetId([
                'id_transaksi' => $transaksi->id_transaksi,
                'id_vendor' => $vendor->id_vendor,
                'id_pengguna' => $admin->id_pengguna,
                'nomor_po' => 'GFM/PO/2026/099',
                'tanggal_po' => '2026-12-15',
                'status_po' => 'diterbitkan',
            ]);

            DB::table('detail_purchase_order')->insert([
                'id_po' => $competingPoId,
                'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                'nama_barang' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah_pesan' => 6,
                'satuan' => $detail->satuan,
                'harga_beli' => $detail->harga_beli,
            ]);
        });

        $this->actingAs($admin)
            ->postJson(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 6],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.jumlah_pesan');

        // Karena seluruh transaksi di-rollback, tidak ada baris PO yang melampaui batas.
        $this->assertLessThanOrEqual(
            10,
            (int) DetailPurchaseOrder::query()->where('id_detail_pengadaan', $detail->id_detail_pengadaan)->sum('jumlah_pesan')
        );
    }

    public function test_non_concurrency_query_error_is_not_retried_or_hidden(): void
    {
        $admin = $this->adminUser();
        $vendor = Vendor::factory()->create();
        ['transaksi' => $transaksi] = $this->createProcurement($admin, 'barang', 'valid');
        $detail = $this->addBarangDetailWithSelectedVendor($transaksi, $vendor, 5, '50000.00');

        $calls = 0;
        PurchaseOrder::creating(function () use (&$calls): void {
            $calls++;
            $pdo = new PDOException('SQLSTATE[42000]: Syntax error', 1064);
            $pdo->errorInfo = ['42000', 1064, 'Syntax error'];
            throw new QueryException('mysql', 'insert into `purchase_order`', [], $pdo);
        });

        try {
            app(PurchaseOrderService::class)->create($transaksi, $admin, [
                ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 1],
            ]);
            $this->fail('Kesalahan query non-concurrency harus diteruskan.');
        } catch (QueryException $exception) {
            $this->assertNotInstanceOf(PurchaseOrderConcurrencyException::class, $exception);
        }

        $this->assertSame(1, $calls);
        $this->assertDatabaseCount('purchase_order', 0);
    }
}
