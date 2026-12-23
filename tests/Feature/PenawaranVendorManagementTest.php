<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Kontrak;
use App\Models\PenawaranVendor;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenawaranVendorManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->withRole(UserRole::ADMIN)->create();
    }

    private function transaksi(User $admin, array $overrides = []): TransaksiPengadaan
    {
        return TransaksiPengadaan::factory()->create(array_merge([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
            'persentase_markup' => 10.00,
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ], $overrides));
    }

    private function detail(TransaksiPengadaan $transaksi, array $overrides = []): DetailPengadaan
    {
        return DetailPengadaan::factory()->create(array_merge([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Semen Portland',
            'spesifikasi' => 'Sak 50 kg',
            'jumlah' => 10,
            'satuan' => 'sak',
            'harga_beli' => 100000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 110000.00,
        ], $overrides));
    }

    private function vendor(array $overrides = []): Vendor
    {
        return Vendor::factory()->create(array_merge([
            'nama_vendor' => 'CV Sumber Bangunan',
            'nama_kontak' => 'Andi',
            'nomor_telepon' => '081234567890',
        ], $overrides));
    }

    private function offer(DetailPengadaan $detail, Vendor $vendor, array $overrides = []): PenawaranVendor
    {
        return PenawaranVendor::create(array_merge([
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 120000.00,
            'jumlah_ditawarkan' => $detail->jumlah,
            'estimasi_pengiriman' => '3 hari kerja',
            'keterangan' => null,
        ], $overrides));
    }

    private function payload(Vendor $vendor, array $overrides = []): array
    {
        return array_merge([
            'id_vendor' => $vendor->id_vendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => 120000.00,
            'jumlah_ditawarkan' => 10,
            'estimasi_pengiriman' => '5 hari kerja',
            'keterangan' => 'Harga sudah termasuk pengiriman.',
        ], $overrides);
    }

    private function kontrak(TransaksiPengadaan $transaksi, string $status): Kontrak
    {
        return Kontrak::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nomor_kontrak' => 'KTR-'.$transaksi->id_transaksi.'-'.$status,
            'status_kontrak' => $status,
        ]);
    }

    public function test_goods_detail_displays_offer_comparison_and_actions_for_admin(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);

        $selected = $this->offer($detail, $this->vendor([
            'nama_vendor' => 'CV Terpilih',
            'nama_kontak' => 'Kontak Tersembunyi',
            'nomor_telepon' => '089999999999',
        ]), [
            'harga_penawaran' => 120000.00,
            'tanggal_penawaran' => '2026-11-28',
            'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
        ]);
        $other = $this->offer($detail, $this->vendor([
            'nama_vendor' => 'CV Pembanding',
            'nama_kontak' => 'Kontak Pembanding',
            'nomor_telepon' => '088888888888',
        ]), [
            'harga_penawaran' => 125000.50,
            'tanggal_penawaran' => '2026-11-29',
            'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Perbandingan Penawaran Vendor')
            ->assertSee('CV Terpilih')
            ->assertSee('CV Pembanding')
            ->assertSee('Dipilih')
            ->assertDontSee('Tidak dipilih')
            ->assertDontSee('Kontak Tersembunyi')
            ->assertDontSee('089999999999')
            ->assertDontSee('28/11/2026')
            ->assertDontSee('<th scope="col" class="text-center">Tanggal</th>', false)
            ->assertDontSee('<th scope="col" class="text-center">Status</th>', false)
            ->assertSee('Rp 125.000,50')
            ->assertSee('Rp 1.250.005,00')
            ->assertSee(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $other]), false)
            ->assertDontSee('action="'.route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $selected]).'"', false)
            ->assertSee(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $other]), false)
            ->assertDontSee('action="'.route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $selected]).'"', false);
    }

    public function test_service_detail_does_not_display_offer_comparison(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, ['jenis_pengadaan' => 'jasa']);
        $detail = $this->detail($transaksi, [
            'nama_kebutuhan' => 'Tenaga Pengawas',
            'posisi_tenaga_kerja' => 'Supervisor lapangan',
            'jumlah' => 2,
            'satuan' => 'orang',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertOk()
            ->assertDontSee('Perbandingan Penawaran Vendor')
            ->assertDontSee('Tambah Penawaran');
    }

    public function test_create_form_lists_all_available_vendors_and_shows_quick_link(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendorA = $this->vendor(['nama_vendor' => 'CV Bahan Bangunan']);
        $vendorB = $this->vendor(['nama_vendor' => 'PT Mitra Logistik']);
        $vendorC = $this->vendor(['nama_vendor' => 'UD Sumber Utama']);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Tambah Penawaran')
            ->assertSee('CV Bahan Bangunan')
            ->assertSee('PT Mitra Logistik')
            ->assertSee('UD Sumber Utama')
            ->assertSee('+ Tambah Vendor Baru')
            ->assertSee(route('administrasi.vendor.store'), false)
            ->assertDontSee('Belum ada data vendor')
            ->assertSee('value="'.$detail->jumlah.'"', false);

        $offer = $this->offer($detail, $vendorA);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $offer]))
            ->assertOk()
            ->assertSee('+ Tambah Vendor Baru')
            ->assertSee(route('administrasi.vendor.store'), false)
            ->assertSee($vendorB->nama_vendor)
            ->assertSee($vendorC->nama_vendor);
    }

    public function test_create_offer_form_displays_empty_state_when_no_vendor_exists(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Belum ada data vendor')
            ->assertSee(route('administrasi.vendor.create'), false)
            ->assertDontSee('Simpan Penawaran');
    }

    public function test_admin_can_store_offer_without_changing_detail_price_or_selection(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $transaksi->recalculateTotals();
        $vendor = $this->vendor();

        $response = $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor)
        );

        $offer = PenawaranVendor::query()->firstOrFail();

        $response->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('success');

        $this->assertSame($detail->id_detail_pengadaan, $offer->id_detail_pengadaan);
        $this->assertSame($vendor->id_vendor, $offer->id_vendor);
        $this->assertSame('120000.00', $offer->harga_penawaran);
        $this->assertSame(10, $offer->jumlah_ditawarkan);
        $this->assertSame(PenawaranVendor::STATUS_TIDAK_DIPILIH, $offer->status_pemilihan);

        $detail->refresh();
        $transaksi->refresh();

        $this->assertSame('100000.00', $detail->harga_beli);
        $this->assertSame('110000.00', $detail->harga_jual);
        $this->assertSame('1000000.00', $transaksi->total_harga_beli);
        $this->assertSame('1100000.00', $transaksi->total_harga_jual);
    }

    public function test_offer_request_rejects_protected_foreign_key_and_selection_fields(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendor = $this->vendor();

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor, [
                'id_detail_pengadaan' => $detail->id_detail_pengadaan,
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ])
        )->assertSessionHasErrors(['id_detail_pengadaan', 'status_pemilihan']);

        $this->assertDatabaseCount('penawaran_vendor', 0);
    }

    public function test_store_rejects_duplicate_vendor_on_same_detail(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendor = $this->vendor();
        $this->offer($detail, $vendor);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor)
        )->assertSessionHasErrors('id_vendor');

        $this->assertDatabaseCount('penawaran_vendor', 1);
    }

    public function test_store_rejects_quantity_that_does_not_match_detail_quantity(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendor = $this->vendor();

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor, ['jumlah_ditawarkan' => 9])
        )->assertSessionHasErrors('jumlah_ditawarkan');

        $this->assertDatabaseCount('penawaran_vendor', 0);
    }

    public function test_store_accepts_any_vendor_and_rejects_invalid_amount(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendor = $this->vendor(['nama_vendor' => 'PT Vendor Barang Umum']);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor, ['harga_penawaran' => -1])
        )->assertSessionHasErrors('harga_penawaran');

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor, ['harga_penawaran' => 1000.123])
        )->assertSessionHasErrors('harga_penawaran');

        $this->assertDatabaseCount('penawaran_vendor', 0);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor, ['harga_penawaran' => 115000.00])
        )->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $this->assertDatabaseHas('penawaran_vendor', [
            'id_detail_pengadaan' => $detail->id_detail_pengadaan,
            'id_vendor' => $vendor->id_vendor,
        ]);
    }

    public function test_service_transaction_rejects_offer_routes(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin, ['jenis_pengadaan' => 'jasa']);
        $detail = $this->detail($transaksi, ['posisi_tenaga_kerja' => 'Supervisor lapangan']);
        $vendor = $this->vendor();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertForbidden();

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor)
        )->assertForbidden();

        $this->assertDatabaseCount('penawaran_vendor', 0);
    }

    public function test_admin_can_select_one_offer_and_sync_detail_and_transaction_prices(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $offer = $this->offer($detail, $this->vendor([
            'nama_vendor' => 'CV Terpilih',
        ]), ['harga_penawaran' => 130000.00]);

        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer])
        )->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $offer->refresh();
        $detail->refresh();
        $transaksi->refresh();

        $this->assertSame(PenawaranVendor::STATUS_DIPILIH, $offer->status_pemilihan);
        $this->assertSame('130000.00', $detail->harga_beli);
        $this->assertSame('143000.00', $detail->harga_jual);
        $this->assertSame('1300000.00', $transaksi->total_harga_beli);
        $this->assertSame('1430000.00', $transaksi->total_harga_jual);
    }

    public function test_selecting_another_offer_moves_selection_and_keeps_exactly_one_selected(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $offer1 = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Satu']), [
            'harga_penawaran' => 110000.00,
            'estimasi_pengiriman' => '2 hari kerja',
        ]);
        $offer2 = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Dua']), [
            'harga_penawaran' => 120000.00,
            'estimasi_pengiriman' => '4 hari kerja',
        ]);

        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer1])
        );
        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer2])
        );

        $offer1->refresh();
        $offer2->refresh();
        $detail->refresh();

        $this->assertSame(PenawaranVendor::STATUS_TIDAK_DIPILIH, $offer1->status_pemilihan);
        $this->assertSame(PenawaranVendor::STATUS_DIPILIH, $offer2->status_pemilihan);
        $this->assertSame(1, $detail->penawaranVendor()->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)->count());
        $this->assertSame(2, $detail->penawaranVendor()->count());
        $this->assertSame('110000.00', $offer1->harga_penawaran);
        $this->assertSame('2 hari kerja', $offer1->estimasi_pengiriman);
        $this->assertSame('120000.00', $offer2->harga_penawaran);
        $this->assertSame('4 hari kerja', $offer2->estimasi_pengiriman);
        $this->assertSame('120000.00', $detail->harga_beli);
        $this->assertSame('132000.00', $detail->harga_jual);

        // Switch back to the original offer without modifying or deleting either offer.
        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer1])
        );

        $offer1->refresh();
        $offer2->refresh();
        $detail->refresh();

        $this->assertSame(PenawaranVendor::STATUS_DIPILIH, $offer1->status_pemilihan);
        $this->assertSame(PenawaranVendor::STATUS_TIDAK_DIPILIH, $offer2->status_pemilihan);
        $this->assertSame(1, $detail->penawaranVendor()->where('status_pemilihan', PenawaranVendor::STATUS_DIPILIH)->count());
        $this->assertSame(2, $detail->penawaranVendor()->count());
        $this->assertSame('110000.00', $detail->harga_beli);
        $this->assertSame('121000.00', $detail->harga_jual);
    }

    public function test_updating_selected_offer_resyncs_price_but_updating_unselected_offer_does_not(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $selected = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Terpilih']), [
            'harga_penawaran' => 120000.00,
        ]);
        $other = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Pembanding']), [
            'harga_penawaran' => 125000.00,
        ]);

        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $selected])
        );

        $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $selected]),
            $this->payload($selected->vendor, ['harga_penawaran' => 140000.00, 'jumlah_ditawarkan' => 10])
        )->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $detail->refresh();
        $transaksi->refresh();

        $this->assertSame('140000.00', $detail->harga_beli);
        $this->assertSame('154000.00', $detail->harga_jual);
        $this->assertSame('1400000.00', $transaksi->total_harga_beli);

        $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $other]),
            $this->payload($other->vendor, ['harga_penawaran' => 90000.00, 'jumlah_ditawarkan' => 10])
        )->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $detail->refresh();
        $this->assertSame('140000.00', $detail->harga_beli);
        $this->assertSame(PenawaranVendor::STATUS_DIPILIH, $selected->fresh()->status_pemilihan);
    }

    public function test_update_rejects_changing_to_vendor_that_already_has_offer_on_detail(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $vendor1 = $this->vendor(['nama_vendor' => 'CV Satu']);
        $vendor2 = $this->vendor(['nama_vendor' => 'CV Dua']);
        $this->offer($detail, $vendor1);
        $offer2 = $this->offer($detail, $vendor2);

        $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $offer2]),
            $this->payload($vendor1, ['jumlah_ditawarkan' => 10])
        )->assertSessionHasErrors('id_vendor');

        $this->assertSame($vendor2->id_vendor, $offer2->fresh()->id_vendor);
    }

    public function test_admin_can_delete_unselected_offer_but_selected_offer_requires_replacement(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $selected = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Terpilih']), [
            'harga_penawaran' => 120000.00,
        ]);
        $other = $this->offer($detail, $this->vendor(['nama_vendor' => 'CV Pembanding']), [
            'harga_penawaran' => 125000.00,
        ]);

        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $selected])
        );

        $this->actingAs($admin)
            ->from(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->delete(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $selected]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('penawaran_vendor', ['id_penawaran' => $selected->id_penawaran]);

        $this->actingAs($admin)->delete(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $other])
        )->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]));

        $this->assertDatabaseMissing('penawaran_vendor', ['id_penawaran' => $other->id_penawaran]);
        $this->assertSame('120000.00', $detail->fresh()->harga_beli);
    }

    public function test_locked_transaction_rejects_all_offer_mutations_and_redirects_forms(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $offer = $this->offer($detail, $this->vendor());
        $this->kontrak($transaksi, 'diajukan');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $offer]))
            ->assertRedirect(route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertSessionHas('error');

        $vendor = $this->vendor(['nama_vendor' => 'CV Baru']);

        $this->actingAs($admin)->post(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.store', [$transaksi, $detail]),
            $this->payload($vendor)
        )->assertStatus(423);

        $this->actingAs($admin)->put(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $offer]),
            $this->payload($offer->vendor, ['harga_penawaran' => 99000.00, 'jumlah_ditawarkan' => 10])
        )->assertStatus(423);

        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer])
        )->assertStatus(423);

        $this->actingAs($admin)->delete(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.destroy', [$transaksi, $detail, $offer])
        )->assertStatus(423);

        $this->assertDatabaseCount('penawaran_vendor', 1);
        $this->assertSame('120000.00', $offer->fresh()->harga_penawaran);
        $this->assertSame(PenawaranVendor::STATUS_TIDAK_DIPILIH, $offer->fresh()->status_pemilihan);
        $this->assertSame('100000.00', $detail->fresh()->harga_beli);
    }

    public function test_offer_from_another_detail_or_transaction_is_not_accessible(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $otherTransaksi = $this->transaksi($admin);
        $otherDetail = $this->detail($otherTransaksi);
        $otherOffer = $this->offer($otherDetail, $this->vendor());

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $otherOffer]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(
                route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.update', [$transaksi, $detail, $otherOffer]),
                $this->payload($otherOffer->vendor, ['jumlah_ditawarkan' => 10])
            )
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $otherDetail]))
            ->assertNotFound();
    }

    public function test_non_admin_and_guest_cannot_manage_offers(): void
    {
        $admin = $this->admin();
        $transaksi = $this->transaksi($admin);
        $detail = $this->detail($transaksi);
        $offer = $this->offer($detail, $this->vendor());

        $this->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertRedirect(route('login'));

        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();

        $offer->update(['status_pemilihan' => PenawaranVendor::STATUS_DIPILIH]);
        $detail->update(['harga_beli' => 120000.00, 'harga_jual' => 132000.00]);
        $transaksi->recalculateTotals();

        $this->actingAs($direktur)
            ->get(route('direktur.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee(route('direktur.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]), false);

        $this->actingAs($direktur)
            ->get(route('direktur.transaksi-pengadaan.detail-pengadaan.show', [$transaksi, $detail]))
            ->assertOk()
            ->assertSee('Perbandingan Penawaran Vendor')
            ->assertSee($offer->vendor->nama_vendor)
            ->assertSee('Dipilih')
            ->assertDontSee('Tambah Penawaran')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');

        $this->actingAs($direktur)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.create', [$transaksi, $detail]))
            ->assertForbidden();

        $this->actingAs($direktur)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$transaksi, $detail, $offer])
        )->assertForbidden();

        $penerima = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();

        $this->actingAs($penerima)
            ->get(route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.edit', [$transaksi, $detail, $offer]))
            ->assertForbidden();
    }

    public function test_goods_transaction_and_contract_readiness_expose_vendor_offer_navigation_and_respect_jasa_and_locks(): void
    {
        $admin = $this->admin();
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();

        // 1. Unlocked goods transaction: shows status + Kelola Penawaran link on transaction detail & contract create
        $goodsTx = $this->transaksi($admin, ['jenis_pengadaan' => 'barang']);
        $goodsDetail = $this->detail($goodsTx);
        $offerUrl = route('administrasi.transaksi-pengadaan.detail-pengadaan.show', [$goodsTx, $goodsDetail]).'#penawaran';

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $goodsTx))
            ->assertOk()
            ->assertSee('Penawaran Vendor')
            ->assertSee('Belum dipilih')
            ->assertSee('Kelola Penawaran')
            ->assertSee('href="'.$offerUrl.'"', false);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.create', $goodsTx))
            ->assertOk()
            ->assertSee('Belum dipilih (Kelola Penawaran)')
            ->assertSee('href="'.$offerUrl.'"', false);

        // Director sees read-only status, never Kelola Penawaran
        $this->actingAs($direktur)
            ->get(route('direktur.transaksi-pengadaan.show', $goodsTx))
            ->assertOk()
            ->assertSee('Penawaran Vendor')
            ->assertSee('Belum dipilih')
            ->assertDontSee('Kelola Penawaran');

        // After selecting a vendor offer, transaction detail shows selected vendor name
        $vendor = $this->vendor(['nama_vendor' => 'PT Vendor Pilihan UX']);
        $offer = $this->offer($goodsDetail, $vendor);
        $this->actingAs($admin)->patch(
            route('administrasi.transaksi-pengadaan.detail-pengadaan.penawaran-vendor.pilih', [$goodsTx, $goodsDetail, $offer])
        );

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $goodsTx))
            ->assertOk()
            ->assertSee('PT Vendor Pilihan UX')
            ->assertDontSee('Belum dipilih')
            ->assertSee('Kelola Penawaran');

        // Locked contract hides Kelola Penawaran
        Kontrak::factory()->create([
            'id_transaksi' => $goodsTx->id_transaksi,
            'status_kontrak' => 'diajukan',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $goodsTx))
            ->assertOk()
            ->assertSee('PT Vendor Pilihan UX')
            ->assertDontSee('Kelola Penawaran');

        // 2. Service (Jasa) transaction remains completely unchanged without Vendor Offer UI
        $jasaTx = $this->transaksi($admin, ['jenis_pengadaan' => 'jasa']);
        $this->detail($jasaTx, [
            'nama_kebutuhan' => 'Tenaga Keamanan',
            'posisi_tenaga_kerja' => 'Satpam',
            'satuan' => 'orang',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $jasaTx))
            ->assertOk()
            ->assertDontSee('Penawaran Vendor')
            ->assertDontSee('Kelola Penawaran');
    }
}
