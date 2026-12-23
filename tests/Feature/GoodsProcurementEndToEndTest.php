<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\PenawaranVendor;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\FinanceTestHelpers;
use Tests\TestCase;

class GoodsProcurementEndToEndTest extends TestCase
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

    public function test_complete_goods_procurement_lifecycle_across_all_three_roles_and_dashboards(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin E2E']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur E2E']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Lapangan E2E']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien E2E Barang']);
        $vendorA = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Terpilih']);
        $vendorB = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Pembanding']);

        // 1. Admin creates goods transaction (dp_lunas 30%) + detail + vendor offers + selects winning offer
        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => $klien->id_klien,
                'tanggal_transaksi' => '2026-12-10',
                'nama_proyek' => 'Pengadaan Perangkat Jaringan E2E',
                'jenis_pengadaan' => 'barang',
                'deskripsi' => 'Pengadaan switch core dan aksesoris.',
                'status_transaksi' => 'draft',
                'skema_pembayaran' => 'dp_lunas',
                'persentase_dp' => '30.00',
                'tanggal_jatuh_tempo_dp' => '2026-12-22',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            ])
            ->assertRedirect();

        $transaksi = TransaksiPengadaan::query()->sole();
        $this->assertSame('GFM/TRX/2026/001', $transaksi->nomor_transaksi);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => 'Switch Core 24P',
                'spesifikasi' => 'Managed L3 10G',
                'jumlah' => 5,
                'satuan' => 'unit',
                'harga_beli' => '0.00',
                'persentase_markup' => '10.00',
            ])
            ->assertRedirect();

        $detail = DetailPengadaan::query()->sole();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $vendorA->id_vendor,
                'tanggal_penawaran' => '2026-12-11',
                'harga_penawaran' => '200000.00',
                'jumlah_ditawarkan' => 5,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]), [
                'id_vendor' => $vendorB->id_vendor,
                'tanggal_penawaran' => '2026-12-11',
                'harga_penawaran' => '220000.00',
                'jumlah_ditawarkan' => 5,
            ])
            ->assertRedirect();

        $offerA = PenawaranVendor::query()->where('id_vendor', $vendorA->id_vendor)->sole();

        $this->actingAs($admin)
            ->patch(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offerA]))
            ->assertRedirect();

        $this->assertSame('1000000.00', $transaksi->fresh()->total_harga_beli);
        $this->assertSame('1100000.00', $transaksi->fresh()->total_harga_jual);

        // 2. Draft contract created -> hidden from Director dashboard -> submitted -> visible in Director approval queue
        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.store', $transaksi))
            ->assertRedirect();

        $kontrak = Kontrak::query()->sole();
        $this->assertSame('draft', $kontrak->status_kontrak);

        $dirDashDraft = $this->actingAs($director)->get(route('direktur.index'))->assertOk()->viewData('dashboard');
        $this->assertSame(0, $dirDashDraft['kpis']['kontrak_menunggu_persetujuan']);
        $this->assertCount(0, $dirDashDraft['lists']['pending_contract_approvals']);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $dirDashSubmitted = $this->actingAs($director)->get(route('direktur.index'))->assertOk()->viewData('dashboard');
        $this->assertSame(1, $dirDashSubmitted['kpis']['kontrak_menunggu_persetujuan']);

        // 3. Director rejects -> Admin revises markup to 15% (1,150,000.00) -> resubmits -> Director approves -> Admin uploads signed contract
        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => 'Naikkan markup menjadi 15 persen.',
            ])
            ->assertRedirect(route('direktur.kontrak.show', $kontrak));

        $this->assertSame('ditolak', $kontrak->fresh()->status_kontrak);

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), [
                'nama_kebutuhan' => 'Switch Core 24P',
                'spesifikasi' => 'Managed L3 10G',
                'jumlah' => 5,
                'satuan' => 'unit',
                'harga_beli' => '200000.00',
                'persentase_markup' => '15.00',
            ])
            ->assertRedirect();

        $this->assertSame('1150000.00', $transaksi->fresh()->total_harga_jual);

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $this->actingAs($director)
            ->post(route('direktur.kontrak.setujui', $kontrak))
            ->assertRedirect(route('direktur.kontrak.show', $kontrak));

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => UploadedFile::fake()->create('kontrak-valid.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect(route('administrasi.kontrak.show', $kontrak));

        $this->assertSame('valid', $kontrak->fresh()->status_kontrak);
        $this->actingAs($director)->get(route('direktur.kontrak.dokumen', $kontrak))->assertOk();

        // 4. Admin issues Invoice (1,150,000.00) & records 2 payments (DP + Pelunasan) with mandatory private proofs
        $this->actingAs($admin)
            ->post(route('keuangan.invoice.store', $kontrak))
            ->assertRedirect();

        $invoice = Invoice::query()->sole();
        $this->assertSame('1150000.00', $invoice->total_tagihan);

        $token1 = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token1, [
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '345000.00',
            'metode_pembayaran' => 'transfer_bank',
            'keterangan' => 'DP 30%',
        ])->assertRedirect();

        $this->assertSame('dibayar_sebagian', $invoice->fresh()->status_invoice);

        $token2 = $this->paymentToken($admin, $invoice);

        $this->submitPayment($admin, $invoice, $token2, [
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '805000.00',
            'metode_pembayaran' => 'transfer_bank',
            'keterangan' => 'Pelunasan',
        ])->assertRedirect();

        $this->assertSame('lunas', $invoice->fresh()->status_invoice);
        $this->assertSame(2, Kuitansi::query()->count());

        // 5. Admin issues 2 POs (3 + 2 = 5 units) -> Field dashboard reflects pending POs without financial leakage
        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 3],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('administrasi.purchase-order.store', $transaksi), [
                'items' => [
                    ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 2],
                ],
            ])
            ->assertRedirect();

        $pos = PurchaseOrder::query()->orderBy('id_po')->get();
        $this->assertCount(2, $pos);

        $fieldDashBefore = $this->actingAs($field)->get(route('lapangan.index'))->assertOk();
        $this->assertSame(2, $fieldDashBefore->viewData('dashboard')['kpis']['po_perlu_diterima']);
        $this->assertDoesNotMatchRegularExpression('/\bRp\s*\.?\s*[0-9]/i', (string) $fieldDashBefore->getContent());

        // 6. Field Receiver records PO #1 (shortage discrepancy) & PO #2 (sesuai)
        $this->actingAs($field)
            ->post(route('lapangan.penerimaan.store', $pos[0]), [
                'nomor_surat_jalan' => 'SJ-E2E-001',
                'tanggal_terima' => '2026-12-20',
                'catatan_pemeriksaan' => 'Kurang 1 unit pada pengiriman pertama.',
                'details' => [
                    [
                        'id_detail_po' => $pos[0]->details->sole()->id_detail_po,
                        'jumlah_diterima' => 2,
                        'kondisi_barang' => '2 baik, 1 belum terkirim',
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
            ])
            ->assertRedirect();

        $this->actingAs($field)
            ->post(route('lapangan.penerimaan.store', $pos[1]), [
                'nomor_surat_jalan' => 'SJ-E2E-002',
                'tanggal_terima' => '2026-12-20',
                'details' => [
                    [
                        'id_detail_po' => $pos[1]->details->sole()->id_detail_po,
                        'jumlah_diterima' => 2,
                        'kondisi_barang' => 'Baik dan lengkap',
                        'hasil_pemeriksaan' => 'sesuai',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(2, PenerimaanBarang::query()->count());
        $discrepancy = Ketidaksesuaian::query()->sole();

        // 7. Admin creates follow-up, marks it selesai (discrepancy stays dalam_proses), then completes discrepancy
        $this->actingAs($admin)
            ->post(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => TindakLanjut::JENIS_PENGIRIMAN_KEKURANGAN,
                'tanggal_tindak_lanjut' => '2026-12-20',
                'hasil_tindak_lanjut' => 'Vendor mengirim unit susulan.',
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $followUp = TindakLanjut::query()->sole();
        $this->assertSame(Ketidaksesuaian::STATUS_DALAM_PROSES, $discrepancy->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('administrasi.tindak-lanjut.update-status', $followUp), [
                'status' => TindakLanjut::STATUS_SELESAI,
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $this->assertSame(Ketidaksesuaian::STATUS_DALAM_PROSES, $discrepancy->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $this->assertSame(Ketidaksesuaian::STATUS_SELESAI, $discrepancy->fresh()->status);

        // 8. Final cross-role dashboard verification
        $adminFinal = $this->actingAs($admin)->get(route('administrasi.index'))->assertOk()->viewData('dashboard');
        $this->assertSame('1150000.00', $adminFinal['financials']['nilai_kontrak_valid']);
        $this->assertSame('0.00', $adminFinal['financials']['sisa_piutang_invoice']);
        $this->assertSame(1, $adminFinal['kpis']['invoice_lunas']);
        $this->assertSame(2, $adminFinal['kpis']['po_diterima']);
        $this->assertSame(0, $adminFinal['kpis']['ketidaksesuaian_terbuka']);

        $directorFinal = $this->actingAs($director)->get(route('direktur.index'))->assertOk()->viewData('dashboard');
        $this->assertSame('1150000.00', $directorFinal['financials']['nilai_kontrak_valid']);
        $this->assertSame(0, $directorFinal['kpis']['kontrak_menunggu_persetujuan']);
        $this->assertSame(0, $directorFinal['kpis']['ketidaksesuaian_terbuka']);

        $fieldFinal = $this->actingAs($field)->get(route('lapangan.index'))->assertOk()->viewData('dashboard');
        $this->assertSame(0, $fieldFinal['kpis']['po_perlu_diterima']);
        $this->assertSame(2, $fieldFinal['kpis']['po_sudah_diterima']);
        $this->assertSame(0, $fieldFinal['kpis']['ketidaksesuaian_terbuka']);
        $this->assertSame(1, $fieldFinal['kpis']['ketidaksesuaian_selesai']);
    }
}
