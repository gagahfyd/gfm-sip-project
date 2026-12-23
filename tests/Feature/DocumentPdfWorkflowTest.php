<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenawaranVendor;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPdfWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_po_pdf_renders_for_all_authorized_roles_and_excludes_financial_values(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Supplier Jaya']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'total_harga_beli' => '9876543.00',
            'total_harga_jual' => '10864197.30',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Mesin Bor Industri',
            'spesifikasi' => '800W Heavy Duty',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_beli' => '4938271.50',
            'harga_jual' => '5432098.65',
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '4938271.50',
            'jumlah_ditawarkan' => 2,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $po = app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
        ]);

        // Verify template HTML has zero prices or totals
        $html = view('documents.pdf.purchase-order', [
            'company' => config('company'),
            'assets' => ['logo' => null, 'stamp' => null, 'director_signature' => null],
            'po' => $po->load(['vendor', 'details.detailPengadaan']),
        ])->render();

        $this->assertStringContainsString('Mesin Bor Industri', $html);
        $this->assertStringContainsString('CV Supplier Jaya', $html);
        $this->assertStringNotContainsString('4.938.271', $html);
        $this->assertStringNotContainsString('9.876.543', $html);
        $this->assertStringNotContainsString('Rp ', $html);
        $this->assertStringNotContainsString('Rp.', $html);

        // Admin, Director, and Field Receiver can all download the non-financial PO PDF
        foreach ([$admin, $director, $field] as $actor) {
            $response = $this->actingAs($actor)->get(route('purchase-order.pdf', $po));
            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_contract_pdf_renders_for_goods_and_services_and_enforces_role_boundaries(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Konstruksi']);

        // 1. Goods contract (approved -> shows GFM signature/stamp)
        $goodsTx = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '1000000.00',
            'total_harga_jual' => '1100000.00',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $goodsTx->id_transaksi,
            'nama_kebutuhan' => 'Panel Listrik',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_beli' => '500000.00',
            'harga_jual' => '550000.00',
        ]);
        $goodsKontrak = Kontrak::factory()->create([
            'id_transaksi' => $goodsTx->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'status_kontrak' => 'disetujui',
            'tanggal_pengajuan' => '2026-12-06',
            'tanggal_persetujuan' => '2026-12-07',
        ]);

        // 2. Service contract (draft -> Director blocked with 404, Admin allowed)
        $serviceTx = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '6000000.00',
            'total_harga_jual' => '6600000.00',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $serviceTx->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Teknisi',
            'posisi_tenaga_kerja' => 'Teknisi Listrik',
            'jumlah' => 2,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'harga_jual' => '3300000.00',
        ]);
        $serviceKontrak = Kontrak::factory()->create([
            'id_transaksi' => $serviceTx->id_transaksi,
            'status_kontrak' => 'draft',
        ]);

        $adminResp = $this->actingAs($admin)->get(route('administrasi.kontrak.pdf', $goodsKontrak));
        $adminResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $adminResp->getContent());

        $directorResp = $this->actingAs($director)->get(route('direktur.kontrak.pdf', $goodsKontrak));
        $directorResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $directorResp->getContent());

        // Service contract draft: Admin can preview, Director gets 404, Field Receiver gets 403
        $serviceResp = $this->actingAs($admin)->get(route('administrasi.kontrak.pdf', $serviceKontrak));
        $serviceResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $serviceResp->getContent());

        $this->actingAs($director)->get(route('direktur.kontrak.pdf', $serviceKontrak))->assertNotFound();
        $this->actingAs($field)->get(route('administrasi.kontrak.pdf', $goodsKontrak))->assertForbidden();
    }

    public function test_invoice_stage_pdfs_and_kuitansi_pdf_render_and_block_field_receiver(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Fin']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'skema_pembayaran' => 'dp_lunas',
            'persentase_dp' => '30.00',
            'tanggal_jatuh_tempo_dp' => '2026-12-15',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '2000000.00',
            'total_harga_jual' => '2200000.00',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Genset Portable',
            'jumlah' => 1,
            'satuan' => 'unit',
            'harga_beli' => '2000000.00',
            'harga_jual' => '2200000.00',
        ]);

        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/501',
            'tanggal_terbit' => '2026-12-06',
            'total_tagihan' => '2200000.00',
            'total_terbayar' => '660000.00',
            'status_invoice' => 'dibayar_sebagian',
        ]);

        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-07',
            'jumlah_pembayaran' => '660000.00',
            'metode_pembayaran' => 'transfer_bank',
            'file_bukti_pembayaran' => 'pembayaran/bukti.pdf',
        ]);

        $kuitansi = Kuitansi::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nomor_kuitansi' => 'GFM/KWT/2026/501',
            'tanggal_terbit' => '2026-12-07',
            'jumlah_pembayaran' => '660000.00',
        ]);

        // Invoice DP and Pelunasan PDFs for Admin & Director
        foreach ([$admin, $director] as $actor) {
            $dpPdf = $this->actingAs($actor)->get(route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'dp']));
            $dpPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $dpPdf->getContent());

            $pelunasanPdf = $this->actingAs($actor)->get(route('keuangan.invoice.pdf', ['invoice' => $invoice, 'tahap' => 'pelunasan']));
            $pelunasanPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pelunasanPdf->getContent());

            $kwtPdf = $this->actingAs($actor)->get(route('keuangan.kuitansi.pdf', $kuitansi));
            $kwtPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $kwtPdf->getContent());
        }

        // Field Receiver is forbidden from invoice & kuitansi PDFs
        $this->actingAs($field)->get(route('keuangan.invoice.pdf', $invoice))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.kuitansi.pdf', $kuitansi))->assertForbidden();
    }

    public function test_pks_approval_rejection_resubmission_and_worker_signed_upload_workflow(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);
        $klien = Klien::factory()->create();
        $worker = TenagaKerja::create([
            'nama' => 'Budi Santoso',
            'keahlian' => 'Teknisi HVAC',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'total_harga_beli' => '3000000.00',
            'total_harga_jual' => '3300000.00',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Teknisi HVAC',
            'posisi_tenaga_kerja' => 'Teknisi HVAC',
            'jumlah' => 1,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'harga_jual' => '3300000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        // Create draft PKS
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker->id_tenaga_kerja,
            ])
            ->assertRedirect();

        $pks = Pks::query()->sole();
        $this->assertSame(Pks::STATUS_DRAFT, $pks->status_pks);

        $termsPayload = [
            'upah' => '3500000',
            'satuan_upah' => 'bulan',
            'jadwal_kerja' => 'Senin - Sabtu, 08.00 - 17.00 WIB',
            'waktu_istirahat' => '12.00 - 13.00 WIB',
            'ketentuan_lembur' => 'Sesuai persetujuan koordinator',
            'lokasi_penempatan' => 'Proyek Gedung Sragen',
            'durasi_kerja' => '3 bulan',
            'fasilitas' => 'APD dan perlengkapan kerja',
            'ketentuan_tambahan' => 'Wajib menjaga kerahasiaan data klien.',
        ];

        // Director & Field Receiver cannot submit PKS for approval
        $this->actingAs($director)->post(route('administrasi.pks.ajukan', $pks), $termsPayload)->assertForbidden();
        $this->actingAs($field)->post(route('administrasi.pks.ajukan', $pks), $termsPayload)->assertForbidden();

        // Admin submits temporary work terms -> generates private draft PDF, status becomes diajukan
        $this->actingAs($admin)
            ->post(route('administrasi.pks.ajukan', $pks), $termsPayload)
            ->assertRedirect(route('pks.show', $pks));

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DIAJUKAN, $pks->status_pks);
        $this->assertNotNull($pks->tanggal_pengajuan);
        $this->assertTrue(Storage::disk('local')->exists($pks->draftPdfPath()));
        $this->assertFalse(Storage::disk('local')->exists($pks->approvedPdfPath()));

        // Approved PDF is NOT downloadable before Director approval
        $this->actingAs($admin)->get(route('pks.pdf.disetujui', $pks))->assertNotFound();

        // Director can download the exact submitted draft PDF
        $draftPdfResp = $this->actingAs($director)->get(route('pks.pdf.draft', $pks));
        $draftPdfResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $draftPdfResp->getContent());

        // Admin cannot approve or reject
        $this->actingAs($admin)->post(route('direktur.pks.setujui', $pks))->assertForbidden();
        $this->actingAs($admin)->post(route('direktur.pks.tolak', $pks), ['catatan_penolakan' => 'Test'])->assertForbidden();

        // Director rejects with reason
        $this->actingAs($director)
            ->post(route('direktur.pks.tolak', $pks), ['catatan_penolakan' => 'Mohon sesuaikan jadwal lembur.'])
            ->assertRedirect(route('pks.show', $pks));

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DITOLAK, $pks->status_pks);
        $this->assertSame('Mohon sesuaikan jadwal lembur.', $pks->catatan_penolakan);

        // Admin resubmits with revised temporary terms
        $this->actingAs($admin)
            ->post(route('administrasi.pks.ajukan', $pks), array_merge($termsPayload, [
                'ketentuan_lembur' => 'Lembur dibayar sesuai ketentuan perusahaan',
            ]))
            ->assertRedirect(route('pks.show', $pks));

        $this->assertSame(Pks::STATUS_DIAJUKAN, $pks->fresh()->status_pks);

        // Director approves -> publishes private approved PDF with GFM signature & stamp
        $this->actingAs($director)
            ->post(route('direktur.pks.setujui', $pks))
            ->assertRedirect(route('pks.show', $pks));

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DISETUJUI, $pks->status_pks);
        $this->assertSame($director->id_pengguna, $pks->id_pengguna);
        $this->assertNotNull($pks->tanggal_persetujuan);
        $this->assertNull($pks->catatan_penolakan);
        $this->assertTrue(Storage::disk('local')->exists($pks->approvedPdfPath()));
        $this->assertFalse(Storage::disk('local')->exists($pks->stagedApprovedPdfPath()));

        // Admin and Director can download approved PDF; Field Receiver is forbidden
        $approvedPdfResp = $this->actingAs($admin)->get(route('pks.pdf.disetujui', $pks));
        $approvedPdfResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $approvedPdfResp->getContent());
        $this->actingAs($field)->get(route('pks.pdf.disetujui', $pks))->assertForbidden();

        // Admin uploads worker-signed PDF via existing Phase 9 endpoint -> file_pks stored privately, status ditandatangani
        $this->actingAs($admin)
            ->post(route('administrasi.pks.unggah', $pks), [
                'file_pks' => UploadedFile::fake()->create('pks-signed-by-worker.pdf', 120, 'application/pdf'),
                'tanggal_penandatanganan' => '2026-12-08',
            ])
            ->assertRedirect(route('pks.show', $pks));

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DITANDATANGANI, $pks->status_pks);
        $this->assertNotNull($pks->file_pks);
        $this->assertTrue(Storage::disk('local')->exists($pks->file_pks));
    }
}
