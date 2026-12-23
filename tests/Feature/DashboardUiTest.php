<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TenagaKerja;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Receiving\GoodsReceivingService;
use App\Services\Workforce\PenempatanSdmService;
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_all_three_role_dashboards_render_empty_states_cleanly(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertViewIs('administrasi.dashboard')
            ->assertSee('Dashboard Administrasi')
            ->assertDontSee('Area Staf Administrasi')
            ->assertSee('Belum ada transaksi pengadaan')
            ->assertSee('Tidak ada kontrak menunggu tindakan')
            ->assertSee('Tidak ada PKS menunggu penyelesaian');

        $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertViewIs('direktur.dashboard')
            ->assertSee('Area Direktur')
            ->assertSee('Tidak ada kontrak menunggu persetujuan')
            ->assertSee('Tidak ada penempatan berlangsung');

        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertViewIs('lapangan.dashboard')
            ->assertSee('Area Staf Lapangan')
            ->assertDontSee('Area Staf Penerima Lapangan')
            ->assertSee('Tidak ada PO menunggu penerimaan')
            ->assertSee('Belum ada penerimaan barang');
    }

    public function test_populated_dashboards_enforce_role_content_and_isolation_boundaries(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien UI Dashboard']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor UI Dashboard']);

        // Goods transaction + valid contract + partial invoice + 2 POs (1 received w/ discrepancy, 1 pending)
        $txGoods = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Switch Core',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);
        $kontrakGoods = Kontrak::factory()->create([
            'id_transaksi' => $txGoods->id_transaksi,
            'nomor_kontrak' => 'KTR-VALID-001',
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);
        Invoice::create([
            'id_kontrak' => $kontrakGoods->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/011',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => '1100000.00',
            'total_terbayar' => '400000.00',
            'status_invoice' => 'dibayar_sebagian',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $txGoods->id_transaksi,
            'nama_kebutuhan' => 'Switch 24 Port',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Managed PoE',
            'jumlah' => 10,
            'satuan' => 'unit',
            'harga_beli' => '100000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '110000.00',
        ]);
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '100000.00',
            'jumlah_ditawarkan' => 10,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $poService = app(PurchaseOrderService::class);
        $poReceived = $poService->create($txGoods, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);
        $poPending = $poService->create($txGoods, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
        ]);

        $receipt = app(GoodsReceivingService::class)->record($poReceived, $field, [
            'nomor_surat_jalan' => 'SJ-UI-100',
            'tanggal_terima' => '2026-12-10',
            'details' => [
                [
                    'id_detail_po' => $poReceived->details->sole()->id_detail_po,
                    'jumlah_diterima' => 3,
                    'kondisi_barang' => 'Kurang 1 unit',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [
                        [
                            'jenis_ketidaksesuaian' => Ketidaksesuaian::JENIS_KURANG_JUMLAH,
                            'jumlah_bermasalah' => 1,
                            'deskripsi' => 'Kekurangan 1 unit switch.',
                        ],
                    ],
                ],
            ],
        ]);

        $discrepancy = $receipt->details->sole()->ketidaksesuaian->sole();
        TindakLanjut::create([
            'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_tindak_lanjut' => TindakLanjut::JENIS_PENGIRIMAN_KEKURANGAN,
            'tanggal_tindak_lanjut' => '2026-12-12',
            'status' => TindakLanjut::STATUS_DALAM_PROSES,
        ]);

        // Service transaction + valid contract + signed PKS + active placement + waiting PKS
        $txService = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => 'Proyek Tenaga IT',
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.00',
        ]);
        Kontrak::factory()->create([
            'id_transaksi' => $txService->id_transaksi,
            'nomor_kontrak' => 'KTR-VALID-002',
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $txService->id_transaksi,
            'posisi_tenaga_kerja' => 'DevOps Engineer',
            'jumlah' => 2,
        ]);

        $worker1 = TenagaKerja::create(['nama' => 'Bima Sakti', 'keahlian' => 'DevOps', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $worker2 = TenagaKerja::create(['nama' => 'Tia Rahma', 'keahlian' => 'QA', 'status' => TenagaKerja::STATUS_TERSEDIA]);

        $pksService = app(PksService::class);
        $pksSigned = $pksService->create($txService, ['id_tenaga_kerja' => $worker1->id_tenaga_kerja]);
        $pksSigned = $pksService->markWaitingSignature($pksSigned);
        $pksSigned = $pksService->uploadSignedDocument($pksSigned, UploadedFile::fake()->create('pks.pdf', 80, 'application/pdf'));

        $pksWaiting = $pksService->create($txService, ['id_tenaga_kerja' => $worker2->id_tenaga_kerja]);
        $pksService->markWaitingSignature($pksWaiting);

        $placementService = app(PenempatanSdmService::class);
        $placement = $placementService->create($pksSigned, [
            'posisi_pekerjaan' => 'DevOps Engineer',
            'lokasi_proyek' => 'Sragen HQ',
            'tanggal_mulai' => '2026-12-15',
        ]);
        $placementService->activate($placement);

        // Draft contract (must be hidden from Director) + Diajukan contract (must appear in Director queue)
        $txDraft = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Draft Rahasia',
            'total_harga_jual' => '500000.00',
        ]);
        Kontrak::factory()->create([
            'id_transaksi' => $txDraft->id_transaksi,
            'nomor_kontrak' => 'KTR-DRAFT-HIDDEN-001',
            'status_kontrak' => 'draft',
        ]);

        $txDiajukan = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Menunggu Persetujuan',
            'total_harga_jual' => '750000.00',
        ]);
        $kontrakDiajukan = Kontrak::factory()->create([
            'id_transaksi' => $txDiajukan->id_transaksi,
            'nomor_kontrak' => 'KTR-DIAJUKAN-001',
            'status_kontrak' => 'diajukan',
            'tanggal_pengajuan' => '2026-12-18',
        ]);

        // 1) Admin dashboard assertions
        $this->actingAs($admin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertViewIs('administrasi.dashboard')
            ->assertSee('lg:grid-cols-[minmax(0,13fr)_minmax(0,7fr)]', false)
            ->assertSee('Grafik batang transaksi pengadaan barang dan jasa 12 bulan terakhir')
            ->assertSee('Diagram lingkaran distribusi status kontrak')
            ->assertSee('Dibatalkan')
            ->assertSee('Rp3.300.000,00')
            ->assertSee('Rp700.000,00')
            ->assertSee('GFM/INV/2026/011')
            ->assertSee('Switch 24 Port')
            ->assertSee($pksWaiting->nomor_pks)
            ->assertSee('Transaksi Baru');

        // 2) Director dashboard assertions (read-only, no draft contract, no /administrasi/ links)
        $directorHtml = (string) $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertViewIs('direktur.dashboard')
            ->assertSee('Rp3.300.000,00')
            ->assertSee('KTR-DIAJUKAN-001')
            ->assertSee(route('direktur.kontrak.show', $kontrakDiajukan), false)
            ->assertSee('Bima Sakti')
            ->assertSee('Sragen HQ')
            ->getContent();

        foreach ([
            'KTR-DRAFT-HIDDEN-001',
            '/administrasi/',
            'Transaksi Baru',
            'Buat PKS',
            'Buat Penempatan SDM',
        ] as $forbiddenForDirector) {
            $this->assertStringNotContainsString($forbiddenForDirector, $directorHtml);
        }

        // 3) Field Receiver dashboard assertions (operational-only, zero financial/workforce leakage)
        $fieldHtml = (string) $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertViewIs('lapangan.dashboard')
            ->assertSee($poPending->nomor_po)
            ->assertSee(route('lapangan.penerimaan.create', $poPending), false)
            ->assertSee('SJ-UI-100')
            ->assertSee('Switch 24 Port')
            ->assertSee('0/1 selesai')
            ->getContent();

        foreach ([
            'Nilai Kontrak',
            'Tagihan',
            'Piutang',
            'Terbayar',
            'Invoice',
            'Harga Beli',
            'Harga Jual',
            'PKS',
            'Penempatan SDM',
            'Bima Sakti',
            'KTR-VALID-001',
            'KTR-DIAJUKAN-001',
            '3.300.000',
            '1.100.000',
            '400.000',
            '700.000',
        ] as $forbiddenForField) {
            $this->assertStringNotContainsString($forbiddenForField, $fieldHtml);
        }
        $this->assertDoesNotMatchRegularExpression('/\bRp\s*\.?\s*[0-9]/i', $fieldHtml);
    }
}
