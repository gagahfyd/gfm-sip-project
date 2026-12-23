<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\PenempatanSdm;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Workforce\PenempatanSdmService;
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class PenempatanSdmBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createSignedPks(User $admin, TenagaKerja $worker, string $projectName = 'Proyek Jasa A'): Pks
    {
        $klien = Klien::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => $projectName,
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga IT',
            'posisi_tenaga_kerja' => 'System Administrator',
            'jumlah' => 2,
            'satuan' => 'orang',
            'harga_beli' => '4000000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '4400000.00',
        ]);

        $pksService = app(PksService::class);
        $pks = $pksService->create($transaksi, ['id_tenaga_kerja' => $worker->id_tenaga_kerja]);
        $pks = $pksService->markWaitingSignature($pks);

        return $pksService->uploadSignedDocument(
            $pks,
            UploadedFile::fake()->create('signed-pks.pdf', 120, 'application/pdf')
        );
    }

    public function test_placement_requires_signed_pks_and_enforces_one_to_one_relationship(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $worker = TenagaKerja::create([
            'nama' => 'Agus Setiawan',
            'keahlian' => 'Teknisi Jaringan',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $klien = Klien::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
        ]);
        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);
        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'posisi_tenaga_kerja' => 'Teknisi',
            'jumlah' => 1,
        ]);

        $pksService = app(PksService::class);
        $placementService = app(PenempatanSdmService::class);

        $draftPks = $pksService->create($transaksi, ['id_tenaga_kerja' => $worker->id_tenaga_kerja]);

        // Rejected on draft PKS.
        try {
            $placementService->create($draftPks, [
                'posisi_pekerjaan' => 'Teknisi',
                'lokasi_proyek' => 'Sragen',
                'tanggal_mulai' => '2026-12-16',
            ]);
            $this->fail('Expected ValidationException on draft PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_pks', $e->errors());
        }

        // Rejected on menunggu_tanda_tangan PKS.
        $waitingPks = $pksService->markWaitingSignature($draftPks);
        try {
            $placementService->create($waitingPks, [
                'posisi_pekerjaan' => 'Teknisi',
                'lokasi_proyek' => 'Sragen',
                'tanggal_mulai' => '2026-12-16',
            ]);
            $this->fail('Expected ValidationException on waiting PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_pks', $e->errors());
        }

        // Allowed once PKS is ditandatangani; initial status forced to direncanakan.
        $signedPks = $pksService->uploadSignedDocument(
            $waitingPks,
            UploadedFile::fake()->create('pks.pdf', 100, 'application/pdf')
        );

        $placement = $placementService->create($signedPks, [
            'posisi_pekerjaan' => 'Teknisi Jaringan',
            'lokasi_proyek' => 'Kantor Cabang Solo',
            'tanggal_mulai' => '2026-12-16',
            'status_penempatan' => PenempatanSdm::STATUS_BERLANGSUNG,
        ]);

        $this->assertSame(PenempatanSdm::STATUS_DIRENCANAKAN, $placement->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_TERSEDIA, $worker->fresh()->status);

        // Second placement on same PKS rejected (1:1).
        try {
            $placementService->create($signedPks, [
                'posisi_pekerjaan' => 'Teknisi Cadangan',
                'lokasi_proyek' => 'Solo',
                'tanggal_mulai' => '2026-12-20',
            ]);
            $this->fail('Expected ValidationException for second placement on same PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_pks', $e->errors());
        }
    }

    public function test_placement_lifecycle_synchronizes_worker_status_blocks_concurrent_active_and_protects_manual_update(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $worker = TenagaKerja::create([
            'nama' => 'Dewi Lestari',
            'keahlian' => 'System Administrator',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $pks1 = $this->createSignedPks($admin, $worker, 'Proyek Jasa 1');
        $pks2 = $this->createSignedPks($admin, $worker, 'Proyek Jasa 2');

        $service = app(PenempatanSdmService::class);

        $placement1 = $service->create($pks1, [
            'posisi_pekerjaan' => 'SysAdmin 1',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-15',
        ]);
        $placement2 = $service->create($pks2, [
            'posisi_pekerjaan' => 'SysAdmin 2',
            'lokasi_proyek' => 'Semarang',
            'tanggal_mulai' => '2026-12-20',
        ]);

        // Activate placement 1 -> worker becomes ditempatkan.
        $active1 = $service->activate($placement1);
        $this->assertSame(PenempatanSdm::STATUS_BERLANGSUNG, $active1->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_DITEMPATKAN, $worker->fresh()->status);

        // Activating placement 2 for same worker while placement 1 is berlangsung is rejected.
        try {
            $service->activate($placement2);
            $this->fail('Expected ValidationException for second active placement on same worker.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_tenaga_kerja', $e->errors());
        }
        $this->assertSame(PenempatanSdm::STATUS_DIRENCANAKAN, $placement2->fresh()->status_penempatan);

        // Manual update via TenagaKerjaController cannot change status away from ditempatkan while active.
        $this->actingAs($admin)
            ->from(route('administrasi.tenaga-kerja.edit', $worker))
            ->put(route('administrasi.tenaga-kerja.update', $worker), [
                'nama' => $worker->nama,
                'alamat' => 'Jl. Baru No. 1',
                'nomor_telepon' => '08123456789',
                'keahlian' => $worker->keahlian,
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ])
            ->assertRedirect(route('administrasi.tenaga-kerja.edit', $worker))
            ->assertSessionHasErrors('status');

        $this->assertSame(TenagaKerja::STATUS_DITEMPATKAN, $worker->fresh()->status);

        // Updating other fields while keeping status = ditempatkan is still allowed.
        $this->actingAs($admin)
            ->put(route('administrasi.tenaga-kerja.update', $worker), [
                'nama' => 'Dewi Lestari Updated',
                'alamat' => 'Jl. Baru No. 1',
                'nomor_telepon' => '08123456789',
                'keahlian' => 'Senior SysAdmin',
                'status' => TenagaKerja::STATUS_DITEMPATKAN,
            ])
            ->assertRedirect(route('administrasi.tenaga-kerja.show', $worker));

        $this->assertSame('Dewi Lestari Updated', $worker->fresh()->nama);

        // Complete placement 1 -> sets tanggal_selesai (Asia/Jakarta) and reverts worker to tersedia.
        Carbon::setTestNow(Carbon::parse('2026-12-18 14:00:00', 'Asia/Jakarta'));
        $completed1 = $service->complete($active1);
        $this->assertSame(PenempatanSdm::STATUS_SELESAI, $completed1->status_penempatan);
        $this->assertSame('2026-12-18', $completed1->tanggal_selesai->toDateString());
        $this->assertSame(TenagaKerja::STATUS_TERSEDIA, $worker->fresh()->status);

        // Now placement 2 can be activated!
        $active2 = $service->activate($placement2);
        $this->assertSame(PenempatanSdm::STATUS_BERLANGSUNG, $active2->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_DITEMPATKAN, $worker->fresh()->status);
    }

    public function test_inactive_worker_cannot_create_or_activate_placement_and_model_guards_enforce_one_way_immutability(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $worker = TenagaKerja::create([
            'nama' => 'Hendra Wijaya',
            'keahlian' => 'Operator',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $pks = $this->createSignedPks($admin, $worker, 'Proyek Jasa Nonaktif');
        $service = app(PenempatanSdmService::class);

        // Worker made inactive after PKS signed -> cannot create placement.
        $worker->update(['status' => TenagaKerja::STATUS_TIDAK_AKTIF]);

        try {
            $service->create($pks, [
                'posisi_pekerjaan' => 'Operator',
                'lokasi_proyek' => 'Sragen',
                'tanggal_mulai' => '2026-12-16',
            ]);
            $this->fail('Expected ValidationException creating placement for tidak_aktif worker.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_tenaga_kerja', $e->errors());
        }

        // Re-enable worker, create placement, then deactivate worker -> cannot activate.
        $worker->update(['status' => TenagaKerja::STATUS_TERSEDIA]);
        $placement = $service->create($pks, [
            'posisi_pekerjaan' => 'Operator',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-16',
        ]);
        $worker->update(['status' => TenagaKerja::STATUS_TIDAK_AKTIF]);

        try {
            $service->activate($placement);
            $this->fail('Expected ValidationException activating placement for tidak_aktif worker.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_tenaga_kerja', $e->errors());
        }

        // Model guards block skipping direncanakan -> selesai and block deletion.
        try {
            $placement->fresh()->update(['status_penempatan' => PenempatanSdm::STATUS_SELESAI]);
            $this->fail('Expected LogicException skipping direncanakan -> selesai.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $placement->fresh()->delete();
    }
}
