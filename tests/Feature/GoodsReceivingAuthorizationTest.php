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
use App\Services\Receiving\GoodsReceivingReadService;
use App\Services\Receiving\GoodsReceivingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Tests\TestCase;

class GoodsReceivingAuthorizationTest extends TestCase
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
     * @return array{admin:User, director:User, field:User, penerimaan:PenerimaanBarang, discrepancy:Ketidaksesuaian}
     */
    private function seedReceivingWithDiscrepancy(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin Pengadaan']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur Utama']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan']);

        $klien = Klien::factory()->create();
        $vendor = Vendor::factory()->create(['nama_vendor' => 'PT Vendor Pengirim']);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'nama_proyek' => 'Proyek Laptop Operasional',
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
        $line = $po->details->sole();

        $penerimaan = app(GoodsReceivingService::class)->record($po, $field, [
            'nomor_surat_jalan' => 'SJ-8B-001',
            'tanggal_terima' => '2026-12-20',
            'catatan_pemeriksaan' => 'Terdapat kekurangan pengiriman.',
            'details' => [[
                'id_detail_po' => $line->id_detail_po,
                'jumlah_diterima' => 2,
                'kondisi_barang' => '2 kurang',
                'hasil_pemeriksaan' => 'tidak_sesuai',
                'ketidaksesuaian' => [[
                    'jenis_ketidaksesuaian' => 'kurang_jumlah',
                    'jumlah_bermasalah' => 2,
                    'deskripsi' => 'Kurang 2 unit laptop.',
                ]],
            ]],
        ]);

        $discrepancy = $penerimaan->details->sole()->ketidaksesuaian->sole();

        return compact('admin', 'director', 'field', 'penerimaan', 'discrepancy');
    }

    public function test_policies_enforce_exact_capabilities_for_receiving_and_follow_up(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'penerimaan' => $penerimaan, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        $followUp = TindakLanjut::create([
            'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_tindak_lanjut' => TindakLanjut::JENIS_PENGIRIMAN_KEKURANGAN,
            'tanggal_tindak_lanjut' => '2026-12-21',
            'status' => TindakLanjut::STATUS_DALAM_PROSES,
        ]);

        // PenerimaanBarangPolicy
        $this->assertTrue(Gate::forUser($field)->allows('create', PenerimaanBarang::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', PenerimaanBarang::class));
        $this->assertFalse(Gate::forUser($director)->allows('create', PenerimaanBarang::class));
        $this->assertTrue(Gate::forUser($admin)->allows('viewFinancials', $penerimaan));
        $this->assertTrue(Gate::forUser($director)->allows('viewFinancials', $penerimaan));
        $this->assertFalse(Gate::forUser($field)->allows('viewFinancials', $penerimaan));
        $this->assertFalse(Gate::forUser($field)->allows('update', $penerimaan));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $penerimaan));

        // TindakLanjutPolicy
        $this->assertTrue(Gate::forUser($admin)->allows('create', TindakLanjut::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $followUp));
        $this->assertTrue(Gate::forUser($admin)->allows('resolveDiscrepancy', TindakLanjut::class));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $followUp));

        $this->assertFalse(Gate::forUser($director)->allows('create', TindakLanjut::class));
        $this->assertFalse(Gate::forUser($director)->allows('update', $followUp));
        $this->assertFalse(Gate::forUser($director)->allows('resolveDiscrepancy', TindakLanjut::class));
        $this->assertTrue(Gate::forUser($director)->allows('viewAny', TindakLanjut::class));

        $this->assertFalse(Gate::forUser($field)->allows('create', TindakLanjut::class));
        $this->assertFalse(Gate::forUser($field)->allows('update', $followUp));
        $this->assertFalse(Gate::forUser($field)->allows('resolveDiscrepancy', TindakLanjut::class));
        $this->assertTrue(Gate::forUser($field)->allows('viewAny', TindakLanjut::class));
    }

    public function test_admin_follow_up_lifecycle_multiple_entries_no_auto_close_and_explicit_resolution(): void
    {
        ['admin' => $admin, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        // Tidak boleh menutup ketidaksesuaian yang belum memiliki tindak lanjut.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ketidaksesuaian');

        // Tindak lanjut #1 mengubah status ketidaksesuaian -> dalam_proses.
        $res1 = $this->actingAs($admin)
            ->postJson(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'pengiriman_kekurangan',
                'tanggal_tindak_lanjut' => '2026-12-21',
                'keterangan' => 'Vendor dijadwalkan mengirim 2 unit susulan.',
            ]);

        $res1->assertCreated()
            ->assertJsonPath('status', 'dalam_proses')
            ->assertJsonPath('status_ketidaksesuaian', 'dalam_proses');

        $followUp1 = TindakLanjut::query()->sole();
        $this->assertSame('dalam_proses', $discrepancy->fresh()->status);

        // Tindak lanjut #2 pada ketidaksesuaian yang sama diperbolehkan.
        $res2 = $this->actingAs($admin)
            ->postJson(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'lainnya',
                'tanggal_tindak_lanjut' => '2026-12-22',
                'keterangan' => 'Konfirmasi berita acara pengiriman susulan.',
            ]);

        $res2->assertCreated()->assertJsonPath('status', 'dalam_proses');
        $followUp2 = TindakLanjut::query()->orderByDesc('id_tindak_lanjut')->first();

        // Menyelesaikan tindak lanjut #1 TIDAK otomatis menutup ketidaksesuaian.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.tindak-lanjut.update-status', $followUp1), [
                'status' => 'selesai',
                'hasil_tindak_lanjut' => '2 unit susulan telah diterima.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('status_ketidaksesuaian', 'dalam_proses');

        $this->assertSame('dalam_proses', $discrepancy->fresh()->status);

        // Tidak boleh mengembalikan status tindak lanjut selesai -> dalam_proses.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.tindak-lanjut.update-status', $followUp1), [
                'status' => 'dalam_proses',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($admin)
            ->patchJson(route('administrasi.tindak-lanjut.update-status', $followUp1), [
                'status' => 'selesai',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        // Ketidaksesuaian belum boleh selesai selama tindak lanjut #2 masih dalam_proses.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ketidaksesuaian');

        // Selesaikan tindak lanjut #2; ketidaksesuaian tetap dalam_proses sampai tindakan eksplisit Admin.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.tindak-lanjut.update-status', $followUp2), [
                'status' => 'selesai',
                'hasil_tindak_lanjut' => 'Berita acara ditandatangani.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('status_ketidaksesuaian', 'dalam_proses');

        $this->assertSame('dalam_proses', $discrepancy->fresh()->status);

        // Tindakan eksplisit Admin menutup ketidaksesuaian setelah seluruh tindak lanjut selesai.
        $this->actingAs($admin)
            ->patchJson(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
            ->assertOk()
            ->assertJsonPath('status', 'selesai');

        $this->assertSame('selesai', $discrepancy->fresh()->status);

        // Tidak boleh menambah tindak lanjut baru pada ketidaksesuaian yang sudah selesai.
        $this->actingAs($admin)
            ->postJson(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'retur',
                'tanggal_tindak_lanjut' => '2026-12-23',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ketidaksesuaian');
    }

    public function test_non_admin_and_guest_cannot_manage_follow_ups_or_resolve_discrepancies(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'penerimaan' => $penerimaan, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        $followUp = TindakLanjut::create([
            'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_tindak_lanjut' => 'retur',
            'tanggal_tindak_lanjut' => '2026-12-21',
            'status' => 'dalam_proses',
        ]);

        // Guest redirected to login
        $this->get(route('penerimaan-barang.index'))->assertRedirect(route('login'));
        $this->get(route('penerimaan-barang.show', $penerimaan))->assertRedirect(route('login'));
        $this->get(route('ketidaksesuaian.index'))->assertRedirect(route('login'));
        $this->get(route('ketidaksesuaian.show', $discrepancy))->assertRedirect(route('login'));
        $this->post(route('administrasi.tindak-lanjut.store', $discrepancy), [])->assertRedirect(route('login'));

        foreach ([$director, $field] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->postJson(route('administrasi.tindak-lanjut.store', $discrepancy), [
                    'jenis_tindak_lanjut' => 'retur',
                    'tanggal_tindak_lanjut' => '2026-12-21',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->patchJson(route('administrasi.tindak-lanjut.update-status', $followUp), [
                    'status' => 'selesai',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->patchJson(route('administrasi.ketidaksesuaian.selesai', $discrepancy))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->postJson(route('administrasi.tindak-lanjut.store', 999999), [])
                ->assertForbidden();
        }
    }

    public function test_director_and_admin_can_read_receiving_with_financials_while_field_staff_gets_zero_financial_data(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'penerimaan' => $penerimaan, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        $this->actingAs($admin)
            ->postJson(route('administrasi.tindak-lanjut.store', $discrepancy), [
                'jenis_tindak_lanjut' => 'pengiriman_kekurangan',
                'tanggal_tindak_lanjut' => '2026-12-21',
            ])
            ->assertCreated();

        // Admin & Direktur dapat membaca penerimaan & ketidaksesuaian beserta harga beli.
        foreach ([$admin, $director] as $privileged) {
            $this->actingAs($privileged)
                ->getJson(route('penerimaan-barang.index'))
                ->assertOk()
                ->assertJsonPath('data.0.nomor_surat_jalan', 'SJ-8B-001');

            $this->actingAs($privileged)
                ->getJson(route('penerimaan-barang.show', $penerimaan))
                ->assertOk()
                ->assertJsonPath('details.0.harga_beli', '125000.50')
                ->assertJsonPath('details.0.subtotal_po', '500002.00')
                ->assertJsonPath('details.0.ketidaksesuaian.0.tindak_lanjut.0.status', 'dalam_proses');

            $this->actingAs($privileged)
                ->getJson(route('ketidaksesuaian.show', $discrepancy))
                ->assertOk()
                ->assertJsonPath('barang.harga_beli', '125000.50')
                ->assertJsonPath('tindak_lanjut.0.status', 'dalam_proses');
        }

        // Penerima Lapangan dapat membaca penerimaan, ketidaksesuaian, dan status tindak lanjut TANPA data finansial.
        $recIndex = $this->actingAs($field)->getJson(route('penerimaan-barang.index'))->assertOk();
        $recShow = $this->actingAs($field)
            ->getJson(route('penerimaan-barang.show', $penerimaan))
            ->assertOk()
            ->assertJsonPath('details.0.nama_barang', 'Laptop Kerja')
            ->assertJsonPath('details.0.jumlah_diterima', 2)
            ->assertJsonPath('details.0.ketidaksesuaian.0.status', 'dalam_proses')
            ->assertJsonPath('details.0.ketidaksesuaian.0.tindak_lanjut.0.status', 'dalam_proses')
            ->assertJsonMissingPath('details.0.harga_beli')
            ->assertJsonMissingPath('details.0.subtotal_po');

        $discIndex = $this->actingAs($field)->getJson(route('ketidaksesuaian.index'))->assertOk();
        $discShow = $this->actingAs($field)
            ->getJson(route('ketidaksesuaian.show', $discrepancy))
            ->assertOk()
            ->assertJsonPath('status', 'dalam_proses')
            ->assertJsonPath('tindak_lanjut.0.status', 'dalam_proses')
            ->assertJsonMissingPath('barang.harga_beli');

        foreach ([$recIndex->getContent(), $recShow->getContent(), $discIndex->getContent(), $discShow->getContent()] as $raw) {
            foreach (['harga_beli', 'subtotal_po', 'harga_jual', 'persentase_markup', 'total_harga_beli', 'total_harga_jual', '125000.50', '500002.00', '1375005.50'] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, (string) $raw);
            }
        }

        // Verifikasi query log SQL dan model proyeksi untuk Penerima Lapangan.
        $reader = app(GoodsReceivingReadService::class);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $projected = $reader->loadFor($penerimaan, $field);
        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();

        foreach ($queries as $entry) {
            $sql = strtolower($entry['query']);
            $this->assertStringNotContainsString('harga_beli', $sql);
            $this->assertStringNotContainsString('total_harga_beli', $sql);
            $this->assertStringNotContainsString('total_harga_jual', $sql);
            $this->assertStringNotContainsString('persentase_markup', $sql);
        }

        $detailPo = $projected->details->sole()->detailPurchaseOrder;
        $this->assertArrayNotHasKey('harga_beli', $detailPo->getAttributes());
        $this->assertArrayNotHasKey('total_harga_beli', $projected->purchaseOrder->transaksi->getAttributes());
    }

    public function test_tindak_lanjut_model_guards_prevent_delete_core_edits_and_status_rollback(): void
    {
        ['admin' => $admin, 'discrepancy' => $discrepancy] = $this->seedReceivingWithDiscrepancy();

        $followUp = TindakLanjut::create([
            'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_tindak_lanjut' => 'retur',
            'tanggal_tindak_lanjut' => '2026-12-21',
            'status' => 'dalam_proses',
        ]);

        try {
            $followUp->update(['jenis_tindak_lanjut' => 'lainnya']);
            $this->fail('Atribut inti tindak lanjut tidak boleh diubah.');
        } catch (LogicException) {
            $this->assertSame('retur', $followUp->fresh()->jenis_tindak_lanjut);
        }

        try {
            $followUp->delete();
            $this->fail('Tindak lanjut tidak boleh dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('tindak_lanjut', ['id_tindak_lanjut' => $followUp->id_tindak_lanjut]);
        }

        $followUp->refresh()->update(['status' => TindakLanjut::STATUS_SELESAI]);
        $this->assertSame('selesai', $followUp->fresh()->status);

        try {
            $followUp->refresh()->update(['status' => TindakLanjut::STATUS_DALAM_PROSES]);
            $this->fail('Status tindak lanjut yang sudah selesai tidak boleh dikembalikan.');
        } catch (LogicException) {
            $this->assertSame('selesai', $followUp->fresh()->status);
        }
    }
}
