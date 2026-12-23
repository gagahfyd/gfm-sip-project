<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Dashboard\AdminDashboardService;
use App\Services\Dashboard\DirectorDashboardService;
use App\Services\Dashboard\FieldDashboardService;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Receiving\GoodsReceivingService;
use App\Services\Workforce\PenempatanSdmService;
use App\Services\Workforce\PksService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_all_three_dashboards_handle_empty_database_cleanly(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $adminData = $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->viewData('dashboard');

        $this->assertSame(0, $adminData['kpis']['transaksi_total']);
        $this->assertSame('0.00', $adminData['financials']['nilai_kontrak_valid']);
        $this->assertSame('0.00', $adminData['financials']['sisa_piutang_invoice']);
        $this->assertCount(0, $adminData['lists']['recent_transactions']);

        $directorData = $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->viewData('dashboard');

        $this->assertSame(0, $directorData['kpis']['kontrak_menunggu_persetujuan']);
        $this->assertArrayNotHasKey('kontrak_draft', $directorData['kpis']);
        $this->assertSame('0.00', $directorData['financials']['total_tagihan_invoice']);
        $this->assertCount(0, $directorData['lists']['pending_contract_approvals']);

        $fieldData = $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->viewData('dashboard');

        $this->assertSame(0, $fieldData['kpis']['po_perlu_diterima']);
        $this->assertArrayNotHasKey('financials', $fieldData);
        $this->assertCount(0, $fieldData['lists']['pending_purchase_orders']);
    }

    public function test_role_dashboards_compute_exact_aggregates_bounds_and_strict_isolation(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Dashboard']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Dashboard']);

        // 1) Goods transaction with VALID contract, 2 POs (1 received w/ discrepancy, 1 pending), partial invoice
        $txGoodsValid = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Barang Valid',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);
        $kontrakGoodsValid = Kontrak::factory()->create([
            'id_transaksi' => $txGoodsValid->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);
        Invoice::create([
            'id_kontrak' => $kontrakGoodsValid->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/001',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => '1100000.00',
            'total_terbayar' => '400000.00',
            'status_invoice' => 'dibayar_sebagian',
        ]);

        $detailBarang = DetailPengadaan::factory()->create([
            'id_transaksi' => $txGoodsValid->id_transaksi,
            'nama_kebutuhan' => 'Router Core',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => '10G SFP+',
            'jumlah' => 10,
            'satuan' => 'unit',
            'harga_beli' => '100000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '110000.00',
        ]);
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detailBarang->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '100000.00',
            'jumlah_ditawarkan' => 10,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $poService = app(PurchaseOrderService::class);
        $poReceived = $poService->create($txGoodsValid, $admin, [
            ['id_detail_pengadaan' => $detailBarang->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);
        $poPending = $poService->create($txGoodsValid, $admin, [
            ['id_detail_pengadaan' => $detailBarang->id_detail_pengadaan, 'jumlah_pesan' => 3],
        ]);

        app(GoodsReceivingService::class)->record($poReceived, $field, [
            'nomor_surat_jalan' => 'SJ-DASH-01',
            'tanggal_terima' => '2026-12-10',
            'details' => [
                [
                    'id_detail_po' => $poReceived->details->sole()->id_detail_po,
                    'jumlah_diterima' => 3,
                    'kondisi_barang' => '1 unit kurang',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [
                        [
                            'jenis_ketidaksesuaian' => Ketidaksesuaian::JENIS_KURANG_JUMLAH,
                            'jumlah_bermasalah' => 1,
                            'deskripsi' => 'Kurang 1 router.',
                        ],
                    ],
                ],
            ],
        ]);

        // 2) Service transaction with VALID contract, paid invoice, 2 PKS (1 signed + active placement, 1 waiting)
        $txServiceValid = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => 'Proyek Jasa Valid',
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.00',
        ]);
        $kontrakServiceValid = Kontrak::factory()->create([
            'id_transaksi' => $txServiceValid->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);
        Invoice::create([
            'id_kontrak' => $kontrakServiceValid->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/002',
            'tanggal_terbit' => '2026-12-03',
            'total_tagihan' => '2200000.00',
            'total_terbayar' => '2200000.00',
            'status_invoice' => 'lunas',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $txServiceValid->id_transaksi,
            'posisi_tenaga_kerja' => 'Engineer',
            'jumlah' => 2,
        ]);

        $worker1 = TenagaKerja::create(['nama' => 'Pekerja Aktif', 'keahlian' => 'IT', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $worker2 = TenagaKerja::create(['nama' => 'Pekerja Menunggu', 'keahlian' => 'IT', 'status' => TenagaKerja::STATUS_TERSEDIA]);

        $pksService = app(PksService::class);
        $pksSigned = $pksService->create($txServiceValid, ['id_tenaga_kerja' => $worker1->id_tenaga_kerja]);
        $pksSigned = $pksService->markWaitingSignature($pksSigned);
        $pksSigned = $pksService->uploadSignedDocument($pksSigned, UploadedFile::fake()->create('pks.pdf', 80, 'application/pdf'));

        $pksWaiting = $pksService->create($txServiceValid, ['id_tenaga_kerja' => $worker2->id_tenaga_kerja]);
        $pksService->markWaitingSignature($pksWaiting);

        $placementService = app(PenempatanSdmService::class);
        $placement = $placementService->create($pksSigned, [
            'posisi_pekerjaan' => 'Engineer',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-15',
        ]);
        $placementService->activate($placement);

        // 3..6) Four more transactions covering draft, diajukan, ditolak, disetujui contracts (total 6 transactions -> tests top-5 bound!)
        $extraStatuses = ['draft', 'diajukan', 'ditolak', 'disetujui'];
        $draftKontrak = null;
        $diajukanKontrak = null;
        foreach ($extraStatuses as $idx => $status) {
            $tx = TransaksiPengadaan::factory()->create([
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'jenis_pengadaan' => $idx % 2 === 0 ? 'barang' : 'jasa',
                'nama_proyek' => "Proyek Status {$status}",
                'total_harga_jual' => '500000.00',
            ]);
            $k = Kontrak::factory()->create([
                'id_transaksi' => $tx->id_transaksi,
                'status_kontrak' => $status,
                'tanggal_pengajuan' => $status === 'diajukan' ? '2026-12-12' : null,
            ]);
            if ($status === 'draft') {
                $draftKontrak = $k;
            }
            if ($status === 'diajukan') {
                $diajukanKontrak = $k;
            }
        }

        // --- Admin Dashboard Verification ---
        $adminData = $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->viewData('dashboard');

        $this->assertSame(6, $adminData['kpis']['transaksi_total']);
        $this->assertSame(3, $adminData['kpis']['transaksi_barang']);
        $this->assertSame(3, $adminData['kpis']['transaksi_jasa']);
        $this->assertSame(1, $adminData['kpis']['kontrak_draft']);
        $this->assertSame(1, $adminData['kpis']['kontrak_diajukan']);
        $this->assertSame(1, $adminData['kpis']['kontrak_ditolak']);
        $this->assertSame(1, $adminData['kpis']['kontrak_disetujui']);
        $this->assertSame(2, $adminData['kpis']['kontrak_valid']);
        $this->assertSame(0, $adminData['kpis']['kontrak_dibatalkan']);
        $this->assertCount(12, $adminData['charts']['transaksi_bulanan']);
        $this->assertSame(3, $adminData['charts']['transaksi_bulanan'][11]['barang']);
        $this->assertSame(3, $adminData['charts']['transaksi_bulanan'][11]['jasa']);
        $this->assertSame(0, $adminData['charts']['transaksi_bulanan'][0]['barang']);
        $this->assertSame(0, $adminData['charts']['transaksi_bulanan'][0]['jasa']);
        $this->assertSame(1, $adminData['kpis']['invoice_belum_lunas']);
        $this->assertSame(1, $adminData['kpis']['invoice_lunas']);
        $this->assertSame(1, $adminData['kpis']['po_diterbitkan']);
        $this->assertSame(1, $adminData['kpis']['po_diterima']);
        $this->assertSame(1, $adminData['kpis']['penerimaan_total']);
        $this->assertSame(1, $adminData['kpis']['ketidaksesuaian_terbuka']);
        $this->assertSame(1, $adminData['kpis']['pks_menunggu_tanda_tangan']);
        $this->assertSame(1, $adminData['kpis']['pks_ditandatangani']);
        $this->assertSame(1, $adminData['kpis']['penempatan_berlangsung']);

        $this->assertSame('3300000.00', $adminData['financials']['nilai_kontrak_valid']);
        $this->assertSame('3300000.00', $adminData['financials']['total_tagihan_invoice']);
        $this->assertSame('2600000.00', $adminData['financials']['total_terbayar_invoice']);
        $this->assertSame('700000.00', $adminData['financials']['sisa_piutang_invoice']);

        // Bounded at max 5 items even though 6 transactions exist
        $this->assertCount(5, $adminData['lists']['recent_transactions']);
        $this->assertCount(2, $adminData['lists']['actionable_contracts']);
        $this->assertCount(1, $adminData['lists']['unpaid_invoices']);
        $this->assertCount(1, $adminData['lists']['open_discrepancies']);
        $this->assertCount(1, $adminData['lists']['workforce_attention']);

        // --- Director Dashboard Verification ---
        $directorData = $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->viewData('dashboard');

        $this->assertArrayNotHasKey('kontrak_draft', $directorData['kpis']);
        $this->assertSame(1, $directorData['kpis']['kontrak_menunggu_persetujuan']);
        $this->assertSame(2, $directorData['kpis']['kontrak_valid']);
        $this->assertSame('3300000.00', $directorData['financials']['nilai_kontrak_valid']);
        $this->assertSame('700000.00', $directorData['financials']['sisa_piutang_invoice']);

        $pendingApprovals = $directorData['lists']['pending_contract_approvals'];
        $this->assertCount(1, $pendingApprovals);
        $this->assertSame($diajukanKontrak->id_kontrak, $pendingApprovals->first()->id_kontrak);

        // Draft contract is completely excluded from Director's recent_transactions eager load
        $draftTxRow = $directorData['lists']['recent_transactions']
            ->firstWhere('id_transaksi', $draftKontrak->id_transaksi);
        $this->assertNotNull($draftTxRow);
        $this->assertNull($draftTxRow->kontrak);

        // --- Field Receiver Dashboard & SQL Isolation Verification ---
        DB::flushQueryLog();
        DB::enableQueryLog();

        $fieldData = $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->viewData('dashboard');

        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        $this->assertSame(1, $fieldData['kpis']['po_perlu_diterima']);
        $this->assertSame(1, $fieldData['kpis']['po_sudah_diterima']);
        $this->assertSame(1, $fieldData['kpis']['penerimaan_total']);
        $this->assertSame(1, $fieldData['kpis']['penerimaan_ketidaksesuaian']);
        $this->assertSame(1, $fieldData['kpis']['ketidaksesuaian_terbuka']);
        $this->assertArrayNotHasKey('financials', $fieldData);
        $this->assertSame($poPending->id_po, $fieldData['lists']['pending_purchase_orders']->sole()->id_po);

        // SQL queries for Field Receiver must never touch financial tables/columns or PKS/Placement/Kontrak
        foreach ([
            'invoice',
            'pembayaran',
            'kuitansi',
            'kontrak',
            'pks',
            'penempatan_sdm',
            'harga_beli',
            'harga_jual',
            'total_harga_beli',
            'total_harga_jual',
            'persentase_markup',
        ] as $forbiddenSqlToken) {
            $this->assertStringNotContainsString($forbiddenSqlToken, strtolower($queries));
        }

        // Serialized payload for Field Receiver must contain zero financial data
        $serializedField = json_encode($fieldData, JSON_THROW_ON_ERROR);
        foreach (['harga_beli', 'harga_jual', 'total_harga', 'markup', '1100000', '2200000', '100000'] as $forbiddenData) {
            $this->assertStringNotContainsString($forbiddenData, $serializedField);
        }

        // Direct service role-guard checks
        try {
            app(AdminDashboardService::class)->build($director);
            $this->fail('Expected AuthorizationException calling AdminDashboardService as Director.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        try {
            app(DirectorDashboardService::class)->build($field);
            $this->fail('Expected AuthorizationException calling DirectorDashboardService as Field Receiver.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        try {
            app(FieldDashboardService::class)->build($admin);
            $this->fail('Expected AuthorizationException calling FieldDashboardService as Admin.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }
}
