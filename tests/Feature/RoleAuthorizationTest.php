<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_protected_role_routes(): void
    {
        $this->get('/administrasi')->assertRedirect('/login');
        $this->get('/direktur')->assertRedirect('/login');
        $this->get('/lapangan')->assertRedirect('/login');
    }

    public function test_staf_administrasi_can_access_only_administrasi_area(): void
    {
        $user = User::factory()->withRole(UserRole::StafAdministrasi)->create();

        $this->actingAs($user)->get('/administrasi')->assertOk()->assertSee('Area Staf Administrasi');
        $this->actingAs($user)->get('/direktur')->assertForbidden();
        $this->actingAs($user)->get('/lapangan')->assertForbidden();
    }

    public function test_direktur_can_access_only_direktur_area(): void
    {
        $user = User::factory()->withRole(UserRole::Direktur)->create();

        $this->actingAs($user)->get('/direktur')->assertOk()->assertSee('Area Direktur');
        $this->actingAs($user)->get('/administrasi')->assertForbidden();
        $this->actingAs($user)->get('/lapangan')->assertForbidden();
    }

    public function test_staf_penerima_lapangan_can_access_only_lapangan_area(): void
    {
        $user = User::factory()->withRole(UserRole::StafPenerimaLapangan)->create();

        $this->actingAs($user)->get('/lapangan')->assertOk()->assertSee('Area Staf Penerima Lapangan');
        $this->actingAs($user)->get('/administrasi')->assertForbidden();
        $this->actingAs($user)->get('/direktur')->assertForbidden();
    }
}
