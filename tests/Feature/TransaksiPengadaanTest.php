<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class TransaksiPengadaanTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'id_klien' => Klien::factory()->create()->id_klien,
            'tanggal_transaksi' => '2026-12-01',
            'nama_proyek' => 'Pengadaan Perangkat Kantor',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Kebutuhan perangkat kantor cabang.',
            'status_transaksi' => 'draft',
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
        ], $overrides);
    }

    public function test_admin_can_view_transaksi_index(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-INDEX-01',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index'))
            ->assertOk()
            ->assertSee('TRX-INDEX-01')
            ->assertSee($transaksi->nama_proyek);
    }

    public function test_admin_can_create_transaksi_and_id_pengguna_comes_from_logged_in_user(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $lain = User::factory()->withRole(UserRole::DIREKTUR)->create();
        $klien = Klien::factory()->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.create'))
            ->assertOk()
            ->assertSee('Tambah Transaksi Pengadaan')
            ->assertDontSee('Nomor Transaksi')
            ->assertDontSee('name="nomor_transaksi"', false);

        $response = $this->actingAs($admin)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
            'id_klien' => $klien->id_klien,
            'nomor_transaksi' => 'TRX-MANUAL-DITOLAK',
            'id_pengguna' => $lain->id_pengguna,
        ]));

        $transaksi = TransaksiPengadaan::query()->latest('id_transaksi')->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        $this->assertSame('GFM/TRX/2026/001', $transaksi->nomor_transaksi);
        $this->assertNotNull($transaksi->created_at);
        $this->assertSame('2026-12-05 10:00:00', $transaksi->created_at->format('Y-m-d H:i:s'));
        $this->assertSame($admin->id_pengguna, $transaksi->id_pengguna);
        $this->assertDatabaseHas('transaksi_pengadaan', [
            'nomor_transaksi' => 'GFM/TRX/2026/001',
            'id_pengguna' => $admin->id_pengguna,
            'status_transaksi' => 'draft',
            'skema_pembayaran' => 'lunas',
        ]);
        $this->assertDatabaseMissing('transaksi_pengadaan', ['nomor_transaksi' => 'TRX-MANUAL-DITOLAK']);
    }

    public function test_transaksi_validation_rejects_invalid_input(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), [
                'id_klien' => 999999,
                'tanggal_transaksi' => 'bukan-tanggal',
                'nama_proyek' => '',
                'jenis_pengadaan' => 'lainnya',
                'status_transaksi' => 'selesai',
                'skema_pembayaran' => 'lainnya',
                'tanggal_jatuh_tempo_pelunasan' => '',
            ])
            ->assertSessionHasErrors([
                'id_klien',
                'tanggal_transaksi',
                'nama_proyek',
                'jenis_pengadaan',
                'skema_pembayaran',
                'tanggal_jatuh_tempo_pelunasan',
            ])
            ->assertSessionDoesntHaveErrors(['nomor_transaksi', 'status_transaksi']);
    }

    public function test_transaksi_markup_defaults_to_ten_percent_when_omitted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $response = $this->actingAs($admin)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
            'persentase_markup' => null,
        ]));

        $transaksi = TransaksiPengadaan::query()->latest('id_transaksi')->firstOrFail();
        $columns = collect(Schema::getColumns('transaksi_pengadaan'))->keyBy('name');

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        $this->assertSame('10.00', $transaksi->persentase_markup);
        $this->assertSame('10', trim((string) $columns['persentase_markup']['default'], "'"));
    }

    public function test_nomor_transaksi_dari_input_pengguna_diabaikan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        TransaksiPengadaan::factory()->create(['nomor_transaksi' => 'TRX-DUP-01']);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
                'nomor_transaksi' => 'TRX-DUP-01',
            ]))
            ->assertRedirect();

        $this->assertSame(1, TransaksiPengadaan::where('nomor_transaksi', 'TRX-DUP-01')->count());
        $this->assertDatabaseHas('transaksi_pengadaan', ['nomor_transaksi' => 'GFM/TRX/2026/001']);
    }

    public function test_admin_can_view_transaksi_detail(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create(['id_pengguna' => $admin->id_pengguna]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee($transaksi->nama_proyek)
            ->assertSee($transaksi->klien->nama_perusahaan)
            ->assertDontSee('Hapus Transaksi')
            ->assertDontSee('value="DELETE"', false);
    }

    public function test_admin_can_update_transaksi(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-UPDATE-01',
        ]);
        $klienBaru = Klien::factory()->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.edit', $transaksi))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
                'id_klien' => $klienBaru->id_klien,
                'nomor_transaksi' => 'TRX-HACK',
                'nama_proyek' => 'Pengadaan Jasa Kebersihan',
                'jenis_pengadaan' => 'jasa',
                'status_transaksi' => 'berjalan',
                'skema_pembayaran' => 'lunas',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            ]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => 'TRX-UPDATE-01',
            'id_klien' => $klienBaru->id_klien,
            'nama_proyek' => 'Pengadaan Jasa Kebersihan',
            'jenis_pengadaan' => 'jasa',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'id_pengguna' => $admin->id_pengguna,
        ]);
    }

    public function test_jenis_pengadaan_cannot_be_changed_when_transaksi_has_details(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'status_transaksi' => 'draft',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);

        $response = $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.update', $transaksi),
            $this->payload([
                'id_klien' => $klien->id_klien,
                'jenis_pengadaan' => 'jasa',
            ])
        );

        $response->assertSessionHasErrors('jenis_pengadaan');
        $this->assertSame('barang', $transaksi->fresh()->jenis_pengadaan);
    }

    public function test_direktur_can_view_harga_and_margin_but_penerima_lapangan_cannot(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create(['id_pengguna' => $admin->id_pengguna]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Laptop Operasional',
            'jumlah' => 10,
            'satuan' => 'unit',
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'harga_jual' => 110000,
        ]);
        $transaksi->recalculateTotals();

        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();

        $this->actingAs($direktur)
            ->get(route('direktur.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('Margin')
            ->assertSee('Rp 1.100.000,00')
            ->assertSee('Rp 100.000,00')
            ->assertDontSee('Tambah Detail');

        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();

        $this->actingAs($lapangan)
            ->get(route('direktur.transaksi-pengadaan.show', $transaksi))
            ->assertForbidden();
        $this->actingAs($lapangan)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertForbidden();
    }

    public function test_admin_cannot_delete_draft_transaksi_and_data_remains_intact(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/011',
            'nama_proyek' => 'Proyek Draft Tetap Utuh',
            'status_transaksi' => 'draft',
            'created_at' => '2026-12-05 10:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('administrasi.transaksi-pengadaan.destroy', $transaksi));

        $response->assertStatus(423);
        $this->assertStringContainsString('catatan operasional yang tidak dapat dihapus', $response->getContent());

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => 'GFM/TRX/2026/011',
            'nama_proyek' => 'Proyek Draft Tetap Utuh',
            'status_transaksi' => 'draft',
            'created_at' => '2026-12-05 10:00:00',
        ]);
    }

    public function test_admin_cannot_delete_berjalan_transaksi_or_transaksi_with_relations_and_all_data_remains_intact(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $vendor = Vendor::factory()->create();
        $tenagaKerja = TenagaKerja::factory()->create();

        $berjalan = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/012',
            'status_transaksi' => 'berjalan',
        ]);

        $withDetail = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/013',
        ]);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $withDetail->id_transaksi,
            'nama_kebutuhan' => 'Laptop Operasional',
        ]);

        $withKontrak = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/014',
        ]);
        $kontrak = Kontrak::factory()->create([
            'id_transaksi' => $withKontrak->id_transaksi,
            'nomor_kontrak' => 'KTR-LOCK-01',
        ]);

        $withPo = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/015',
        ]);
        $po = PurchaseOrder::create([
            'id_transaksi' => $withPo->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => 'PO-LOCK-01',
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        $withPks = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/016',
            'jenis_pengadaan' => 'jasa',
        ]);
        $pks = Pks::create([
            'id_transaksi' => $withPks->id_transaksi,
            'id_tenaga_kerja' => $tenagaKerja->id_tenaga_kerja,
            'nomor_pks' => 'PKS-LOCK-01',
            'tanggal_pembuatan' => '2026-12-01',
        ]);

        foreach ([$berjalan, $withDetail, $withKontrak, $withPo, $withPks] as $target) {
            $this->actingAs($admin)
                ->delete(route('administrasi.transaksi-pengadaan.destroy', $target))
                ->assertStatus(423);
        }

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $berjalan->id_transaksi,
            'nomor_transaksi' => 'GFM/TRX/2026/012',
            'status_transaksi' => 'berjalan',
        ]);
        $this->assertDatabaseHas('detail_pengadaan', [
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_transaksi' => $withDetail->id_transaksi,
        ]);
        $this->assertDatabaseHas('kontrak', [
            'id_kontrak' => $kontrak->id_kontrak,
            'id_transaksi' => $withKontrak->id_transaksi,
        ]);
        $this->assertDatabaseHas('purchase_order', [
            'id_po' => $po->id_po,
            'id_transaksi' => $withPo->id_transaksi,
        ]);
        $this->assertDatabaseHas('pks', [
            'id_pks' => $pks->id_pks,
            'id_transaksi' => $withPks->id_transaksi,
        ]);
    }

    public function test_eloquent_delete_force_delete_and_destroy_are_rejected(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'GFM/TRX/2026/017',
            'status_transaksi' => 'draft',
        ]);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);

        try {
            $transaksi->delete();
            $this->fail('Expected LogicException on Eloquent delete().');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }

        try {
            $transaksi->forceDelete();
            $this->fail('Expected LogicException on Eloquent forceDelete().');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }

        try {
            TransaksiPengadaan::destroy($transaksi->id_transaksi);
            $this->fail('Expected LogicException on TransaksiPengadaan::destroy().');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('tidak dapat dihapus', $exception->getMessage());
        }

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => 'GFM/TRX/2026/017',
        ]);
        $this->assertDatabaseHas('detail_pengadaan', [
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
        ]);
    }

    public function test_admin_can_create_transaksi_with_empty_deskripsi(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::factory()->create();

        $response = $this->actingAs($admin)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload([
            'id_klien' => $klien->id_klien,
            'deskripsi' => '',
        ]));

        $transaksi = TransaksiPengadaan::query()->latest('id_transaksi')->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        $this->assertNull($transaksi->deskripsi);
        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'deskripsi' => null,
        ]);
    }

    public function test_admin_can_update_transaksi_and_empty_deskripsi(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-NULL-UPDATE-01',
            'deskripsi' => 'Deskripsi awal',
        ]);

        $response = $this->actingAs($admin)->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload([
            'id_klien' => $transaksi->id_klien,
            'deskripsi' => '',
        ]));

        $transaksi->refresh();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));
        $this->assertNull($transaksi->deskripsi);
        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'deskripsi' => null,
        ]);
    }

    public function test_transaksi_search_matches_nomor_proyek_and_klien(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Pencarian Khusus']);

        TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-CARI-01',
            'nama_proyek' => 'Pembangunan Gudang Baru',
            'id_klien' => $klien->id_klien,
        ]);
        TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-LAIN-01',
            'nama_proyek' => 'Pengadaan Alat Tulis',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index', ['search' => 'Gudang']))
            ->assertOk()
            ->assertSee('TRX-CARI-01')
            ->assertDontSee('TRX-LAIN-01');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index', ['search' => 'Pencarian Khusus']))
            ->assertOk()
            ->assertSee('TRX-CARI-01')
            ->assertDontSee('TRX-LAIN-01');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index', ['search' => 'TRX-LAIN-01']))
            ->assertOk()
            ->assertSee('TRX-LAIN-01')
            ->assertDontSee('TRX-CARI-01');
    }

    public function test_transaksi_pagination_works(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        for ($i = 1; $i <= 12; $i++) {
            TransaksiPengadaan::factory()->create([
                'id_pengguna' => $admin->id_pengguna,
                'nomor_transaksi' => sprintf('TRX-HAL-%02d', $i),
                'nama_proyek' => sprintf('Proyek Halaman %02d', $i),
                'tanggal_transaksi' => '2026-12-01',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index'))
            ->assertOk()
            ->assertSee('TRX-HAL-12')
            ->assertDontSee('TRX-HAL-01');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('TRX-HAL-01')
            ->assertDontSee('TRX-HAL-12');
    }

    public function test_direktur_cannot_access_transaksi_crud(): void
    {
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();
        $transaksi = TransaksiPengadaan::factory()->create();

        $this->actingAs($direktur)->get(route('administrasi.transaksi-pengadaan.index'))->assertForbidden();
        $this->actingAs($direktur)->get(route('administrasi.transaksi-pengadaan.create'))->assertForbidden();
        $this->actingAs($direktur)->get(route('administrasi.transaksi-pengadaan.show', $transaksi))->assertForbidden();
        $this->actingAs($direktur)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload())->assertForbidden();
        $this->actingAs($direktur)->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload())->assertForbidden();
        $this->actingAs($direktur)->delete(route('administrasi.transaksi-pengadaan.destroy', $transaksi))->assertForbidden();

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => $transaksi->nomor_transaksi,
            'nama_proyek' => $transaksi->nama_proyek,
            'status_transaksi' => $transaksi->status_transaksi,
        ]);
    }

    public function test_penerima_lapangan_cannot_access_transaksi_crud(): void
    {
        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();
        $transaksi = TransaksiPengadaan::factory()->create();

        $this->actingAs($lapangan)->get(route('administrasi.transaksi-pengadaan.index'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.transaksi-pengadaan.create'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.transaksi-pengadaan.show', $transaksi))->assertForbidden();
        $this->actingAs($lapangan)->post(route('administrasi.transaksi-pengadaan.store'), $this->payload())->assertForbidden();
        $this->actingAs($lapangan)->put(route('administrasi.transaksi-pengadaan.update', $transaksi), $this->payload())->assertForbidden();
        $this->actingAs($lapangan)->delete(route('administrasi.transaksi-pengadaan.destroy', $transaksi))->assertForbidden();

        $this->assertDatabaseHas('transaksi_pengadaan', [
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_transaksi' => $transaksi->nomor_transaksi,
            'nama_proyek' => $transaksi->nama_proyek,
            'status_transaksi' => $transaksi->status_transaksi,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('administrasi.transaksi-pengadaan.index'))->assertRedirect(route('login'));
    }

    public function test_transaksi_form_shows_klien_empty_state_when_empty_and_quick_link_when_available(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.create'))
            ->assertOk()
            ->assertSee('Belum ada data klien')
            ->assertSee(route('administrasi.klien.create'), false)
            ->assertDontSee('Simpan Transaksi');

        $klien = Klien::factory()->create();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.create'))
            ->assertOk()
            ->assertDontSee('Belum ada data klien')
            ->assertSee('Simpan Transaksi')
            ->assertSee('+ Tambah Klien Baru')
            ->assertSee(route('administrasi.klien.store'), false);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.edit', $transaksi))
            ->assertOk()
            ->assertSee('+ Tambah Klien Baru')
            ->assertSee(route('administrasi.klien.store'), false);
    }
}
