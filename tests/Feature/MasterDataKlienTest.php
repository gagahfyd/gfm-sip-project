<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Klien;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataKlienTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_klien(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)->get(route('administrasi.klien.index'))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.klien.create'))->assertOk();

        $storeResponse = $this->actingAs($admin)->post(route('administrasi.klien.store'), [
            'nama_perusahaan' => 'PT Maju Bersama',
            'alamat' => 'Jl. Sudirman No. 12, Sragen',
            'nama_kontak' => 'Budi',
            'nomor_telepon' => '081234567890',
            'email' => 'budi@majubersama.test',
        ]);

        $klien = Klien::where('nama_perusahaan', 'PT Maju Bersama')->firstOrFail();
        $storeResponse->assertRedirect(route('administrasi.klien.show', $klien));

        $this->actingAs($admin)
            ->get(route('administrasi.klien.show', $klien))
            ->assertOk()
            ->assertSee('PT Maju Bersama');

        $this->actingAs($admin)->get(route('administrasi.klien.edit', $klien))->assertOk();

        $this->actingAs($admin)->put(route('administrasi.klien.update', $klien), [
            'nama_perusahaan' => 'PT Maju Bersama Tbk',
            'alamat' => 'Jl. Sudirman No. 12A, Sragen',
            'nama_kontak' => 'Budi Santoso',
            'nomor_telepon' => '081234567899',
            'email' => 'kontak@majubersama.test',
        ])->assertRedirect(route('administrasi.klien.show', $klien));

        $this->assertDatabaseHas('klien', [
            'id_klien' => $klien->id_klien,
            'nama_perusahaan' => 'PT Maju Bersama Tbk',
        ]);

        $this->actingAs($admin)
            ->delete(route('administrasi.klien.destroy', $klien))
            ->assertRedirect(route('administrasi.klien.index'));

        $this->assertDatabaseMissing('klien', ['id_klien' => $klien->id_klien]);
    }

    public function test_klien_validation_rejects_invalid_input(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.klien.store'), [
                'nama_perusahaan' => '',
                'alamat' => '',
                'email' => 'bukan-email',
            ])
            ->assertSessionHasErrors(['nama_perusahaan', 'alamat', 'email']);
    }

    public function test_klien_search_and_pagination_work(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        for ($i = 1; $i <= 12; $i++) {
            Klien::create([
                'nama_perusahaan' => sprintf('PT Klien %02d', $i),
                'alamat' => 'Jl. Contoh ' . $i,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('administrasi.klien.index'))
            ->assertOk()
            ->assertSee('PT Klien 01')
            ->assertDontSee('PT Klien 11');

        $this->actingAs($admin)
            ->get(route('administrasi.klien.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('PT Klien 11');

        $this->actingAs($admin)
            ->get(route('administrasi.klien.index', ['search' => 'Klien 12']))
            ->assertOk()
            ->assertSee('PT Klien 12')
            ->assertDontSee('PT Klien 01');
    }

    public function test_klien_referenced_by_transaksi_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create([
            'nama_perusahaan' => 'PT Terikat Transaksi',
            'alamat' => 'Jl. Terikat No. 1',
        ]);

        TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'nomor_transaksi' => 'TRX-KLIEN-LOCK-1',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek Lock',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Lock delete',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.klien.show', $klien))
            ->delete(route('administrasi.klien.destroy', $klien))
            ->assertRedirect(route('administrasi.klien.show', $klien))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('klien', ['id_klien' => $klien->id_klien]);
    }

    public function test_non_admin_roles_cannot_access_klien_routes(): void
    {
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create();
        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create();

        $this->get(route('administrasi.klien.index'))->assertRedirect(route('login'));
        $this->actingAs($direktur)->get(route('administrasi.klien.index'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.klien.index'))->assertForbidden();
    }
}
