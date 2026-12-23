<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Klien;
use App\Models\PurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataVendorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_vendor(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.index'))
            ->assertOk()
            ->assertDontSee('Jenis Vendor');

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.create'))
            ->assertOk()
            ->assertDontSee('Jenis Vendor')
            ->assertDontSee('name="jenis_vendor"', false);

        $response = $this->actingAs($admin)->post(route('administrasi.vendor.store'), [
            'nama_vendor' => 'CV Sumber Jaya',
            'alamat' => 'Jl. Industri No. 5',
            'nama_kontak' => 'Andi',
            'nomor_telepon' => '081234567800',
            'email' => 'andi@sumberjaya.test',
        ]);

        $vendor = Vendor::where('nama_vendor', 'CV Sumber Jaya')->firstOrFail();
        $response->assertRedirect(route('administrasi.vendor.show', $vendor));

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.show', $vendor))
            ->assertOk()
            ->assertDontSee('Jenis Vendor');

        $this->actingAs($admin)->put(route('administrasi.vendor.update', $vendor), [
            'nama_vendor' => 'CV Sumber Jaya Abadi',
            'alamat' => 'Jl. Industri No. 5B',
            'nama_kontak' => 'Andi Wijaya',
            'nomor_telepon' => '081234567801',
            'email' => 'sales@sumberjaya.test',
        ])->assertRedirect(route('administrasi.vendor.show', $vendor));

        $this->assertDatabaseHas('vendor', [
            'id_vendor' => $vendor->id_vendor,
            'nama_vendor' => 'CV Sumber Jaya Abadi',
            'nama_kontak' => 'Andi Wijaya',
        ]);

        $this->actingAs($admin)
            ->delete(route('administrasi.vendor.destroy', $vendor))
            ->assertRedirect(route('administrasi.vendor.index'));

        $this->assertDatabaseMissing('vendor', ['id_vendor' => $vendor->id_vendor]);
    }

    public function test_vendor_validation_requires_only_nama_vendor_and_alamat_without_jenis_vendor(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.vendor.store'), [
                'nama_vendor' => '',
                'alamat' => '',
            ])
            ->assertSessionHasErrors(['nama_vendor', 'alamat'])
            ->assertSessionDoesntHaveErrors('jenis_vendor');

        $this->actingAs($admin)
            ->post(route('administrasi.vendor.store'), [
                'nama_vendor' => 'CV Tanpa Klasifikasi',
                'alamat' => 'Jl. Merdeka No. 1',
                'jenis_vendor' => 'jasa',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('vendor', [
            'nama_vendor' => 'CV Tanpa Klasifikasi',
            'alamat' => 'Jl. Merdeka No. 1',
        ]);
    }

    public function test_vendor_search_and_pagination_work(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        for ($i = 1; $i <= 11; $i++) {
            Vendor::create([
                'nama_vendor' => sprintf('CV Mitra %02d', $i),
                'alamat' => 'Alamat ' . $i,
            ]);
        }

        Vendor::create([
            'nama_vendor' => 'PT Logistik Nusantara',
            'alamat' => 'Alamat Logistik',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('PT Logistik Nusantara');

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.index', ['jenis_vendor' => 'jasa']))
            ->assertOk()
            ->assertSee('CV Mitra 01')
            ->assertDontSee('name="jenis_vendor"', false);

        $this->actingAs($admin)
            ->get(route('administrasi.vendor.index', ['search' => 'Mitra 11']))
            ->assertOk()
            ->assertSee('CV Mitra 11')
            ->assertDontSee('PT Logistik Nusantara');
    }

    public function test_vendor_referenced_by_purchase_order_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create(['nama_perusahaan' => 'PT Klien', 'alamat' => 'Alamat']);
        $vendor = Vendor::create([
            'nama_vendor' => 'CV Vendor Terikat',
            'alamat' => 'Alamat Vendor',
        ]);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-VND-LOCK-1',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek PO',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Deskripsi',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_po' => 'PO-VND-LOCK-1',
            'tanggal_po' => '2026-12-02',
            'status_po' => 'diterbitkan',
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.vendor.show', $vendor))
            ->delete(route('administrasi.vendor.destroy', $vendor))
            ->assertRedirect(route('administrasi.vendor.show', $vendor))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('vendor', ['id_vendor' => $vendor->id_vendor]);
    }

    public function test_non_admin_roles_cannot_access_vendor_routes(): void
    {
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();
        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();

        $this->actingAs($direktur)->get(route('administrasi.vendor.index'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.vendor.index'))->assertForbidden();
    }
}
