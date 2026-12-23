<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Receiving\DiscrepancyFollowUpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GoodsReceivingLapanganUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:30:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, po:PurchaseOrder}
     */
    private function seedIssuedPo(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin GFM']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur GFM']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Petugas Lapangan']);

        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Lapangan']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Perangkat Gudang',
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
            'nama_kebutuhan' => 'Scanner Barcode',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Wireless 2D',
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

        return compact('admin', 'director', 'field', 'po');
    }

    private function assertNoFinancialLeakage(string $content): void
    {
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
            'Rp ',
            'Rp.',
            '125.000',
            '125000',
            '500.002',
            '500002',
            '1.375.005',
            '1375005',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $content);
        }

        $this->assertDoesNotMatchRegularExpression('/\bRp\s*\.?\s*[0-9]/i', $content);
    }

    public function test_field_receiver_navigation_po_action_and_create_form_eligibility(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'po' => $po] = $this->seedIssuedPo();

        // Sidebar link & PO detail action visible for diterbitkan PO.
        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertSee('Penerimaan Barang')
            ->assertSee(route('penerimaan-barang.index'), false);

        $this->actingAs($field)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertSee('Catat Penerimaan')
            ->assertSee(route('lapangan.penerimaan.create', $po), false);

        // Index lists pending PO without financial data.
        $indexHtml = $this->actingAs($field)
            ->get(route('penerimaan-barang.index'))
            ->assertOk()
            ->assertViewIs('lapangan.penerimaan.index')
            ->assertSee($po->nomor_po)
            ->assertSee('PT Vendor Lapangan')
            ->assertSee('Catat Penerimaan')
            ->getContent();
        $this->assertNoFinancialLeakage((string) $indexHtml);

        // Create form renders operational details without file upload or financial data.
        $createHtml = $this->actingAs($field)
            ->get(route('lapangan.penerimaan.create', $po))
            ->assertOk()
            ->assertViewIs('lapangan.penerimaan.create')
            ->assertSee($po->nomor_po)
            ->assertSee('Scanner Barcode')
            ->assertSee('Wireless 2D')
            ->assertDontSee('type="file"', false)
            ->getContent();
        $this->assertNoFinancialLeakage((string) $createHtml);

        // Non-field roles cannot open create form.
        $this->actingAs($admin)->get(route('lapangan.penerimaan.create', $po))->assertForbidden();
        $this->actingAs($director)->get(route('lapangan.penerimaan.create', $po))->assertForbidden();
    }

    public function test_field_receiver_submits_discrepancies_views_follow_up_status_and_cannot_re_receive(): void
    {
        ['admin' => $admin, 'field' => $field, 'po' => $po] = $this->seedIssuedPo();
        $line = $po->details->sole();

        // Validation error on shortage without kurang_jumlah.
        $this->actingAs($field)
            ->from(route('lapangan.penerimaan.create', $po))
            ->post(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-ERR-UI',
                'tanggal_terima' => '2026-12-20',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 2,
                    'kondisi_barang' => 'Kurang',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [],
                ]],
            ])
            ->assertRedirect(route('lapangan.penerimaan.create', $po))
            ->assertSessionHasErrors('details.0.ketidaksesuaian');

        // Valid submission with multiple discrepancies.
        $response = $this->actingAs($field)
            ->post(route('lapangan.penerimaan.store', $po), [
                'nomor_surat_jalan' => 'SJ-8C-001',
                'tanggal_terima' => '2026-12-20',
                'catatan_pemeriksaan' => 'Ditemukan kekurangan dan kerusakan.',
                'details' => [[
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 2,
                    'kondisi_barang' => '2 kurang, 1 retak',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'ketidaksesuaian' => [
                        [
                            'jenis_ketidaksesuaian' => 'kurang_jumlah',
                            'jumlah_bermasalah' => 2,
                            'deskripsi' => 'Kurang 2 unit dari vendor.',
                        ],
                        [
                            'jenis_ketidaksesuaian' => 'rusak',
                            'jumlah_bermasalah' => 1,
                            'deskripsi' => 'Satu unit casing retak.',
                        ],
                    ],
                ]],
            ]);

        $penerimaan = PenerimaanBarang::query()->sole();
        $response->assertRedirect(route('penerimaan-barang.show', $penerimaan))
            ->assertSessionHas('success');

        $this->assertSame(PurchaseOrder::STATUS_DITERIMA, $po->fresh()->status_po);

        // Admin records a follow-up so field staff can see follow-up status.
        $discrepancy = $penerimaan->details->sole()->ketidaksesuaian->first();
        app(DiscrepancyFollowUpService::class)->create($discrepancy, $admin, [
            'jenis_tindak_lanjut' => 'pengiriman_kekurangan',
            'tanggal_tindak_lanjut' => '2026-12-21',
            'keterangan' => 'Vendor kirim susulan besok.',
        ]);

        // Show page displays receipt, discrepancies, and follow-up status without financial data or edit/delete.
        $showHtml = $this->actingAs($field)
            ->get(route('penerimaan-barang.show', $penerimaan))
            ->assertOk()
            ->assertViewIs('lapangan.penerimaan.show')
            ->assertSee('SJ-8C-001')
            ->assertSee('Terdapat Ketidaksesuaian')
            ->assertSee('Scanner Barcode')
            ->assertSee('Kurang Jumlah')
            ->assertSee('Rusak')
            ->assertSee('Pengiriman Kekurangan')
            ->assertSee('Dalam Proses')
            ->assertSee('Vendor kirim susulan besok.')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Hapus<', false)
            ->getContent();
        $this->assertNoFinancialLeakage((string) $showHtml);

        // PO detail no longer shows Catat Penerimaan; create form redirects with error.
        $this->actingAs($field)
            ->get(route('purchase-order.show', $po))
            ->assertOk()
            ->assertDontSee('Catat Penerimaan')
            ->assertSee('Lihat Penerimaan');

        $this->actingAs($field)
            ->get(route('lapangan.penerimaan.create', $po))
            ->assertRedirect(route('purchase-order.show', $po))
            ->assertSessionHas('error');

        // Index shows recorded receipt under history and filters cleanly.
        $this->actingAs($field)
            ->get(route('penerimaan-barang.index', ['search' => 'SJ-8C-001', 'status' => 'terdapat_ketidaksesuaian']))
            ->assertOk()
            ->assertSee('SJ-8C-001')
            ->assertSee('Terdapat Ketidaksesuaian');
    }
}
