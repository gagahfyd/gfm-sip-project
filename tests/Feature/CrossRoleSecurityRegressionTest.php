<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Pembayaran;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrossRoleSecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_private_document_downloads_enforce_role_boundaries_and_safe_missing_file_404(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        $klien = Klien::factory()->create();
        $txValid = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'total_harga_jual' => '2000000.00',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $txValid->id_transaksi,
            'posisi_tenaga_kerja' => 'Analyst',
            'jumlah' => 1,
        ]);

        $contractPath = Storage::disk('local')->putFile('kontrak', UploadedFile::fake()->create('c.pdf', 50, 'application/pdf'));
        $kontrakValid = Kontrak::factory()->create([
            'id_transaksi' => $txValid->id_transaksi,
            'status_kontrak' => 'valid',
            'file_kontrak' => $contractPath,
        ]);

        $txDraft = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
        ]);
        $kontrakDraft = Kontrak::factory()->create([
            'id_transaksi' => $txDraft->id_transaksi,
            'status_kontrak' => 'draft',
            'file_kontrak' => null,
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrakValid->id_kontrak,
            'nomor_invoice' => 'GFM/INV/2026/099',
            'tanggal_terbit' => '2026-12-20',
            'total_tagihan' => '2000000.00',
            'total_terbayar' => '1000000.00',
            'status_invoice' => 'dibayar_sebagian',
        ]);
        $proofPath = Storage::disk('local')->putFile('bukti-pembayaran', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'));
        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-20',
            'jumlah_pembayaran' => '1000000.00',
            'metode_pembayaran' => 'transfer_bank',
            'file_bukti_pembayaran' => $proofPath,
        ]);

        $worker = TenagaKerja::create(['nama' => 'Surya', 'keahlian' => 'Analyst', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $pksService = app(PksService::class);
        $pks = $pksService->create($txValid, ['id_tenaga_kerja' => $worker->id_tenaga_kerja]);
        $pks = $pksService->markWaitingSignature($pks);
        $pks = $pksService->uploadSignedDocument($pks, UploadedFile::fake()->create('pks.pdf', 50, 'application/pdf'));

        // Guest redirected to login on all private download routes
        $this->get(route('administrasi.kontrak.dokumen', $kontrakValid))->assertRedirect(route('login'));
        $this->get(route('direktur.kontrak.dokumen', $kontrakValid))->assertRedirect(route('login'));
        $this->get(route('keuangan.pembayaran.bukti', $pembayaran))->assertRedirect(route('login'));
        $this->get(route('pks.dokumen', $pks))->assertRedirect(route('login'));

        // Field Receiver gets 403 on all private download routes
        $this->actingAs($field)->get(route('administrasi.kontrak.dokumen', $kontrakValid))->assertForbidden();
        $this->actingAs($field)->get(route('direktur.kontrak.dokumen', $kontrakValid))->assertForbidden();
        $this->actingAs($field)->get(route('keuangan.pembayaran.bukti', $pembayaran))->assertForbidden();
        $this->actingAs($field)->get(route('pks.dokumen', $pks))->assertForbidden();

        // Director cannot access draft contract or Admin contract download route
        $this->actingAs($director)->get(route('direktur.kontrak.show', $kontrakDraft))->assertNotFound();
        $this->actingAs($director)->get(route('direktur.kontrak.dokumen', $kontrakDraft))->assertNotFound();
        $this->actingAs($director)->get(route('administrasi.kontrak.dokumen', $kontrakValid))->assertForbidden();

        // Admin & Director can download authorized private files
        $this->actingAs($admin)->get(route('administrasi.kontrak.dokumen', $kontrakValid))->assertOk();
        $this->actingAs($director)->get(route('direktur.kontrak.dokumen', $kontrakValid))->assertOk();
        $this->actingAs($admin)->get(route('keuangan.pembayaran.bukti', $pembayaran))->assertOk();
        $this->actingAs($director)->get(route('keuangan.pembayaran.bukti', $pembayaran))->assertOk();
        $this->actingAs($admin)->get(route('pks.dokumen', $pks))->assertOk();
        $this->actingAs($director)->get(route('pks.dokumen', $pks))->assertOk();

        // Missing files on disk return safe 404 without leaking storage paths
        Storage::disk('local')->delete([$contractPath, $proofPath, (string) $pks->file_pks]);

        $missingContract = $this->actingAs($director)->get(route('direktur.kontrak.dokumen', $kontrakValid))->assertNotFound();
        $missingProof = $this->actingAs($director)->get(route('keuangan.pembayaran.bukti', $pembayaran))->assertNotFound();
        $missingPks = $this->actingAs($director)->get(route('pks.dokumen', $pks))->assertNotFound();

        $this->assertStringNotContainsString($contractPath, (string) $missingContract->getContent());
        $this->assertStringNotContainsString($proofPath, (string) $missingProof->getContent());
        $this->assertStringNotContainsString((string) $pks->file_pks, (string) $missingPks->getContent());
    }

    public function test_unauthorized_roles_cannot_access_nonexistent_resource_ids_or_cross_role_dashboards(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true]);

        // Cross-role dashboard isolation
        $this->actingAs($admin)->get(route('direktur.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('lapangan.index'))->assertForbidden();
        $this->actingAs($director)->get(route('administrasi.index'))->assertForbidden();
        $this->actingAs($director)->get(route('lapangan.index'))->assertForbidden();
        $this->actingAs($field)->get(route('administrasi.index'))->assertForbidden();
        $this->actingAs($field)->get(route('direktur.index'))->assertForbidden();

        // Non-existent resource IDs probed by unauthorized roles must never return 200 or 500 (strictly 403/404)
        $nonAdminProbes = [
            ['GET', '/administrasi/pks/999999/edit'],
            ['PATCH', '/administrasi/pks/999999'],
            ['DELETE', '/administrasi/pks/999999'],
            ['PATCH', '/administrasi/penempatan-sdm/999999/aktifkan'],
            ['PATCH', '/administrasi/penempatan-sdm/999999/selesai'],
            ['POST', '/administrasi/ketidaksesuaian/999999/tindak-lanjut'],
            ['PATCH', '/administrasi/ketidaksesuaian/999999/selesai'],
        ];

        foreach ([$director, $field] as $nonAdmin) {
            foreach ($nonAdminProbes as [$method, $uri]) {
                $status = $this->actingAs($nonAdmin)->call($method, $uri)->getStatusCode();
                $this->assertContains($status, [403, 404], "Unexpected status {$status} for {$method} {$uri}");
            }
        }

        // Field Receiver probing non-existent IDs on Director/Admin read routes
        foreach (['/pks/999999', '/pks/999999/dokumen', '/penempatan-sdm/999999', '/keuangan/invoice/999999'] as $uri) {
            $status = $this->actingAs($field)->get($uri)->getStatusCode();
            $this->assertContains($status, [403, 404], "Unexpected status {$status} for Field Receiver GET {$uri}");
        }
    }
}
