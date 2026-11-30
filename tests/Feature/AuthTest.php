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
        $response->assertSee('Masuk ke Akun Internal');
    }

    public function test_user_can_login_with_valid_credentials_and_session_is_regenerated(): void
    {
        $user = User::factory()->withRole(UserRole::StafAdministrasi)->create([
            'email' => 'admin.test@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'admin.test@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
        $response->assertRedirect(route('administrasi.index'));
    }

    public function test_user_cannot_login_with_wrong_password_and_error_is_generic(): void
    {
        User::factory()->withRole(UserRole::Direktur)->create([
            'email' => 'direktur.test@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'direktur.test@gfm.local',
            'password' => 'WrongPassword!',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ]);
    }

    public function test_user_cannot_login_with_unregistered_email_and_error_matches_wrong_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'tidak.terdaftar@gfm.local',
            'password' => 'AnyPassword123!',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ]);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts_and_rejects_next_attempt(): void
    {
        User::factory()->withRole(UserRole::StafAdministrasi)->create([
            'email' => 'rate.limit@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'rate.limit@gfm.local',
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        $blockedResponse = $this->from('/login')->post('/login', [
            'email' => 'rate.limit@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $this->assertGuest();
        $blockedResponse->assertRedirect('/login');
        $blockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('email')
        );
    }

    public function test_successful_login_clears_rate_limiter(): void
    {
        $user = User::factory()->withRole(UserRole::Direktur)->create([
            'email' => 'clear.limit@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'clear.limit@gfm.local',
                'password' => 'WrongPassword!',
            ]);
        }

        $key = 'clear.limit@gfm.local|127.0.0.1';
        $this->assertSame(3, RateLimiter::attempts($key));

        $this->post('/login', [
            'email' => 'clear.limit@gfm.local',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('direktur.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_login_rate_limiter_normalizes_email_case_variations(): void
    {
        User::factory()->withRole(UserRole::StafPenerimaLapangan)->create([
            'email' => 'case.user@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $variations = [
            'case.user@gfm.local',
            'Case.User@gfm.local',
            'CASE.USER@GFM.LOCAL',
            '  Case.User@GFM.Local  ',
            'cAsE.uSeR@gfm.local',
        ];

        foreach ($variations as $email) {
            $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        $blockedResponse = $this->from('/login')->post('/login', [
            'email' => 'case.user@gfm.local',
            'password' => 'SecretPass123!',
        ]);

        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('email')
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

        $this->assertDatabaseCount('users', 3);

        $admin = User::where('email', 'admin@gfm.local')->firstOrFail();
        $direktur = User::where('email', 'direktur@gfm.local')->firstOrFail();
        $lapangan = User::where('email', 'lapangan@gfm.local')->firstOrFail();

        $this->assertSame(UserRole::StafAdministrasi, $admin->role);
        $this->assertSame(UserRole::Direktur, $direktur->role);
        $this->assertSame(UserRole::StafPenerimaLapangan, $lapangan->role);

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

        // Re-running seeder must not duplicate accounts or overwrite existing passwords.
        putenv('SEED_ADMIN_PASSWORD=DifferentPassword!999');
        try {
            $this->seed(UserSeeder::class);
        } finally {
            putenv('SEED_ADMIN_PASSWORD');
        }

        $this->assertDatabaseCount('users', 3);
        $this->assertSame($originalAdminHash, $admin->fresh()->password);
    }

    public function test_user_seeder_generates_distinct_random_passwords_when_artisan_command_is_present(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 3);

        $hashes = User::pluck('password')->all();
        $this->assertCount(3, array_unique($hashes));
    }

    public function test_user_seeder_fails_explicitly_when_credentials_cannot_be_delivered_safely(): void
    {
        $this->expectException(RuntimeException::class);

        (new UserSeeder())->run();
    }
}
