<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PenerimaanBarang;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Receiving\GoodsReceivingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DiscrepancyFollowUpUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, penerimaan:PenerimaanBarang, discrepancy:Ketidaksesuaian}
     */
    private function seedReceivingWithDiscrepancy(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin Pengadaan']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur Utama']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Nusantara']);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Distribusi']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Pengadaan Server',
            'total_harga_beli' => '2500000.00',
            'total_harga_jual' => '2750000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Server Rack 2U',
            'posisi_tenaga_kerja' => null,
            'spesifikasi' => 'Dual Xeon 64GB RAM',
            'jumlah' => 10,
            'satuan' => 'unit',
            'harga_beli' => '250000.50',
            'persentase_markup' => '10.00',
            'harga_jual' => '275000.55',
        ]);

        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => '250000.50',
            'jumlah_ditawarkan' => 10,
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);

        $po = app(PurchaseOrderService::class)->create($transaksi, $admin, [
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'jumlah_pesan' => 4],
        ]);
        $line = $po->details->sole();

        $penerimaan = app(GoodsReceivingService::class)->record($po, $field, [
            'nomor_surat_jalan' => 'SJ-8D-001',
            'tanggal_terima' => '2026-12-20',
            'catatan_pemeriksaan' => 'Kurang 1 unit dan 1 unit rusak casing.',
            'details' => [
                [
                    'id_detail_po' => $line->id_detail_po,
                    'jumlah_diterima' => 3,
                    'kondisi_barang' => '1 unit penyok, 1 unit belum terkirim',
                    'hasil_pemeriksaan' => 'tidak_sesuai',
                    'catatan' => 'Perlu tindak lanjut vendor',
                    'ketidaksesuaian' => [
                        [
                            'jenis_ketidaksesuaian' => 'kurang_jumlah',
                            'jumlah_bermasalah' => 1,
                            'deskripsi' => 'Kekurangan 1 unit server rack.',
                        ],
                    ],
                ],
            ],
        ]);

        $discrepancy = $penerimaan->details->sole()->ketidaksesuaian->sole();

        return compact('admin', 'director', 'field', 'penerimaan', 'discrepancy');
    }

    public function test_admin_receiving_discrepancy_pages_and_full_follow_up_lifecycle(): void
    {
        ['admin' => $admin, 'penerimaan' => $penerimaan, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        // Sidebar links & receiving pages
        $this->actingAs($admin)
            ->get(route('penerimaan-barang.index'))
            ->assertOk()
            ->assertViewIs('administrasi.penerimaan.index')
            ->assertSee('Penerimaan Barang')
            ->assertSee('Ketidaksesuaian')
            ->assertSee('SJ-8D-001')
            ->assertSee('PT Vendor Distribusi');

        $this->actingAs($admin)
            ->get(route('penerimaan-barang.show', $penerimaan))
            ->assertOk()
            ->assertViewIs('administrasi.penerimaan.show')
            ->assertSee('Server Rack 2U')
            ->assertSee('250.000,50')
            ->assertSee('1.000.002,00')
            ->assertSee('Kelola Tindak Lanjut');

        // Discrepancy index & show before follow-up
        $this->actingAs($admin)
            ->get(route('ketidaksesuaian.index', ['status' => 'belum_ditindaklanjuti']))
            ->assertOk()
            ->assertViewIs('administrasi.ketidaksesuaian.index')
            ->assertSee('Server Rack 2U')
            ->assertSee('Belum Ditindaklanjuti');

        $this->actingAs($admin)
            ->get(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertViewIs('administrasi.ketidaksesuaian.show')
            ->assertSee('belum_ditindaklanjuti')
            ->assertSee('Catat Tindak Lanjut Baru')
            ->assertDontSee('Selesaikan Ketidaksesuaian');

        // Cannot complete discrepancy before any follow-up exists
        $this->actingAs($admin)
            ->from(route('ketidaksesuaian.show', $discrepancy))
            ->patch(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy))
            ->assertSessionHasErrors('ketidaksesuaian');

        // Create follow-up #1 -> discrepancy becomes dalam_proses
        $this->actingAs($admin)
            ->post(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'pengiriman_kekurangan',
                'tanggal_tindak_lanjut' => '2026-12-21',
                'hasil_tindak_lanjut' => 'Vendor menjadwalkan pengiriman susulan.',
                'keterangan' => 'Estimasi tiba 22 Desember.',
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy))
            ->assertSessionHas('success');

        $this->assertSame(Ketidaksesuaian::STATUS_DALAM_PROSES, $discrepancy->fresh()->status);

        // Create follow-up #2 on same discrepancy
        $this->actingAs($admin)
            ->post(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'lainnya',
                'tanggal_tindak_lanjut' => '2026-12-22',
                'hasil_tindak_lanjut' => 'Berita acara konfirmasi kekurangan.',
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $followUps = TindakLanjut::query()
            ->where('id_ketidaksesuaian', $discrepancy->id_ketidaksesuaian)
            ->orderBy('id_tindak_lanjut')
            ->get();
        $this->assertCount(2, $followUps);

        // Complete follow-up #1 -> discrepancy remains dalam_proses and cannot complete yet
        $this->actingAs($admin)
            ->patch(route('administrasi.tindak-lanjut.update-status', $followUps[0]), [
                'status' => TindakLanjut::STATUS_SELESAI,
                'hasil_tindak_lanjut' => 'Unit susulan diterima di gudang.',
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $this->assertSame(TindakLanjut::STATUS_SELESAI, $followUps[0]->fresh()->status);
        $this->assertSame(Ketidaksesuaian::STATUS_DALAM_PROSES, $discrepancy->fresh()->status);

        $this->actingAs($admin)
            ->get(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertSee('dalam_proses')
            ->assertDontSee('Selesaikan Ketidaksesuaian');

        // Reverting follow-up #1 back to dalam_proses is rejected
        $this->actingAs($admin)
            ->from(route('ketidaksesuaian.show', $discrepancy))
            ->patch(route('administrasi.tindak-lanjut.update-status', $followUps[0]), [
                'status' => TindakLanjut::STATUS_DALAM_PROSES,
            ])
            ->assertSessionHasErrors('status');

        // Complete follow-up #2 -> discrepancy STILL dalam_proses until explicit Admin action
        $this->actingAs($admin)
            ->patch(route('administrasi.tindak-lanjut.update-status', $followUps[1]), [
                'status' => TindakLanjut::STATUS_SELESAI,
            ])
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy));

        $this->assertSame(Ketidaksesuaian::STATUS_DALAM_PROSES, $discrepancy->fresh()->status);

        $this->actingAs($admin)
            ->get(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertSee('Selesaikan Ketidaksesuaian');

        // Explicit Admin completion -> discrepancy becomes selesai
        $this->actingAs($admin)
            ->patch(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertRedirect(route('ketidaksesuaian.show', $discrepancy))
            ->assertSessionHas('success');

        $this->assertSame(Ketidaksesuaian::STATUS_SELESAI, $discrepancy->fresh()->status);

        $this->actingAs($admin)
            ->get(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertSee('selesai')
            ->assertDontSee('Catat Tindak Lanjut Baru')
            ->assertDontSee('Selesaikan Ketidaksesuaian');
    }

    public function test_director_views_are_strictly_read_only_and_field_receiver_isolation_remains_intact(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'penerimaan' => $penerimaan, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        $followUp = TindakLanjut::create([
            'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_tindak_lanjut' => TindakLanjut::JENIS_RETUR,
            'tanggal_tindak_lanjut' => '2026-12-21',
            'hasil_tindak_lanjut' => 'Koordinasi retur dengan vendor.',
            'status' => TindakLanjut::STATUS_DALAM_PROSES,
        ]);

        // Director views receiving & discrepancy pages read-only
        $this->actingAs($director)
            ->get(route('penerimaan-barang.index'))
            ->assertOk()
            ->assertViewIs('direktur.penerimaan.index')
            ->assertSee('SJ-8D-001')
            ->assertSee('Ketidaksesuaian');

        $this->actingAs($director)
            ->get(route('penerimaan-barang.show', $penerimaan))
            ->assertOk()
            ->assertViewIs('direktur.penerimaan.show')
            ->assertSee('250.000,50')
            ->assertSee('Lihat Detail')
            ->assertDontSee('Kelola Tindak Lanjut');

        $this->actingAs($director)
            ->get(route('ketidaksesuaian.index'))
            ->assertOk()
            ->assertViewIs('direktur.ketidaksesuaian.index')
            ->assertSee('Server Rack 2U')
            ->assertDontSee('Kelola');

        $directorShowHtml = (string) $this->actingAs($director)
            ->get(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertViewIs('direktur.ketidaksesuaian.show')
            ->assertSee('Server Rack 2U')
            ->assertSee('Koordinasi retur dengan vendor.')
            ->assertSee('dalam_proses')
            ->assertSee('Mode baca saja')
            ->getContent();

        foreach ([
            'Simpan Tindak Lanjut',
            'Tandai Tindak Lanjut Selesai',
            'Selesaikan Ketidaksesuaian',
            'Catat Tindak Lanjut Baru',
            route('administrasi.tindak-lanjut.store', $discrepancy),
            route('administrasi.tindak-lanjut.update-status', $followUp),
            route('administrasi.ketidaksesuaian.selesai', $discrepancy),
        ] as $forbiddenAction) {
            $this->assertStringNotContainsString($forbiddenAction, $directorShowHtml);
        }

        // Director and Field Receiver are forbidden from all Admin mutation endpoints
        foreach ([$director, $field] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->post(route('administrasi.tindak-lanjut.store', $discrepancy), [
                    'jenis_tindak_lanjut' => 'retur',
                    'tanggal_tindak_lanjut' => '2026-12-22',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('administrasi.tindak-lanjut.update-status', $followUp), [
                    'status' => 'selesai',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
                ->assertForbidden();
        }

        // Field Receiver regression: operational views unchanged, no Ketidaksesuaian sidebar link, zero financial leakage
        $fieldIndexHtml = (string) $this->actingAs($field)
            ->get(route('penerimaan-barang.index'))
            ->assertOk()
            ->assertViewIs('lapangan.penerimaan.index')
            ->assertDontSee(route('ketidaksesuaian.index'), false)
            ->getContent();

        $fieldShowHtml = (string) $this->actingAs($field)
            ->get(route('penerimaan-barang.show', $penerimaan))
            ->assertOk()
            ->assertViewIs('lapangan.penerimaan.show')
            ->assertSee('Server Rack 2U')
            ->assertSee('Dalam Proses')
            ->getContent();

        foreach ([$fieldIndexHtml, $fieldShowHtml] as $html) {
            foreach (['Harga Beli', 'harga_beli', 'Subtotal', 'Total Nilai', '250.000', '250000', '1.000.002', '2.750.000'] as $secret) {
                $this->assertStringNotContainsString($secret, $html);
            }
            $this->assertDoesNotMatchRegularExpression('/\bRp\s*\.?\s*[0-9]/i', $html);
        }
    }
}
