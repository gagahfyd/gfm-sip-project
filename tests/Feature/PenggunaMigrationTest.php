<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenggunaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_table_has_the_current_schema_and_no_legacy_users_table(): void
    {
        $this->assertTrue(Schema::hasTable('pengguna'));
        $this->assertFalse(Schema::hasTable('users'));

        $this->assertTrue(Schema::hasColumns('pengguna', [
            'id_pengguna',
            'nama',
            'username',
            'password',
            'role',
            'status',
        ]));

        $this->assertFalse(Schema::hasColumn('pengguna', 'name'));
        $this->assertFalse(Schema::hasColumn('pengguna', 'email'));
        $this->assertFalse(Schema::hasColumn('pengguna', 'email_verified_at'));
        $this->assertFalse(Schema::hasColumn('pengguna', 'remember_token'));
    }

    public function test_username_is_unique(): void
    {
        User::factory()->create([
            'username' => 'unik.user',
        ]);

        $this->expectException(QueryException::class);

        User::factory()->create([
            'username' => 'unik.user',
        ]);
    }

    public function test_status_defaults_to_active(): void
    {
        DB::table('pengguna')->insert([
            'nama' => 'Tanpa Status',
            'username' => 'tanpa.status',
            'password' => bcrypt('SecretPass123!'),
            'role' => UserRole::ADMIN->value,
        ]);

        $row = DB::table('pengguna')->where('username', 'tanpa.status')->first();

        $this->assertSame(1, (int) $row->status);
    }

    public function test_username_is_persisted_in_lowercase(): void
    {
        $user = User::factory()->create(['username' => '  Mixed.Case  ']);

        $this->assertSame('mixed.case', $user->fresh()->username);
        $this->assertSame('mixed.case', DB::table('pengguna')->where('id_pengguna', $user->id_pengguna)->value('username'));
    }

    public function test_seeded_accounts_authenticate_with_username_and_hashed_password(): void
    {
        putenv('SEED_ADMIN_PASSWORD=AdminSeedPass!111');
        putenv('SEED_DIREKTUR_PASSWORD=DirekturSeedPass!222');
        putenv('SEED_LAPANGAN_PASSWORD=LapanganSeedPass!333');

        try {
            $this->seed(UserSeeder::class);
        } finally {
            putenv('SEED_ADMIN_PASSWORD');
            putenv('SEED_DIREKTUR_PASSWORD');
            putenv('SEED_LAPANGAN_PASSWORD');
        }

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertNotSame('AdminSeedPass!111', $admin->password);

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'AdminSeedPass!111',
        ])->assertRedirect(route('administrasi.index'));

        $this->assertAuthenticatedAs($admin);
    }
}
