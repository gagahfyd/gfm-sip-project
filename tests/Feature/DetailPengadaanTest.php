<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DetailPengadaanTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama_kebutuhan' => 'Batu Bata Merah',
            'spesifikasi' => 'Ukuran standar 23 x 11 x 5 cm.',
            'jumlah' => 10,
            'satuan' => 'pcs',
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'keterangan' => 'Untuk pekerjaan dinding lantai satu.',
        ], $overrides);
    }

    private function transaksi(User $admin, array $overrides = []): TransaksiPengadaan
    {
        return TransaksiPengadaan::factory()->create(array_merge([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
 'persentase_markup' => 10.00,
        ], $overrides));
    }

    private function kontrak(TransaksiPengadaan $transaksi, string $status): Kontrak
 {
 return Kontrak::create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nomor_kontrak' => 'KTR-'.$transaksi->id_transaksi.'-'.$status,
 'status_kontrak' => $status,
 ]);
 }

 public function test_admin_can_view_detail_list_inside_transaction(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Semen Portland',
            'jumlah' => 2,
            'satuan' => 'sak',
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'harga_jual' => 110000,
        ]);
        DetailPengadaan::factory()->create([
            'nama_kebutuhan' => 'Kebutuhan Transaksi Lain',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('Detail Kebutuhan')
            ->assertSee('Semen Portland')
            ->assertSee('Rp 110.000,00')
            ->assertSee(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertDontSee('Kebutuhan Transaksi Lain');
    }

    public function test_admin_can_create_detail_and_server_computes_price_and_totals(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $transaksiLain = $this->transaksi(User::factory()->withRole(UserRole::ADMIN)->create());

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
            ->assertOk()
            ->assertSee('Tambah Detail')
            ->assertSee('name="nama_kebutuhan"', false);

        $response = $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
            $this->payload([
                'id_transaksi' => $transaksiLain->id_transaksi,
                'harga_jual' => 1,
                'total_harga_beli' => 1,
                'total_harga_jual' => 1,
            ])
        );

        $detail = DetailPengadaan::query()->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));
        $this->assertSame($transaksi->id_transaksi, $detail->id_transaksi);
        $this->assertSame('110000.00', $detail->harga_jual);

        $transaksi->refresh();
        $transaksiLain->refresh();
        $this->assertSame('1000000.00', $transaksi->total_harga_beli);
        $this->assertSame('1100000.00', $transaksi->total_harga_jual);
        $this->assertSame('0.00', $transaksiLain->total_harga_beli);
        $this->assertSame('0.00', $transaksiLain->total_harga_jual);
    }

    public function test_detail_markup_defaults_to_ten_percent_and_form_prefills_it(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertOk()
 ->assertSee('value="10.00"', false);

 $payload = $this->payload();
 unset($payload['persentase_markup']);

 $this->actingAs($admin)
 ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $payload)
 ->assertRedirect();

 $detail = DetailPengadaan::query()->firstOrFail();
 $columns = collect(Schema::getColumns('detail_pengadaan'))->keyBy('name');
 $transaksi->refresh();

 $this->assertSame('10.00', $detail->persentase_markup);
 $this->assertSame('110000.00', $detail->harga_jual);
 $this->assertSame('10', trim((string) $columns['persentase_markup']['default'], "'"));
 $this->assertSame('1100000.00', $transaksi->total_harga_jual);
 }
 public function test_admin_can_create_detail_with_empty_spesifikasi_and_keterangan(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);

        $response = $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
            $this->payload([
                'spesifikasi' => '',
                'keterangan' => '',
            ])
        );

        $detail = DetailPengadaan::query()->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));
        $this->assertNull($detail->spesifikasi);
        $this->assertNull($detail->keterangan);
    }

    public function test_detail_validation_rejects_invalid_required_fields_and_markup_range(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);

        $this->actingAs($admin)
            ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), [
                'nama_kebutuhan' => '',
                'spesifikasi' => '',
                'jumlah' => 0,
                'satuan' => '',
                'harga_beli' => -1,
                'persentase_markup' => 101,
                'keterangan' => '',
            ])
            ->assertSessionHasErrors([
                'nama_kebutuhan',
                'jumlah',
                'satuan',
                'harga_beli',
                'persentase_markup',
            ]);

        $this->assertSame(0, DetailPengadaan::query()->count());
    }

    public function test_admin_can_view_detail_show_and_edit_pages(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Jasa Pemasangan Rangka Atap',
            'spesifikasi' => 'Baja ringan C75.',
            'jumlah' => 4,
            'satuan' => 'unit',
            'harga_beli' => 250000,
            'persentase_markup' => 12.50,
            'harga_jual' => 281250,
            'keterangan' => 'Termasuk baut dan sambungan.',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Jasa Pemasangan Rangka Atap')
            ->assertSee('Rp 281.250,00')
            ->assertSee('Kembali ke Transaksi');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Ubah Detail Jasa Pemasangan Rangka Atap')
            ->assertSee('Baja ringan C75.');
    }

    public function test_markup_is_independent_per_detail_and_update_recalculates_only_its_line(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $detailA = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Semen',
 'jumlah' => 2,
 'satuan' => 'sak',
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $detailB = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Besi Beton',
 'jumlah' => 3,
 'satuan' => 'batang',
 'harga_beli' => 200000,
 'persentase_markup' => 15,
 'harga_jual' => 230000,
 ]);
 $detailC = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Paku',
 'jumlah' => 4,
 'satuan' => 'kg',
 'harga_beli' => 50000,
 'persentase_markup' => 20,
 'harga_jual' => 60000,
 ]);
 $transaksi->recalculateTotals();

 $this->assertSame('150000.00', number_format($transaksi->margin(), 2, '.', ''));
 $this->assertSame('1150000.00', $transaksi->total_harga_jual);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detailB]),
 $this->payload([
 'nama_kebutuhan' => 'Besi Beton Ulir',
 'jumlah' => 1,
 'satuan' => 'batang',
 'harga_beli' => 200000,
 'persentase_markup' => 25,
 'harga_jual' => 1,
 'total_harga_beli' => 1,
 'total_harga_jual' => 1,
 ])
 )->assertRedirect();

 $detailA->refresh();
 $detailB->refresh();
 $detailC->refresh();
 $transaksi->refresh();

 $this->assertSame('110000.00', $detailA->harga_jual);
 $this->assertSame('60000.00', $detailC->harga_jual);
 $this->assertSame('25.00', $detailB->persentase_markup);
 $this->assertSame('250000.00', $detailB->harga_jual);
 $this->assertSame('600000.00', $transaksi->total_harga_beli);
 $this->assertSame('710000.00', $transaksi->total_harga_jual);
 $this->assertSame('110000.00', number_format($transaksi->margin(), 2, '.', ''));
 }
 public function test_admin_can_update_detail_and_server_recalculates_price_and_totals(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $transaksiLain = $this->transaksi(User::factory()->withRole(UserRole::ADMIN)->create());
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Semen Portland',
            'jumlah' => 2,
            'satuan' => 'sak',
            'harga_beli' => 100000,
            'persentase_markup' => 10,
            'harga_jual' => 110000,
        ]);
        $transaksi->recalculateTotals();

        $response = $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
            $this->payload([
                'nama_kebutuhan' => 'Semen Portland 50 kg',
                'jumlah' => 3,
                'harga_beli' => 200000,
                'persentase_markup' => 25,
                'id_transaksi' => $transaksiLain->id_transaksi,
                'harga_jual' => 1,
                'total_harga_beli' => 1,
                'total_harga_jual' => 1,
            ])
        );

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $detail->refresh();
        $transaksi->refresh();
        $this->assertSame($transaksi->id_transaksi, $detail->id_transaksi);
        $this->assertSame('Semen Portland 50 kg', $detail->nama_kebutuhan);
        $this->assertSame('250000.00', $detail->harga_jual);
        $this->assertSame('600000.00', $transaksi->total_harga_beli);
        $this->assertSame('750000.00', $transaksi->total_harga_jual);
    }

    public function test_pricing_can_be_edited_while_contract_is_draft(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->kontrak($transaksi, 'draft');
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertOk();

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['jumlah' => 1, 'persentase_markup' => 20])
 )->assertRedirect();

 $detail->refresh();
 $transaksi->refresh();
 $this->assertSame('20.00', $detail->persentase_markup);
 $this->assertSame('120000.00', $detail->harga_jual);
 $this->assertSame('120000.00', $transaksi->total_harga_jual);
 }

 public function test_submitted_contract_rejects_direct_detail_create_update_and_delete(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Semen Awal',
 'jumlah' => 1,
 'satuan' => 'sak',
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->kontrak($transaksi, 'diajukan');
 $transaksi->recalculateTotals();

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload([
 'nama_kebutuhan' => 'Semen Diubah',
 'harga_beli' => 900000,
 'persentase_markup' => 30,
 ])
 )->assertStatus(423);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload(['nama_kebutuhan' => 'Detail Baru']))->assertStatus(423);

 $this->actingAs($admin)->delete(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail])
 )->assertStatus(423);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertSessionHas('error');
 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi))
 ->assertSessionHas('error');

 $detail->refresh();
 $transaksi->refresh();
 $this->assertSame('Semen Awal', $detail->nama_kebutuhan);
 $this->assertSame('100000.00', $detail->harga_beli);
 $this->assertSame('10.00', $detail->persentase_markup);
 $this->assertSame('110000.00', $detail->harga_jual);
 $this->assertSame('110000.00', $transaksi->total_harga_jual);
 $this->assertSame(1, DetailPengadaan::where('id_transaksi', $transaksi->id_transaksi)->count());
 }

 public function test_rejected_contract_returned_to_draft_can_be_edited_again(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $kontrak = $this->kontrak($transaksi, 'ditolak');
 $kontrak->update(['status_kontrak' => 'draft']);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['persentase_markup' => 18])
 )->assertRedirect();

 $detail->refresh();
 $this->assertSame('18.00', $detail->persentase_markup);
 $this->assertSame('118000.00', $detail->harga_jual);
 }

 public function test_rejected_contract_remains_editable(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Semen Awal',
 'jumlah' => 1,
 'satuan' => 'sak',
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->kontrak($transaksi, 'ditolak');
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertOk();
 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertOk();

 $this->actingAs($admin)
 ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $this->payload(['nama_kebutuhan' => 'Detail Baru']))
 ->assertRedirect();
 $detailBaru = DetailPengadaan::where('nama_kebutuhan', 'Detail Baru')->firstOrFail();

 $this->actingAs($admin)
 ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload(['persentase_markup' => 30]))
 ->assertRedirect();
 $this->actingAs($admin)
 ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detailBaru]))
 ->assertRedirect();

 $detail->refresh();
 $this->assertSame('Batu Bata Merah', $detail->nama_kebutuhan);
 $this->assertSame('30.00', $detail->persentase_markup);
 $this->assertSame('130000.00', $detail->harga_jual);
 $this->assertDatabaseMissing('detail_pengadaan', ['id_detail_pengadaan' => $detailBaru->id_detail_pengadaan]);
 }

 public function test_draft_contract_with_approval_or_validation_evidence_stays_editable(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();

 foreach ([
 ['tanggal_persetujuan' => '2026-12-01'],
 ['tanggal_validasi' => '2026-12-02'],
 ] as $evidence) {
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $kontrak = $this->kontrak($transaksi, 'draft');
 $kontrak->update($evidence);

 $this->assertFalse($kontrak->fresh()->isLocked());

 $this->actingAs($admin)
 ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload(['persentase_markup' => 40]))
 ->assertRedirect();

 $detail->refresh();
 $this->assertSame('40.00', $detail->persentase_markup);
 $this->assertSame('140000.00', $detail->harga_jual);
 }
 }

 public function test_status_draft_governs_lock_even_with_approval_or_validation_evidence(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();

 foreach ([
 ['status' => 'disetujui', 'field' => 'tanggal_persetujuan', 'date' => '2026-12-01'],
 ['status' => 'valid', 'field' => 'tanggal_validasi', 'date' => '2026-12-02'],
 ] as $case) {
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $kontrak = $this->kontrak($transaksi, $case['status']);
 $kontrak->update([
 $case['field'] => $case['date'],
 'status_kontrak' => 'draft',
 ]);

 $this->assertSame('draft', $kontrak->fresh()->status_kontrak);
 $this->assertFalse($kontrak->fresh()->isLocked());

 $this->actingAs($admin)
 ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload(['persentase_markup' => 40]))
 ->assertRedirect();

 $detail->refresh();
 $this->assertSame('40.00', $detail->persentase_markup);
 $this->assertSame('140000.00', $detail->harga_jual);
 }
 }

 public function test_detail_validation_rejects_more_than_two_decimal_places(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $this->actingAs($admin)
 ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $this->payload(['harga_beli' => '100000.999']))
 ->assertSessionHasErrors('harga_beli');
 $this->actingAs($admin)
 ->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $this->payload(['persentase_markup' => '10.555']))
 ->assertSessionHasErrors('persentase_markup');

 $this->assertSame(0, DetailPengadaan::query()->count());

 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);

 $this->actingAs($admin)
 ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload(['harga_beli' => '100000.999']))
 ->assertSessionHasErrors('harga_beli');
 $this->actingAs($admin)
 ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload(['persentase_markup' => '10.555']))
 ->assertSessionHasErrors('persentase_markup');

 $detail->refresh();
 $this->assertSame('100000.00', $detail->harga_beli);
 $this->assertSame('10.00', $detail->persentase_markup);
 $this->assertSame('110000.00', $detail->harga_jual);
 }

 public function test_detail_accepts_two_decimal_prices_and_persists_consistent_calculation(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $response = $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload([
 'jumlah' => 3,
 'harga_beli' => '100000.99',
 'persentase_markup' => '12.50',
 ])
 );

 $detail = DetailPengadaan::query()->firstOrFail();
 $transaksi->refresh();

 $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));
 $this->assertSame('100000.99', $detail->harga_beli);
 $this->assertSame('12.50', $detail->persentase_markup);
 $this->assertSame('112501.11', $detail->harga_jual);
 $this->assertSame('300002.97', $transaksi->total_harga_beli);
 $this->assertSame('337503.33', $transaksi->total_harga_jual);

 $detail->refresh();
 $this->assertSame('100000.99', $detail->harga_beli);
 $this->assertSame('12.50', $detail->persentase_markup);
 $this->assertSame('112501.11', $detail->harga_jual);
 }

 public function test_legacy_transaction_markup_does_not_affect_detail_pricing(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 DB::table('transaksi_pengadaan')
 ->where('id_transaksi', $transaksi->id_transaksi)
 ->update(['persentase_markup' => 99]);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload([
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 ])
 )->assertRedirect();

 $detail = DetailPengadaan::query()->firstOrFail();
 $transaksi->refresh();

 $this->assertSame('99.00', $transaksi->persentase_markup);
 $this->assertSame('110000.00', $detail->harga_jual);
 $this->assertSame('1100000.00', $transaksi->total_harga_jual);
 }

 public function test_approved_and_valid_contracts_lock_pricing_permanently(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();

 foreach (['disetujui', 'valid'] as $status) {
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 1,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->kontrak($transaksi, $status);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['persentase_markup' => 40])
 )->assertStatus(423);

 $detail->refresh();
 $transaksi->refresh();
 $this->assertSame('10.00', $detail->persentase_markup);
 $this->assertSame('110000.00', $detail->harga_jual);
 $this->assertSame('110000.00', $transaksi->total_harga_jual);
 }
 }
 public function test_admin_can_delete_detail_without_operational_relations(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 2,
            'harga_beli' => 100000,
            'harga_jual' => 110000,
        ]);
        $transaksi->recalculateTotals();

        $this->actingAs($admin)
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.show', $transaksi));

        $this->assertDatabaseMissing('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
        $transaksi->refresh();
        $this->assertSame('0.00', $transaksi->total_harga_beli);
        $this->assertSame('0.00', $transaksi->total_harga_jual);
    }

    public function test_detail_with_vendor_offer_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $vendor = Vendor::factory()->create();
        $transaksi = $this->transaksi($admin);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        PenawaranVendor::create([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => 100000,
            'jumlah_ditawarkan' => 5,
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
    }

    public function test_detail_with_purchase_order_detail_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $vendor = Vendor::factory()->create();
        $transaksi = $this->transaksi($admin);
        $detail = DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'satuan' => 'sak',
        ]);
        $purchaseOrder = PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => 'PO-DETAIL-BLOCK-01',
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);
        DetailPurchaseOrder::create([
            'id_po' => $purchaseOrder->id_po,
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'nama_barang' => $detail->nama_kebutuhan,
            'jumlah_pesan' => 2,
            'satuan' => 'sak',
            'harga_beli' => 100000,
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
    }

    public function test_detail_cannot_be_accessed_through_another_transaction(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $detailLain = DetailPengadaan::factory()->create([
            'nama_kebutuhan' => 'Milik Transaksi Lain',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detailLain]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detailLain]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detailLain]), $this->payload([
                'nama_kebutuhan' => 'Percobaan Ubah',
            ]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detailLain]))
            ->assertNotFound();

        $detailLain->refresh();
        $this->assertSame('Milik Transaksi Lain', $detailLain->nama_kebutuhan);
        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detailLain->id_detail_pengadaan]);
    }

    public function test_cross_transaction_update_is_rejected_before_validation(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $transaksi = $this->transaksi($admin);
        $detailLain = DetailPengadaan::factory()->create();
        $namaAwal = $detailLain->nama_kebutuhan;

        $this->actingAs($admin)
            ->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detailLain]), [])
            ->assertNotFound();

        $detailLain->refresh();
        $this->assertSame($namaAwal, $detailLain->nama_kebutuhan);
    }
    public function test_direktur_and_penerima_lapangan_cannot_access_detail_crud(): void
    {
        $detail = DetailPengadaan::factory()->create();
        $transaksi = $detail->transaksi;

        foreach ([UserRole::DIREKTUR, UserRole::PENERIMA_LAPANGAN] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))->assertForbidden();
            $this->actingAs($user)->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))->assertForbidden();
            $this->actingAs($user)->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))->assertForbidden();
            $this->actingAs($user)->put(route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]), $this->payload())->assertForbidden();
            $this->actingAs($user)->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail]))->assertForbidden();
        }

        $this->assertDatabaseHas('detail_pengadaan', ['id_detail_pengadaan' => $detail->id_detail_pengadaan]);
    }

    public function test_guest_is_redirected_to_login_for_detail_crud(): void
    {
        $detail = DetailPengadaan::factory()->create();
        $transaksi = $detail->transaksi;

        $this->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertRedirect(route('login'));
        $this->post(route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi), $this->payload())
            ->assertRedirect(route('login'));
    }

 public function test_detail_without_selected_offer_can_change_purchase_price(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->offerFor($detail, PenawaranVendor::STATUS_TIDAK_DIPILIH, 150000);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['harga_beli' => 125000])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertSessionHasNoErrors();

 $detail->refresh();
 $transaksi->refresh();

 $this->assertSame('125000.00', $detail->harga_beli);
 $this->assertSame('137500.00', $detail->harga_jual);
 $this->assertSame('1250000.00', $transaksi->total_harga_beli);
 $this->assertSame('1375000.00', $transaksi->total_harga_jual);
 }

 public function test_detail_without_selected_offer_can_change_quantity(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 100000,
 'persentase_markup' => 10,
 'harga_jual' => 110000,
 ]);
 $this->offerFor($detail, PenawaranVendor::STATUS_TIDAK_DIPILIH, 150000);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['jumlah' => 12])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertSessionHasNoErrors();

 $detail->refresh();
 $transaksi->refresh();

 $this->assertSame(12, $detail->jumlah);
 $this->assertSame('1200000.00', $transaksi->total_harga_beli);
 $this->assertSame('1320000.00', $transaksi->total_harga_jual);
 }

 public function test_detail_with_selected_offer_rejects_manual_purchase_price_change(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 120000,
 'persentase_markup' => 10,
 'harga_jual' => 132000,
 ]);
 $offer = $this->offerFor($detail, PenawaranVendor::STATUS_DIPILIH, 120000);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->from(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['harga_beli' => 130000])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertSessionHasErrors('harga_beli')
 ->assertSessionDoesntHaveErrors('jumlah');

 $detail->refresh();
 $offer->refresh();
 $transaksi->refresh();

 $this->assertSame('120000.00', $detail->harga_beli);
 $this->assertSame('132000.00', $detail->harga_jual);
 $this->assertSame('120000.00', $offer->harga_penawaran);
 $this->assertSame('1200000.00', $transaksi->total_harga_beli);
 $this->assertSame('1320000.00', $transaksi->total_harga_jual);
 }

 public function test_detail_with_selected_offer_rejects_quantity_change(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 120000,
 'persentase_markup' => 10,
 'harga_jual' => 132000,
 ]);
 $offer = $this->offerFor($detail, PenawaranVendor::STATUS_DIPILIH, 120000);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->from(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['harga_beli' => 120000, 'jumlah' => 12])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertSessionHasErrors('jumlah')
 ->assertSessionDoesntHaveErrors('harga_beli');

 $detail->refresh();
 $offer->refresh();
 $transaksi->refresh();

 $this->assertSame(10, $detail->jumlah);
 $this->assertSame(10, $offer->jumlah_ditawarkan);
 $this->assertSame('120000.00', $detail->harga_beli);
 $this->assertSame('1200000.00', $transaksi->total_harga_beli);
 $this->assertSame('1320000.00', $transaksi->total_harga_jual);
 }

 public function test_detail_with_selected_offer_still_allows_unrelated_field_edits(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 120000,
 'persentase_markup' => 10,
 'harga_jual' => 132000,
 ]);
 $this->offerFor($detail, PenawaranVendor::STATUS_DIPILIH, 120000);
 $transaksi->recalculateTotals();

 $this->actingAs($admin)
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload([
 'nama_kebutuhan' => 'Semen Portland 50 kg',
 'spesifikasi' => 'Kemasan sak 50 kg.',
 'satuan' => 'karung',
 'harga_beli' => 120000,
 'jumlah' => 10,
 'keterangan' => 'Diperbarui tanpa mengubah harga atau jumlah.',
 ])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertSessionHasNoErrors();

 $detail->refresh();

 $this->assertSame('Semen Portland 50 kg', $detail->nama_kebutuhan);
 $this->assertSame('Kemasan sak 50 kg.', $detail->spesifikasi);
 $this->assertSame('karung', $detail->satuan);
 $this->assertSame('Diperbarui tanpa mengubah harga atau jumlah.', $detail->keterangan);
 $this->assertSame('120000.00', $detail->harga_beli);
 $this->assertSame(10, $detail->jumlah);
 $this->assertSame('132000.00', $detail->harga_jual);
 }

 public function test_quantity_can_be_changed_after_selected_offer_is_removed(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = DetailPengadaan::factory()->create([
 'id_transaksi' => $transaksi->id_transaksi,
 'jumlah' => 10,
 'harga_beli' => 120000,
 'persentase_markup' => 10,
 'harga_jual' => 132000,
 ]);
 $offer = $this->offerFor($detail, PenawaranVendor::STATUS_DIPILIH, 120000);
 $transaksi->recalculateTotals();

 $offer->update(['status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH]);
 $offer->delete();

 $this->actingAs($admin)
 ->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['harga_beli' => 120000, 'jumlah' => 12])
 )
 ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertSessionHasNoErrors();

 $detail->refresh();
 $transaksi->refresh();

        $this->assertSame(12, $detail->jumlah);
        $this->assertSame('1440000.00', $transaksi->total_harga_beli);
        $this->assertSame('1584000.00', $transaksi->total_harga_jual);
    }

    private function offerFor(DetailPengadaan $detail, string $status, float $hargaPenawaran): PenawaranVendor
 {
 return PenawaranVendor::create([
 'id_detail_pengadaan' => $detail->id_detail_pengadaan,
 'id_vendor' => Vendor::factory()->create()->id_vendor,
 'tanggal_penawaran' => '2026-12-01',
 'harga_penawaran' => $hargaPenawaran,
 'jumlah_ditawarkan' => $detail->jumlah,
 'estimasi_pengiriman' => '3 hari kerja',
 'keterangan' => null,
 'status_pemilihan' => $status,
 ]);
 }

}
