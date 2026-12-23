<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenawaranVendor;
use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TenagaKerja;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\TransactionLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class TransactionLifecycleTest extends TestCase
{
    use FinanceTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_new_transaction_starts_as_draft_admin_cannot_manually_force_status_and_first_detail_triggers_diproses(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();

        // Create form does not expose a manual status_transaksi select input
        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.create'))
            ->assertOk()
            ->assertDontSee('name="status_transaksi"', false);

        // Even if client crafts status_transaksi=selesai on store, backend forces draft
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Proyek Lifecycle Awal',
                'jenis_pengadaan' => 'barang',
                'status_transaksi' => 'selesai',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();
        $this->assertSame(TransaksiPengadaan::STATUS_DRAFT, $transaksi->status_transaksi);

        // Admin cannot manually force selesai or diproses via update
        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Proyek Lifecycle Update',
                'jenis_pengadaan' => 'barang',
                'status_transaksi' => 'selesai',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DRAFT, $transaksi->fresh()->status_transaksi);

        // First actual procurement activity (adding detail requirement) transitions draft -> diproses
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Router Enterprise',
                'spesifikasi' => 'Dual WAN',
                'jumlah' => 2,
                'satuan' => 'unit',
                'harga_beli' => '0.00',
                'persentase_markup' => '10.00',
            ])
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);
    }

    public function test_goods_transaction_completes_only_when_all_orders_receipts_discrepancies_and_payments_are_finished(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Proyek Barang Lifecycle',
                'jenis_pengadaan' => 'barang',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Switch 24P',
                'spesifikasi' => 'Managed',
                'jumlah' => 4,
                'satuan' => 'unit',
                'harga_beli' => '0.00',
                'persentase_markup' => '10.00',
            ])
            ->assertRedirect();

        $detail = DetailPengadaan::query()->sole();
        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $vendor->id_vendor,
                'tanggal_penawaran' => '2026-12-11',
                'harga_penawaran' => '500000.00',
                'jumlah_ditawarkan' => 4,
            ])
            ->assertRedirect();

        $offer = PenawaranVendor::query()->sole();
        $this->actingAs($admin)
            ->patch(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer]))
            ->assertRedirect();

        // Contract valid
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi))->assertRedirect();
        $kontrak = Kontrak::query()->sole();
        $this->actingAs($admin)->post(route('administrasi.kontrak.ajukan', $kontrak))->assertRedirect();
        $this->actingAs($director)->post(route('direktur.kontrak.setujui', $kontrak))->assertRedirect();
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        // Invoice issued & fully paid BEFORE POs -> must stay diproses (requirements not ordered/received yet)
        $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak))->assertRedirect();
        $invoice = Invoice::query()->sole();
        $token = $this->paymentToken($admin, $invoice);
        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '2200000.00',
            'metode_pembayaran' => 'transfer_bank',
        ])->assertRedirect();

        $this->assertSame('lunas', $invoice->fresh()->status_invoice);
        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // PO #1 for only 2 of 4 units -> received -> still diproses (2 units unordered!)
        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2]],
            ])
            ->assertRedirect();

        $po1 = PurchaseOrder::query()->sole();
        $this->actingAs($field)
            ->post(route('lapangan.penerimaan.store', $po1), [
                'nomor_surat_jalan' => 'SJ-LC-1',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $po1->details->sole()->id_detail_po,
                    'jumlah_diterima' => 2,
                    'kondisi_barang' => 'Baik',
                    'hasil_pemeriksaan' => 'sesuai',
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // PO #2 for remaining 2 units -> diterbitkan -> still diproses (not yet received)
        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2]],
            ])
            ->assertRedirect();

        $po2 = PurchaseOrder::query()->where('id_po', '!=', $po1->id_po)->sole();
        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // Receive PO #2 with shortage discrepancy -> still diproses (discrepancy open!)
        $this->actingAs($field)
            ->post(route('lapangan.penerimaan.store', $po2), [
                'nomor_surat_jalan' => 'SJ-LC-2',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $po2->details->sole()->id_detail_po,
                    'jumlah_diterima' => 1,
                    'kondisi_barang' => 'Kurang 1',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [[
                        'jenis_ketidaksesuaian' => Ketidaksesuaian::JENIS_KURANG_JUMLAH,
                        'jumlah_bermasalah' => 1,
                        'deskripsi' => 'Kurang 1 unit.',
                    ]],
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        $discrepancy = Ketidaksesuaian::query()->sole();
        $this->actingAs($admin)
            ->post(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => TindakLanjut::JENIS_PENGIRIMAN_KEKURANGAN,
                'tanggal_tindak_lanjut' => '2026-12-20',
            ])
            ->assertRedirect();

        $followUp = TindakLanjut::query()->sole();
        $this->actingAs($admin)
            ->patch(route('administrasi.tindak-lanjut.update-status', $followUp), [
                'status' => TindakLanjut::STATUS_SELESAI,
            ])
            ->assertRedirect();

        // Follow-up selesai, but discrepancy not explicitly closed -> STILL diproses!
        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // Close final discrepancy -> ALL obligations satisfied -> automatically becomes selesai!
        $this->actingAs($admin)
            ->patch(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_SELESAI, $transaksi->fresh()->status_transaksi);

        // Completed transaction does not silently reopen and blocks manual edit (423)
        app(TransactionLifecycleService::class)->sync($transaksi->fresh());
        $this->assertSame(TransaksiPengadaan::STATUS_SELESAI, $transaksi->fresh()->status_transaksi);
        $this->actingAs($admin)->get(route('administrasi.transaksi-pengadaan.edit', $transaksi))->assertStatus(423);
    }

    public function test_service_transaction_completes_only_when_all_pks_signed_placements_selesai_and_invoice_paid(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);

        $klien = Klien::factory()->create();
        $worker1 = TenagaKerja::create(['nama' => 'Pekerja 1', 'keahlian' => 'IT', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $worker2 = TenagaKerja::create(['nama' => 'Pekerja 2', 'keahlian' => 'IT', 'status' => TenagaKerja::STATUS_TERSEDIA]);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Proyek Jasa Lifecycle',
                'jenis_pengadaan' => 'jasa',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Tenaga Support',
                'posisi_tenaga_kerja' => 'Support Engineer',
                'jumlah' => 2,
                'satuan' => 'orang',
                'harga_beli' => '3000000.00',
                'persentase_markup' => '10.00',
            ])
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // Contract valid
        $this->actingAs($admin)->post(route('administrasi.kontrak.store', $transaksi))->assertRedirect();
        $kontrak = Kontrak::query()->sole();
        $this->actingAs($admin)->post(route('administrasi.kontrak.ajukan', $kontrak))->assertRedirect();
        $this->actingAs($director)->post(route('direktur.kontrak.setujui', $kontrak))->assertRedirect();
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-jasa.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        // Issue invoice (unpaid for now)
        $this->actingAs($admin)->post(route('keuangan.invoice.store', $kontrak))->assertRedirect();
        $invoice = Invoice::query()->sole();

        // Sign both required PKS & complete both placements while invoice is STILL unpaid -> stays diproses!
        foreach ([$worker1, $worker2] as $idx => $worker) {
            $this->actingAs($admin)
                ->post(route('administrasi.pks.store', $transaksi), ['id_tenaga_kerja' => $worker->id_tenaga_kerja])
                ->assertRedirect();

            $pks = Pks::query()->where('id_tenaga_kerja', $worker->id_tenaga_kerja)->sole();
            $this->actingAs($admin)->patch(route('administrasi.pks.menunggu-tanda-tangan', $pks))->assertRedirect();
            $this->actingAs($admin)
                ->post(route('administrasi.pks.unggah', $pks), [
                    'file_pks' => UploadedFile::fake()->create("pks-{$idx}.pdf", 80, 'application/pdf'),
                ])
                ->assertRedirect();

            $this->actingAs($admin)
                ->post(route('administrasi.penempatan-sdm.store', $pks), [
                    'posisi_pekerjaan' => 'Support Engineer',
                    'lokasi_proyek' => 'Sragen',
                    'tanggal_mulai' => '2026-12-20',
                ])
                ->assertRedirect();

            $placement = PenempatanSdm::query()->where('id_pks', $pks->id_pks)->sole();
            $this->actingAs($admin)->patch(route('administrasi.penempatan-sdm.aktifkan', $placement))->assertRedirect();
            $this->actingAs($admin)
                ->patch(route('administrasi.penempatan-sdm.selesai', $placement), ['tanggal_selesai' => '2026-12-25'])
                ->assertRedirect();

            $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);
        }

        // Now pay invoice in full -> final obligation completes -> automatically transitions to selesai!
        $token = $this->paymentToken($admin, $invoice);
        $this->submitPayment($admin, $invoice, $token, [
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '6600000.00',
            'metode_pembayaran' => 'transfer_bank',
        ])->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_SELESAI, $transaksi->fresh()->status_transaksi);
    }

    public function test_cancelled_transaction_status_is_preserved(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $cancelled = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'status_transaksi' => TransaksiPengadaan::STATUS_DIBATALKAN,
        ]);

        app(TransactionLifecycleService::class)->sync($cancelled);
        $this->assertSame(TransaksiPengadaan::STATUS_DIBATALKAN, $cancelled->fresh()->status_transaksi);
    }

    public function test_creating_draft_contract_without_details_transitions_transaction_from_draft_to_diproses(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Proyek Draft Kontrak Tanpa Detail',
                'jenis_pengadaan' => 'jasa',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();
        $this->assertSame(TransaksiPengadaan::STATUS_DRAFT, $transaksi->status_transaksi);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.store', $transaksi))
            ->assertRedirect();

        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);
    }

    public function test_uploading_signed_contract_as_final_outstanding_obligation_transitions_transaction_to_selesai(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'status_transaksi' => TransaksiPengadaan::STATUS_DIPROSES,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'total_harga_beli' => '3000000.00',
            'total_harga_jual' => '3300000.00',
        ]);

        DetailPengadaan::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Admin Proyek',
            'posisi_tenaga_kerja' => 'Admin Proyek',
            'jumlah' => 1,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '3300000.00',
            'subtotal_beli' => '3000000.00',
            'subtotal_jual' => '3300000.00',
        ]);

        $kontrak = Kontrak::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pengguna' => $director->id_pengguna,
            'nomor_kontrak' => 'GFM/KTR/2026/991',
            'tanggal_pengajuan' => '2026-12-12',
            'tanggal_persetujuan' => '2026-12-13',
            'status_kontrak' => 'disetujui',
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/991',
            'tanggal_terbit' => '2026-12-14',
            'total_tagihan' => '3300000.00',
            'total_terbayar' => '3300000.00',
            'status_invoice' => 'lunas',
        ]);

        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-15',
            'jumlah_pembayaran' => '3300000.00',
            'metode_pembayaran' => 'transfer_bank',
            'file_bukti_pembayaran' => 'pembayaran/bukti-991.pdf',
        ]);

        Kuitansi::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nomor_kuitansi' => 'GFM/KWT/2026/991',
            'tanggal_terbit' => '2026-12-15',
            'jumlah_pembayaran' => '3300000.00',
            'file_kuitansi' => 'kuitansi/kwt-991.pdf',
        ]);

        $worker = TenagaKerja::create([
            'nama' => 'Pekerja Kontrak Final',
            'keahlian' => 'Administrasi',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $pks = Pks::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_tenaga_kerja' => $worker->id_tenaga_kerja,
            'nomor_pks' => 'GFM/PKS/2026/991',
            'tanggal_pembuatan' => '2026-12-15',
            'tanggal_penandatanganan' => '2026-12-15',
            'status_pks' => Pks::STATUS_DITANDATANGANI,
            'file_pks' => 'pks/pks-991.pdf',
        ]);

        PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Admin Proyek',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-16',
            'tanggal_selesai' => '2026-12-19',
            'status_penempatan' => PenempatanSdm::STATUS_SELESAI,
        ]);

        // Before signed contract upload, transaction must remain diproses
        app(TransactionLifecycleService::class)->sync($transaksi);
        $this->assertSame(TransaksiPengadaan::STATUS_DIPROSES, $transaksi->fresh()->status_transaksi);

        // Uploading signed contract validates the contract and completes the final obligation
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-final.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);
        $this->assertSame(TransaksiPengadaan::STATUS_SELESAI, $transaksi->fresh()->status_transaksi);
    }
}
