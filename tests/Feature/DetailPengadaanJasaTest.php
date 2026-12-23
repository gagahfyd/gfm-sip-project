<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DetailPengadaanJasaTest extends TestCase
{
 use RefreshDatabase;

 private function payload(array $overrides = []): array
 {
 return array_merge([
 'nama_kebutuhan' => 'Jasa Kebersihan Gedung',
 'posisi_tenaga_kerja' => 'Petugas Kebersihan',
 'spesifikasi' => 'Membersihkan area kantor setiap hari kerja.',
 'jumlah' => 3,
 'satuan' => 'orang/bulan',
 'harga_beli' => 5000000,
 'persentase_markup' => 10,
 'keterangan' => 'Shift pagi.',
 ], $overrides);
 }

 private function transaksi(User $admin, array $overrides = []): TransaksiPengadaan
 {
 return TransaksiPengadaan::factory()->create(array_merge([
 'id_pengguna' => $admin->id_pengguna,
 'jenis_pengadaan' => 'jasa',
 'status_transaksi' => 'draft',
 'persentase_markup' => 10.00,
 ], $overrides));
 }

 private function detail(TransaksiPengadaan $transaksi, array $overrides = []): DetailPengadaan
 {
 return DetailPengadaan::factory()->create(array_merge([
 'id_transaksi' => $transaksi->id_transaksi,
 'nama_kebutuhan' => 'Jasa Keamanan',
 'posisi_tenaga_kerja' => 'Satpam',
 'spesifikasi' => 'Penjagaan gerbang utama.',
 'jumlah' => 2,
 'satuan' => 'orang',
 'harga_beli' => 4000000,
 'persentase_markup' => 10,
 'harga_jual' => 4400000,
 'keterangan' => null,
 ], $overrides));
 }

 private function kontrak(TransaksiPengadaan $transaksi, array $overrides = []): Kontrak
 {
 return Kontrak::create(array_merge([
 'id_transaksi' => $transaksi->id_transaksi,
 'nomor_kontrak' => 'KTR-JASA-'.$transaksi->id_transaksi,
 'status_kontrak' => 'draft',
 ], $overrides));
 }

 public function test_schema_has_nullable_posisi_tenaga_kerja_column(): void
 {
 $columns = collect(Schema::getColumns('detail_pengadaan'))->keyBy('name');

 $this->assertArrayHasKey('posisi_tenaga_kerja', $columns);
 $this->assertTrue($columns['posisi_tenaga_kerja']['nullable']);
 }

 public function test_admin_can_create_service_detail_with_position_and_server_computes_prices(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertOk()
 ->assertSee('Posisi/Kebutuhan Tenaga Kerja')
 ->assertSee('Jumlah Tenaga Kerja')
 ->assertSee('name="posisi_tenaga_kerja"', false);

 $payload = $this->payload();
 unset($payload['persentase_markup']);

 $response = $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $payload
 );

 $detail = DetailPengadaan::query()->firstOrFail();

 $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));
 $this->assertSame('Petugas Kebersihan', $detail->posisi_tenaga_kerja);
 $this->assertSame(3, $detail->jumlah);
 $this->assertSame('5000000.00', $detail->harga_beli);
 $this->assertSame('10.00', $detail->persentase_markup);
 $this->assertSame('5500000.00', $detail->harga_jual);

 $transaksi->refresh();
 $this->assertSame('15000000.00', $transaksi->total_harga_beli);
 $this->assertSame('16500000.00', $transaksi->total_harga_jual);
 $this->assertEquals(1500000.0, $transaksi->margin());
 }

 public function test_service_detail_requires_position(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $response = $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload(['posisi_tenaga_kerja' => null])
 );

 $response->assertSessionHasErrors('posisi_tenaga_kerja');
 $this->assertSame(0, DetailPengadaan::query()->count());
 }

 public function test_service_position_is_limited_to_100_characters(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $response = $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload(['posisi_tenaga_kerja' => str_repeat('A', 101)])
 );

 $response->assertSessionHasErrors('posisi_tenaga_kerja');
 $this->assertSame(0, DetailPengadaan::query()->count());
 }

 public function test_multiple_service_positions_can_be_stored_in_one_transaction(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload()
 )->assertRedirect();

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload([
 'nama_kebutuhan' => 'Jasa Keamanan',
 'posisi_tenaga_kerja' => 'Satpam',
 'jumlah' => 2,
 'satuan' => 'orang',
 'harga_beli' => 4000000,
 'persentase_markup' => 20,
 ])
 )->assertRedirect();

 $this->assertSame(2, DetailPengadaan::query()->where('id_transaksi', $transaksi->id_transaksi)->count());
 $this->assertDatabaseHas('detail_pengadaan', [
 'id_transaksi' => $transaksi->id_transaksi,
 'posisi_tenaga_kerja' => 'Petugas Kebersihan',
 ]);
 $this->assertDatabaseHas('detail_pengadaan', [
 'id_transaksi' => $transaksi->id_transaksi,
 'posisi_tenaga_kerja' => 'Satpam',
 ]);

 $transaksi->refresh();
 $this->assertSame('23000000.00', $transaksi->total_harga_beli);
 $this->assertSame('26100000.00', $transaksi->total_harga_jual);
 $this->assertEquals(3100000.0, $transaksi->margin());
 }

 public function test_admin_can_update_service_detail_and_recalculates_totals(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertOk()
 ->assertSee('value="Satpam"', false);

 $response = $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload([
 'nama_kebutuhan' => 'Jasa Keamanan Terpadu',
 'posisi_tenaga_kerja' => 'Koordinator Keamanan',
 'jumlah' => 4,
 'satuan' => 'orang',
 'harga_beli' => 6000000,
 'persentase_markup' => 10,
 ])
 );

 $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

 $detail->refresh();
 $this->assertSame('Koordinator Keamanan', $detail->posisi_tenaga_kerja);
 $this->assertSame(4, $detail->jumlah);
 $this->assertSame('6600000.00', $detail->harga_jual);

 $transaksi->refresh();
 $this->assertSame('24000000.00', $transaksi->total_harga_beli);
 $this->assertSame('26400000.00', $transaksi->total_harga_jual);
 $this->assertEquals(2400000.0, $transaksi->margin());
 }

 public function test_update_service_detail_requires_position(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);

 $response = $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['posisi_tenaga_kerja' => null])
 );

 $response->assertSessionHasErrors('posisi_tenaga_kerja');
 $this->assertSame('Satpam', $detail->fresh()->posisi_tenaga_kerja);
 }

 public function test_goods_detail_remains_valid_without_position(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin, ['jenis_pengadaan' => 'barang']);

 $payload = $this->payload([
 'nama_kebutuhan' => 'Semen Portland',
 'posisi_tenaga_kerja' => null,
 'spesifikasi' => '50 kg per sak.',
 'jumlah' => 10,
 'satuan' => 'sak',
 'harga_beli' => 100000,
 ]);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $payload
 )->assertRedirect();

 $detail = DetailPengadaan::query()->firstOrFail();
 $this->assertNull($detail->posisi_tenaga_kerja);
 $this->assertSame('110000.00', $detail->harga_jual);

 $transaksi->refresh();
 $this->assertSame('1100000.00', $transaksi->total_harga_jual);
 }

 public function test_goods_payload_position_is_not_persisted(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin, ['jenis_pengadaan' => 'barang']);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload([
 'nama_kebutuhan' => 'Besi Beton',
 'posisi_tenaga_kerja' => 'Tidak relevan untuk barang',
 'satuan' => 'batang',
 ])
 )->assertRedirect();

 $detail = DetailPengadaan::query()->firstOrFail();
 $this->assertNull($detail->posisi_tenaga_kerja);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload([
 'nama_kebutuhan' => 'Besi Beton Ulir',
 'posisi_tenaga_kerja' => 'Tetap tidak relevan untuk barang',
 'satuan' => 'batang',
 ])
 )->assertRedirect();

 $this->assertNull($detail->fresh()->posisi_tenaga_kerja);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertOk()
 ->assertSee('Jumlah')
 ->assertDontSee('Posisi/Kebutuhan Tenaga Kerja');

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
 ->assertOk()
 ->assertDontSee('Posisi:');
 }

 public function test_service_detail_pages_display_position_and_quantity_label(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertOk()
 ->assertSee('Posisi/Kebutuhan Tenaga Kerja')
 ->assertSee('Satpam')
 ->assertSee('Jumlah Tenaga Kerja');

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
 ->assertOk()
 ->assertSee('Posisi: Satpam')
 ->assertSee('Jumlah Tenaga Kerja');
 }

 public function test_goods_detail_form_does_not_show_position_field(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin, ['jenis_pengadaan' => 'barang']);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertOk()
 ->assertSee('name="jumlah"', false)
 ->assertDontSee('Posisi/Kebutuhan Tenaga Kerja')
 ->assertDontSee('name="posisi_tenaga_kerja"', false);
 }

 public function test_submitted_contract_rejects_service_detail_crud(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);
 $this->kontrak($transaksi, ['status_kontrak' => 'diajukan']);

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload()
 )->assertStatus(423);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['posisi_tenaga_kerja' => 'Diubah saat terkunci'])
 )->assertStatus(423);

 $this->actingAs($admin)->delete(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail])
 )->assertStatus(423);

 $this->assertSame(1, DetailPengadaan::query()->where('id_transaksi', $transaksi->id_transaksi)->count());
 $this->assertSame('Satpam', $detail->fresh()->posisi_tenaga_kerja);
 }

 public function test_approval_or_validation_evidence_with_draft_status_stays_editable(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();

 foreach (['tanggal_persetujuan' => '2026-12-01', 'tanggal_validasi' => '2026-12-02'] as $field => $date) {
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);
 $this->kontrak($transaksi, ['status_kontrak' => 'draft', $field => $date]);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload(['posisi_tenaga_kerja' => 'Diubah setelah persetujuan'])
 )->assertRedirect();

 $this->assertSame('Diubah setelah persetujuan', $detail->fresh()->posisi_tenaga_kerja);
 }
 }

 public function test_direktur_and_penerima_lapangan_cannot_access_service_detail_crud(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $detail = $this->detail($transaksi);

 foreach ([UserRole::DIREKTUR, UserRole::PENERIMA_LAPANGAN] as $role) {
 $user = User::factory()->withRole($role)->create();

 $this->actingAs($user)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.create', $transaksi))
 ->assertForbidden();

 $this->actingAs($user)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload()
 )->assertForbidden();

 $this->actingAs($user)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
 ->assertForbidden();

 $this->actingAs($user)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.edit', [$transaksi, $detail]))
 ->assertForbidden();

 $this->actingAs($user)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detail]),
 $this->payload()
 )->assertForbidden();

 $this->actingAs($user)->delete(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detail])
 )->assertForbidden();
 }
 }

 public function test_service_detail_cannot_be_accessed_through_another_transaction(): void
 {
 $admin = User::factory()->withRole(UserRole::ADMIN)->create();
 $transaksi = $this->transaksi($admin);
 $transaksiLain = $this->transaksi(User::factory()->withRole(UserRole::ADMIN)->create());
 $detailLain = $this->detail($transaksiLain);

 $this->actingAs($admin)
 ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detailLain]))
 ->assertNotFound();

 $this->actingAs($admin)->post(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.store', $transaksi),
 $this->payload(['id_transaksi' => $transaksiLain->id_transaksi])
 )->assertRedirect();

 $detailBaru = DetailPengadaan::query()->where('posisi_tenaga_kerja', 'Petugas Kebersihan')->firstOrFail();
 $this->assertSame($transaksi->id_transaksi, $detailBaru->id_transaksi);

 $this->actingAs($admin)->put(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.update', [$transaksi, $detailLain]),
 $this->payload()
 )->assertNotFound();

 $this->actingAs($admin)->delete(
 route('administrasi.transaksi-pengadaan.detail-pengadaan.destroy', [$transaksi, $detailLain])
 )->assertNotFound();
 }
}
