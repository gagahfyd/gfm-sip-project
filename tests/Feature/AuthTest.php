<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_rendered_by_guest(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('GFM SIP');
        $response->assertSee('Nama Pengguna');
        $response->assertSee('Kata Sandi');
        $response->assertSee('aria-label="Tampilkan kata sandi"', false);
        $response->assertDontSee('Masuk ke Akun Internal');
        $response->assertDontSee('Akses terbatas untuk pengguna internal');
        $response->assertDontSee('Ingat sesi saya');
    }

    public function test_user_can_login_with_valid_username_and_session_is_regenerated(): void
    {
        $user = User::factory()->withRole(UserRole::StafAdministrasi)->create([
            'username' => 'admin.test',
            'password' => 'SecretPass123!',
        ]);

        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'username' => 'admin.test',
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
        $response->assertRedirect(route('administrasi.index'));
    }

    public function test_login_accepts_username_in_different_case_and_trims_spaces(): void
    {
        $user = User::factory()->withRole(UserRole::StafAdministrasi)->create([
            'username' => 'Admin.Kapital',
            'password' => 'SecretPass123!',
        ]);

        $this->assertSame('admin.kapital', $user->fresh()->username);

        $this->post('/login', [
            'username' => '  ADMIN.KAPITAL  ',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('administrasi.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_wrong_password_and_error_is_generic(): void
    {
        User::factory()->withRole(UserRole::Direktur)->create([
            'username' => 'direktur.test',
            'password' => 'SecretPass123!',
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'direktur.test',
            'password' => 'WrongPassword!',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'username' => 'Nama pengguna atau kata sandi yang Anda masukkan tidak sesuai.',
        ]);
    }

    public function test_user_cannot_login_with_unregistered_username_and_error_matches_wrong_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => 'tidak.terdaftar',
            'password' => 'AnyPassword123!',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'username' => 'Nama pengguna atau kata sandi yang Anda masukkan tidak sesuai.',
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->withRole(UserRole::Direktur)->create([
            'username' => 'nonaktif.user',
            'password' => 'SecretPass123!',
            'status' => false,
        ]);

        $this->from('/login')->post('/login', [
            'username' => 'nonaktif.user',
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts_and_rejects_next_attempt(): void
    {
        User::factory()->withRole(UserRole::StafAdministrasi)->create([
            'username' => 'rate.limit',
            'password' => 'SecretPass123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'username' => 'rate.limit',
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('username');
        }

        $blockedResponse = $this->from('/login')->post('/login', [
            'username' => 'rate.limit',
            'password' => 'SecretPass123!',
        ]);

        $this->assertGuest();
        $blockedResponse->assertRedirect('/login');
        $blockedResponse->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('username')
        );
    }

    public function test_successful_login_clears_rate_limiter(): void
    {
        $user = User::factory()->withRole(UserRole::Direktur)->create([
            'username' => 'clear.limit',
            'password' => 'SecretPass123!',
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->from('/login')->post('/login', [
                'username' => 'clear.limit',
                'password' => 'WrongPassword!',
            ]);
        }

        $key = 'clear.limit|127.0.0.1';
        $this->assertSame(3, RateLimiter::attempts($key));

        $this->post('/login', [
            'username' => 'clear.limit',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('direktur.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_login_rate_limiter_normalizes_username_case_variations(): void
    {
        User::factory()->withRole(UserRole::StafPenerimaLapangan)->create([
            'username' => 'case.user',
            'password' => 'SecretPass123!',
        ]);

        $variations = [
            'case.user',
            'Case.User',
            'CASE.USER',
            ' Case.User ',
            'cAsE.uSeR',
        ];

        foreach ($variations as $username) {
            $this->from('/login')->post('/login', [
                'username' => $username,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('username');
        }

        $blockedResponse = $this->from('/login')->post('/login', [
            'username' => 'case.user',
            'password' => 'SecretPass123!',
        ]);

        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('username')
        );
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->withRole(UserRole::StafAdministrasi)->create();

        $this->actingAs($user);
        $oldToken = session()->token();

        $response = $this->post('/logout');

        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_accessing_login_page_is_redirected_to_role_home(): void
    {
        $user = User::factory()->withRole(UserRole::Direktur)->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('direktur.index'));
    }

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_seeder_creates_distinct_hashed_passwords_and_does_not_overwrite_existing_accounts(): void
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

        $this->assertDatabaseCount('pengguna', 3);

        $admin = User::where('username', 'admin')->firstOrFail();
        $direktur = User::where('username', 'direktur')->firstOrFail();
        $lapangan = User::where('username', 'lapangan')->firstOrFail();

        $this->assertSame(UserRole::StafAdministrasi, $admin->role);
        $this->assertSame(UserRole::Direktur, $direktur->role);
        $this->assertSame(UserRole::StafPenerimaLapangan, $lapangan->role);
        $this->assertSame('Staf Administrasi', $admin->nama);

        $this->assertNotSame('AdminSeedPass!111', $admin->password);
        $this->assertNotSame('DirekturSeedPass!222', $direktur->password);
        $this->assertNotSame('LapanganSeedPass!333', $lapangan->password);

        $this->assertNotSame($admin->password, $direktur->password);
        $this->assertNotSame($admin->password, $lapangan->password);
        $this->assertNotSame($direktur->password, $lapangan->password);

        $this->assertTrue(Hash::check('AdminSeedPass!111', $admin->password));
        $this->assertTrue(Hash::check('DirekturSeedPass!222', $direktur->password));
        $this->assertTrue(Hash::check('LapanganSeedPass!333', $lapangan->password));

        $originalAdminHash = $admin->password;

        putenv('SEED_ADMIN_PASSWORD=DifferentPassword!999');
        try {
            $this->seed(UserSeeder::class);
        } finally {
            putenv('SEED_ADMIN_PASSWORD');
        }

        $this->assertDatabaseCount('pengguna', 3);
        $this->assertSame($originalAdminHash, $admin->fresh()->password);
    }

    public function test_user_seeder_generates_distinct_random_passwords_when_artisan_command_is_present(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('pengguna', 3);

        $hashes = User::pluck('password')->all();
        $this->assertCount(3, array_unique($hashes));
    }

    public function test_user_seeder_fails_explicitly_when_credentials_cannot_be_delivered_safely(): void
    {
        $this->expectException(RuntimeException::class);

        (new UserSeeder())->run();
    }
}
