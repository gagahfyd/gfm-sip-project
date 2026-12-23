<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontrakValidationTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role): User
    {
        return User::factory()->withRole($role)->create(['status' => true]);
    }

    private function transaksi(): TransaksiPengadaan
    {
        $admin = $this->user(UserRole::ADMIN);

        return TransaksiPengadaan::factory()->create([
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'barang',
        ]);
    }

    private function disetujuiKontrak(?string $nomorKontrak = null): Kontrak
    {
        $transaksi = $this->transaksi();

        return Kontrak::factory()
            ->disetujui($nomorKontrak ?? 'GFM/KTR/1/'.now()->year.'/001')
            ->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'file_kontrak' => null,
                'tanggal_validasi' => null,
            ]);
    }

    public function test_create_ignores_client_supplied_status_number_and_approver(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi();
        $year = now()->year;

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.store', $transaksi), [
                'nomor_kontrak' => 'GFM/KTR/1/2026/999',
                'status_kontrak' => 'valid',
                'id_pengguna' => $director->id_pengguna,
                'tanggal_persetujuan' => now()->toDateString(),
                'tanggal_validasi' => now()->toDateString(),
                'file_kontrak' => 'kontrak/palsu.pdf',
            ])
            ->assertRedirect();

        $kontrak = Kontrak::query()->sole();

        $this->assertSame('draft', $kontrak->status_kontrak);
        $this->assertSame("GFM/KTR/1/{$year}/001", $kontrak->nomor_kontrak);
        $this->assertNotSame('GFM/KTR/1/2026/999', $kontrak->nomor_kontrak);
        $this->assertNull($kontrak->id_pengguna);
        $this->assertNull($kontrak->tanggal_persetujuan);
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertNull($kontrak->file_kontrak);
    }

    public function test_approval_ignores_client_supplied_number_and_approver(): void
    {
        $admin = $this->user(UserRole::ADMIN);
        $director = $this->user(UserRole::DIREKTUR);
        $transaksi = $this->transaksi();
        $kontrak = Kontrak::factory()->diajukan()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        $nomorKontrak = $kontrak->nomor_kontrak;

        $this->actingAs($director)
            ->post(route('direktur.kontrak.setujui', $kontrak), [
                'nomor_kontrak' => 'GFM/KTR/9/1999/999',
                'id_pengguna' => $admin->id_pengguna,
                'tanggal_persetujuan' => '1999-01-01',
                'status_kontrak' => 'valid',
            ])
            ->assertRedirect();

        $kontrak->refresh();

        $this->assertSame($nomorKontrak, $kontrak->nomor_kontrak);
        $this->assertNotSame('GFM/KTR/9/1999/999', $kontrak->nomor_kontrak);
        $this->assertSame($director->id_pengguna, $kontrak->id_pengguna);
        $this->assertSame(now()->toDateString(), $kontrak->tanggal_persetujuan?->toDateString());
        $this->assertSame('disetujui', $kontrak->status_kontrak);
        $this->assertNull($kontrak->tanggal_validasi);
    }

    public function test_rejection_reason_cannot_be_blank_whitespace(): void
    {
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = Kontrak::factory()->diajukan()->create([
            'id_transaksi' => $this->transaksi()->id_transaksi,
        ]);

        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => '   ',
            ])
            ->assertSessionHasErrors('catatan_penolakan');

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
        $this->assertNull($kontrak->catatan_penolakan);
    }

    public function test_rejection_reason_must_be_a_string(): void
    {
        $director = $this->user(UserRole::DIREKTUR);
        $kontrak = Kontrak::factory()->diajukan()->create([
            'id_transaksi' => $this->transaksi()->id_transaksi,
        ]);

        $this->actingAs($director)
            ->post(route('direktur.kontrak.tolak', $kontrak), [
                'catatan_penolakan' => ['bukan', 'teks'],
            ])
            ->assertSessionHasErrors('catatan_penolakan');

        $this->assertSame('diajukan', $kontrak->refresh()->status_kontrak);
    }

    public function test_signed_document_is_required(): void
    {
        Storage::fake('local');

        $admin = $this->user(UserRole::ADMIN);
        $kontrak = $this->disetujuiKontrak();

        $this->actingAs($admin)
            ->post(route('administrasi.kontrak.unggah', $kontrak))
            ->assertSessionHasErrors('file_kontrak');

        $this->assertSame('disetujui', $kontrak->refresh()->status_kontrak);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_signed_document_accepts_jpg_and_png_images(): void
    {
        Storage::fake('local');

        $admin = $this->user(UserRole::ADMIN);

        foreach (['kontrak.jpg', 'kontrak.png'] as $index => $name) {
            $kontrak = $this->disetujuiKontrak(
                'GFM/KTR/1/'.now()->year.'/'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)
            );

            $this->actingAs($admin)
                ->post(route('administrasi.kontrak.unggah', $kontrak), [
                    'file_kontrak' => UploadedFile::fake()->image($name),
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();

            $this->assertSame('valid', $kontrak->refresh()->status_kontrak);
            Storage::disk('local')->assertExists($kontrak->file_kontrak);
        }
    }

    public function test_contract_cannot_be_created_for_missing_transaction(): void
    {
        $admin = $this->user(UserRole::ADMIN);

        $this->actingAs($admin)
            ->post('/administrasi/transaksi-pengadaan/999999/kontrak')
            ->assertNotFound();
    }
}
