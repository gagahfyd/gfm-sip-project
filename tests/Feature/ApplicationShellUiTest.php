<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationShellUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_accordion_expands_active_group_and_uses_full_role_label_without_redundant_admin_badge(): void
    {
        $namedAdmin = User::factory()->withRole(UserRole::ADMIN)->create([
            'nama' => 'Staf Administrasi',
            'status' => true,
        ]);

        // On dashboard (group 0 active): group 0 expanded, groups 1 & 2 collapsed; no redundant "Admin" badge
        $response = $this->actingAs($namedAdmin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertSee('Administrasi Pengadaan')
            ->assertSee('Keuangan')
            ->assertSee('Master Data')
            ->assertSee('Staf Administrasi')
            ->assertDontSee('>Admin<', false)
            ->assertSee('aria-controls="sidebar-group-0"', false)
            ->assertSee('aria-controls="sidebar-group-1"', false)
            ->assertSee('aria-controls="sidebar-group-2"', false)
            ->assertSee("openGroups: JSON.parse('[true,false,false]')", false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('logout'), false);

        // Navigating to Keuangan (group 1) automatically expands group 1 and collapses 0 & 2
        $this->actingAs($namedAdmin)
            ->get(route('keuangan.invoice.index'))
            ->assertOk()
            ->assertSee("openGroups: JSON.parse('[false,true,false]')", false);

        // Navigating to Master Data (group 2) automatically expands group 2 and collapses 0 & 1
        $this->actingAs($namedAdmin)
            ->get(route('administrasi.klien.index'))
            ->assertOk()
            ->assertSee("openGroups: JSON.parse('[false,false,true]')", false);

        // Personal-named admin displays name + full role label "Staf Administrasi" (never "Admin")
        $personalAdmin = User::factory()->withRole(UserRole::ADMIN)->create([
            'nama' => 'Rina Kusuma',
            'status' => true,
        ]);

        $this->actingAs($personalAdmin)
            ->get(route('administrasi.index'))
            ->assertOk()
            ->assertSee('Rina Kusuma')
            ->assertSee('Staf Administrasi')
            ->assertDontSee('>Admin<', false);
    }

    public function test_director_sidebar_accordion_and_full_role_identity(): void
    {
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create([
            'nama' => 'Febry Nurcahyo',
            'status' => true,
        ]);

        $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertSee('Pengawasan &amp; Persetujuan', false)
            ->assertSee('Keuangan')
            ->assertDontSee('Master Data')
            ->assertSee('Febry Nurcahyo')
            ->assertSee('Direktur')
            ->assertSee("openGroups: JSON.parse('[true,false]')", false);

        $this->actingAs($director)
            ->get(route('keuangan.kuitansi.index'))
            ->assertOk()
            ->assertSee("openGroups: JSON.parse('[false,true]')", false);
    }

    public function test_field_receiver_sidebar_accordion_and_full_role_identity(): void
    {
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create([
            'nama' => 'Dedi Lapangan',
            'status' => true,
        ]);

        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertSee('Penerimaan Lapangan')
            ->assertDontSee('Keuangan')
            ->assertDontSee('Master Data')
            ->assertSee('Dedi Lapangan')
            ->assertSee('Staf Lapangan')
            ->assertDontSee('Staf Penerima Lapangan')
            ->assertSee("openGroups: JSON.parse('[true]')", false);
    }
}
