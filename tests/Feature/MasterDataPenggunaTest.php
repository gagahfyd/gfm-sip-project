<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Klien;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_pengguna_with_hashed_password(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)->get(route('administrasi.pengguna.index'))->assertOk();
        $this->actingAs($admin)->get(route('administrasi.pengguna.create'))->assertOk();

        $response = $this->actingAs($admin)->post(route('administrasi.pengguna.store'), [
            'nama' => 'Staf Baru',
            'username' => 'staf_baru',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'role' => UserRole::PENERIMA_LAPANGAN->value,
            'status' => '1',
        ]);

        $created = User::where('username', 'staf_baru')->firstOrFail();
        $response->assertRedirect(route('administrasi.pengguna.show', $created));

        $this->assertNotSame('SecretPass123!', $created->password);
        $this->assertTrue(Hash::check('SecretPass123!', $created->password));

        $this->actingAs($admin)
            ->get(route('administrasi.pengguna.show', $created))
            ->assertOk()
            ->assertSee('Staf Baru')
            ->assertDontSee('SecretPass123!')
            ->assertDontSee($created->password);

        $this->actingAs($admin)->put(route('administrasi.pengguna.update', $created), [
            'nama' => 'Staf Baru Updated',
            'username' => 'staf_baru',
            'role' => UserRole::DIREKTUR->value,
            'status' => '0',
        ])->assertRedirect(route('administrasi.pengguna.show', $created));

        $created->refresh();
        $this->assertSame('Staf Baru Updated', $created->nama);
        $this->assertSame(UserRole::DIREKTUR, $created->role);
        $this->assertFalse($created->status);

        $this->actingAs($admin)
            ->delete(route('administrasi.pengguna.destroy', $created))
            ->assertRedirect(route('administrasi.pengguna.index'));

        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $created->id_pengguna]);
    }

    public function test_username_is_normalized_to_lowercase_on_create(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('administrasi.pengguna.store'), [
                'nama' => 'Staf Kapital',
                'username' => '  Staf.Kapital  ',
                'password' => 'SecretPass123!',
                'password_confirmation' => 'SecretPass123!',
                'role' => UserRole::PENERIMA_LAPANGAN->value,
                'status' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengguna', [
            'username' => 'staf.kapital',
        ]);
    }

    public function test_pengguna_enforces_unique_username(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create([
            'username' => 'existing_user',
        ]);

        $this->actingAs($admin)
            ->post(route('administrasi.pengguna.store'), [
                'nama' => 'Duplikat',
                'username' => 'existing_user',
                'password' => 'SecretPass123!',
                'password_confirmation' => 'SecretPass123!',
                'role' => UserRole::ADMIN->value,
                'status' => '1',
            ])
            ->assertSessionHasErrors(['username']);
    }

    public function test_admin_can_toggle_status_and_reset_password_and_inactive_user_cannot_login(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $target = User::factory()->withRole(UserRole::DIREKTUR)->create([
            'username' => 'direktur_uji',
            'password' => 'OldPass123!',
            'status' => true,
        ]);

        // Reset password
        $this->actingAs($admin)
            ->patch(route('administrasi.pengguna.reset-password', $target), [
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertRedirect(route('administrasi.pengguna.show', $target));

        $this->assertTrue(Hash::check('NewPass123!', $target->fresh()->password));

        // Active user can login
        $this->actingAs($admin)->post('/logout');

        $this->post('/login', [
            'username' => $target->username,
            'password' => 'NewPass123!',
        ])->assertRedirect(route('direktur.index'));
        $this->assertAuthenticatedAs($target);

        $this->post('/logout');

        // Deactivate account
        $this->actingAs($admin)
            ->patch(route('administrasi.pengguna.toggle-status', $target))
            ->assertRedirect(route('administrasi.pengguna.show', $target));

        $this->assertFalse($target->fresh()->status);

        // Logout admin and attempt login as inactive user
        $this->actingAs($admin)->post('/logout');

        $this->post('/login', [
            'username' => $target->username,
            'password' => 'NewPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_cannot_change_own_role_or_status_or_delete_self(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create([
            'status' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('administrasi.pengguna.update', $admin), [
                'nama' => $admin->nama,
                'username' => $admin->username,
                'role' => UserRole::DIREKTUR->value,
                'status' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('administrasi.pengguna.update', $admin), [
                'nama' => $admin->nama,
                'username' => $admin->username,
                'role' => UserRole::ADMIN->value,
                'status' => '0',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('administrasi.pengguna.toggle-status', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('administrasi.pengguna.destroy', $admin))
            ->assertForbidden();
    }

    public function test_pengguna_with_transaksi_relation_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $otherAdmin = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create(['nama_perusahaan' => 'PT Klien', 'alamat' => 'Alamat']);

        TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $otherAdmin->id_pengguna,
            'nomor_transaksi' => 'TRX-USR-LOCK-1',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek Lock',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Deskripsi',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $this->actingAs($admin)
            ->from(route('administrasi.pengguna.show', $otherAdmin))
            ->delete(route('administrasi.pengguna.destroy', $otherAdmin))
            ->assertRedirect(route('administrasi.pengguna.show', $otherAdmin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $otherAdmin->id_pengguna]);
    }

    public function test_pengguna_search_filter_pagination_and_authorization(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['nama' => 'Admin Utama']);
        $direktur = User::factory()->withRole(UserRole::DIREKTUR)->create(['nama' => 'Direktur Uji']);
        $lapangan = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['nama' => 'Lapangan Uji']);

        for ($i = 1; $i <= 10; $i++) {
            User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create([
                'nama' => sprintf('Zebra User %02d', $i),
                'status' => false,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('administrasi.pengguna.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Zebra User');

        $this->actingAs($admin)
            ->get(route('administrasi.pengguna.index', ['role' => UserRole::DIREKTUR->value, 'status' => '1']))
            ->assertOk()
            ->assertSee('Direktur Uji')
            ->assertDontSee('Lapangan Uji');

        $this->actingAs($admin)
            ->get(route('administrasi.pengguna.index', ['search' => 'Admin Utama']))
            ->assertOk()
            ->assertSee('Admin Utama');

        $this->actingAs($direktur)->get(route('administrasi.pengguna.index'))->assertForbidden();
        $this->actingAs($lapangan)->get(route('administrasi.pengguna.index'))->assertForbidden();
    }
}
