<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Klien;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTenagaKerjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_tenaga_kerja(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)->get(route('administrasi.tenaga-kerja.index'))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.tenaga-kerja.create'))->assertOk();

        $response = $this->actingAs($admin)->post(route('administrasi.tenaga-kerja.store'), [
            'nama' => 'Bambang Sutrisno',
            'alamat' => 'Jl. Merdeka No. 10',
            'nomor_telepon' => '081234567890',
            'keahlian' => 'Teknisi Jaringan',
            'status' => 'tersedia',
        ]);

        $tk = TenagaKerja::where('nama', 'Bambang Sutrisno')->firstOrFail();
        $response->assertRedirect(route('administrasi.tenaga-kerja.show', $tk));

        $this->actingAs($admin)->put(route('administrasi.tenaga-kerja.update', $tk), [
            'nama' => 'Bambang S.',
            'alamat' => 'Jl. Merdeka No. 11',
            'nomor_telepon' => '081234567899',
            'keahlian' => 'Teknisi Senior',
            'status' => 'ditempatkan',
        ])->assertRedirect(route('administrasi.tenaga-kerja.show', $tk));

        $this->assertDatabaseHas('tenaga_kerja', [
            'id_tenaga_kerja' => $tk->id_tenaga_kerja,
            'nama' => 'Bambang S.',
            'status' => 'ditempatkan',
        ]);

        $this->actingAs($admin)
            ->delete(route('administrasi.tenaga-kerja.destroy', $tk))
            ->assertRedirect(route('administrasi.tenaga-kerja.index'));

        $this->assertDatabaseMissing('tenaga_kerja', ['id_tenaga_kerja' => $tk->id_tenaga_kerja]);
    }

    public function test_tenaga_kerja_validation_enforces_required_fields_and_valid_status(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.tenaga-kerja.store'), [
                'nama' => '',
                'alamat' => '',
                'nomor_telepon' => '',
                'keahlian' => '',
                'status' => 'invalid_status',
            ])
            ->assertSessionHasErrors(['nama', 'keahlian', 'status']);
    }

    public function test_tenaga_kerja_can_be_created_without_address_and_phone(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.tenaga-kerja.store'), [
                'nama' => 'Tanpa Kontak',
                'keahlian' => 'Operator',
                'status' => 'tersedia',
            ])
            ->assertRedirect();

        $tenagaKerja = TenagaKerja::where('nama', 'Tanpa Kontak')->firstOrFail();

        $this->assertNull($tenagaKerja->alamat);
        $this->assertNull($tenagaKerja->nomor_telepon);
    }

    public function test_tenaga_kerja_search_filter_and_pagination_work(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        for ($i = 1; $i <= 11; $i++) {
            TenagaKerja::create([
                'nama' => sprintf('Tenaga %02d', $i),
                'alamat' => 'Alamat ' . $i,
                'nomor_telepon' => '081200000' . $i,
                'keahlian' => 'Operator',
                'status' => 'tersedia',
            ]);
        }

        TenagaKerja::create([
            'nama' => 'Zainal Nonaktif',
            'alamat' => 'Alamat Z',
            'nomor_telepon' => '0812999999',
            'keahlian' => 'Teknisi',
            'status' => 'tidak_aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.tenaga-kerja.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Zainal Nonaktif');

        $this->actingAs($admin)
            ->get(route('administrasi.tenaga-kerja.index', ['status' => 'tidak_aktif']))
            ->assertOk()
            ->assertSee('Zainal Nonaktif')
            ->assertDontSee('Tenaga 01');

        $this->actingAs($admin)
            ->get(route('administrasi.tenaga-kerja.index', ['search' => 'Tenaga 11']))
            ->assertOk()
            ->assertSee('Tenaga 11')
            ->assertDontSee('Zainal Nonaktif');
    }

    public function test_tenaga_kerja_referenced_by_pks_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create(['nama_perusahaan' => 'PT Jasa', 'alamat' => 'Alamat']);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-TK-LOCK-1',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek Jasa',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Deskripsi',
            'persentase_markup' => 15.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);
        $tk = TenagaKerja::create([
            'nama' => 'Rudi Terikat PKS',
            'alamat' => 'Jl. PKS No. 1',
            'nomor_telepon' => '081234567891',
            'keahlian' => 'Teknisi',
            'status' => 'ditempatkan',
        ]);

        Pks::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_tenaga_kerja' => $tk->id_tenaga_kerja,
            'nomor_pks' => 'PKS-TK-LOCK-1',
            'tanggal_pembuatan' => '2026-12-02',
            'status_pks' => 'draft',
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.tenaga-kerja.show', $tk))
            ->delete(route('administrasi.tenaga-kerja.destroy', $tk))
            ->assertRedirect(route('administrasi.tenaga-kerja.show', $tk))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tenaga_kerja', ['id_tenaga_kerja' => $tk->id_tenaga_kerja]);
    }

    public function test_non_admin_roles_cannot_access_tenaga_kerja_routes(): void
    {
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();
        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();

        $this->actingAs($direktur)->get(route('administrasi.tenaga-kerja.index'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.tenaga-kerja.index'))->assertForbidden();
    }
}
