<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontrakAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role): User
    {
        return User::factory()->withRole($role)->create(['status' => true]);
    }

    private function kontrak(string $status, array $overrides = []): Kontrak
    {
        $admin = $this->user(UserRole::ADMIN);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
        ]);

        $factory = match ($status) {
            'diajukan' => Kontrak::factory()->diajukan(),
            'ditolak' => Kontrak::factory()->ditolak(),
            'disetujui' => Kontrak::factory()->disetujui(),
            default => Kontrak::factory(),
        };

        $kontrak = $factory->create(array_merge([
            'id_transaksi' => $transaksi->id_transaksi,
        ], $overrides));

        if ($status === 'valid') {
            $kontrak->update(['status_kontrak' => 'valid']);
        }

        return $kontrak;
    }

    public function test_guests_are_redirected_to_login_from_contract_pages(): void
    {
        $this->get(route('administrasi.kontrak.index'))->assertRedirect(route('login'));
        $this->get(route('direktur.kontrak.index'))->assertRedirect(route('login'));
    }

    public function test_field_staff_cannot_access_any_contract_page(): void
    {
        $field = $this->user(UserRole::PENERIMA_LAPANGAN);
        $kontrak = $this->kontrak('valid');

        $this->actingAs($field)
            ->get(route('administrasi.kontrak.index'))
            ->assertForbidden();

        $this->actingAs($field)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertForbidden();

        $this->actingAs($field)
            ->get(route('direktur.kontrak.index'))
            ->assertForbidden();

        $draft = $this->kontrak('draft');
        $ditolak = $this->kontrak('ditolak');

        $this->actingAs($field)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertForbidden();

        $this->actingAs($field)
            ->get(route('direktur.kontrak.dokumen', $kontrak))
            ->assertForbidden();

        $this->actingAs($field)
            ->post(route('administrasi.kontrak.ajukan', $draft))
            ->assertForbidden();

        $this->actingAs($field)
            ->post(route('administrasi.kontrak.ajukan', $ditolak))
            ->assertForbidden();
    }

    public function test_admin_cannot_use_director_decision_routes(): void
    {
        Storage::fake('local');

        $admin = $this->user(UserRole::ADMIN);
        $kontrak = $this->kontrak('diajukan');

        $this->actingAs($admin)
            ->get(route('direktur.kontrak.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('direktur.kontrak.setujui', $kontrak))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => 'Tidak berwenang.',
            ])
            ->assertForbidden();

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
        $this->assertNotNull($kontrak->nomor_kontrak);
    }

    public function test_director_cannot_use_admin_preparation_or_upload_routes(): void
    {
        Storage::fake('local');

        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = $this->kontrak('draft');
        $transaksi = $kontrak->transaksi;

        $this->actingAs($director)
            ->get(route('administrasi.kontrak.index'))
            ->assertForbidden();

        $this->actingAs($director)
            ->get(route('administrasi.kontrak.create', $transaksi))
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('administrasi.kontrak.store', $transaksi))
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('administrasi.kontrak.ajukan', $kontrak))
            ->assertForbidden();

        $rejected = $this->kontrak('ditolak');

        $this->assertFalse(Route::has('administrasi.kontrak.revisi'));

        $this->actingAs($director)
            ->post(route('administrasi.kontrak.ajukan', $rejected))
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('administrasi.kontrak.unggah', $kontrak), [
                'file_kontrak' => \Illuminate\Http\UploadedFile::fake()->image('kontrak.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_director_never_sees_draft_contracts_in_list_or_detail(): void
    {
        $director = $this->user(UserRole::DIREKTUR);
        $draft = $this->kontrak('draft');
        $draft->transaksi->update(['nama_proyek' => 'Proyek Draft Rahasia']);

        $diajukan = $this->kontrak('diajukan');
        $diajukan->transaksi->update(['nama_proyek' => 'Proyek Diajukan Terbuka']);

        $this->actingAs($director)
            ->get(route('direktur.kontrak.index'))
            ->assertOk()
            ->assertSee('Proyek Diajukan Terbuka')
            ->assertDontSee('Proyek Draft Rahasia');

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $draft))
            ->assertNotFound();

        $this->actingAs($director)
            ->get(route('direktur.kontrak.dokumen', $draft))
            ->assertNotFound();

        $this->actingAs($director)
            ->get(route('direktur.transaksi-pengadaan.show', $draft->transaksi))
            ->assertOk()
            ->assertDontSee(route('direktur.kontrak.show', $draft), false);

        $this->actingAs($director)
            ->get(route('direktur.transaksi-pengadaan.show', $diajukan->transaksi))
            ->assertOk()
            ->assertSee(route('direktur.kontrak.show', $diajukan), false);
    }

    public function test_admin_list_includes_every_contract_status(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $draft = $this->kontrak('draft');
        $draft->transaksi->update(['nama_proyek' => 'Proyek Draft']);
        $submitted = $this->kontrak('diajukan');
        $submitted->transaksi->update(['nama_proyek' => 'Proyek Diajukan']);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.index'))
            ->assertOk()
            ->assertSee('Proyek Draft')
            ->assertSee('Proyek Diajukan');
    }

    public function test_contract_financials_are_visible_to_both_authorized_roles(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = $this->kontrak('disetujui');
        $kontrak->transaksi->update([
            'total_harga_beli' => '150000.00',
            'total_harga_jual' => '180000.00',
        ]);

        foreach ([$admin, $director] as $user) {
            $route = $user->hasRole(UserRole::ADMIN)
                ? route('administrasi.kontrak.show', $kontrak)
                : route('direktur.kontrak.show', $kontrak);

            $this->actingAs($user)
                ->get($route)
                ->assertOk()
                ->assertSee('150.000,00')
                ->assertSee('180.000,00')
                ->assertSee('30.000,00');
        }
    }

    public function test_admin_and_director_can_download_valid_document_but_field_staff_cannot(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('kontrak/dokumen-final.pdf', 'dokumen');

        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $field = $this->user(UserRole::PENERIMA_LAPANGAN);
        $kontrak = $this->kontrak('valid', [
            'file_kontrak' => 'kontrak/dokumen-final.pdf',
            'tanggal_validasi' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.dokumen', $kontrak))
            ->assertOk()
            ->assertDownload('dokumen-final.pdf');

        $this->actingAs($director)
            ->get(route('direktur.kontrak.dokumen', $kontrak))
            ->assertOk()
            ->assertDownload('dokumen-final.pdf');

        $this->actingAs($field)
            ->get(route('administrasi.kontrak.dokumen', $kontrak))
            ->assertForbidden();
    }

    public function test_missing_document_returns_not_found_for_authorized_roles(): void
    {
        Storage::fake('local');

        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = $this->kontrak('valid', [
            'file_kontrak' => 'kontrak/tidak-ada.pdf',
            'tanggal_validasi' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.dokumen', $kontrak))
            ->assertNotFound();

        $this->actingAs($director)
            ->get(route('direktur.kontrak.dokumen', $kontrak))
            ->assertNotFound();
    }

    public function test_rejected_contract_and_reason_are_visible_to_both_roles(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = $this->kontrak('ditolak', [
            'catatan_penolakan' => 'Spesifikasi belum lengkap.',
        ]);

        $this->actingAs($admin)
            ->get(route('administrasi.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Spesifikasi belum lengkap.');

        $this->actingAs($director)
            ->get(route('direktur.kontrak.show', $kontrak))
            ->assertOk()
            ->assertSee('Spesifikasi belum lengkap.');
    }
}
