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
use App\Services\Workforce\PenempatanSdmReadService;
use App\Services\Workforce\PksReadService;
use App\Services\Workforce\PksService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceWorkforceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-20 11:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, transaksi:TransaksiPengadaan, worker1:TenagaKerja, worker2:TenagaKerja}
     */
    private function seedActorsAndServiceTransaction(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin SDM']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Jasa']);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => 'Proyek Managed Service IT',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga IT Support',
            'posisi_tenaga_kerja' => 'IT Support',
            'jumlah' => 3,
            'satuan' => 'orang',
            'harga_beli' => '3500000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '3850000.00',
        ]);

        $worker1 = TenagaKerja::create([
            'nama' => 'Andi Wijaya',
            'keahlian' => 'IT Support',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $worker2 = TenagaKerja::create([
            'nama' => 'Rina Kartika',
            'keahlian' => 'Network Engineer',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        return compact('admin', 'director', 'field', 'transaksi', 'worker1', 'worker2');
    }

    public function test_policies_enforce_role_matrix_for_pks_and_penempatan_sdm(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'transaksi' => $transaksi, 'worker1' => $worker1] = $this->seedActorsAndServiceTransaction();

        $pks = Pks::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_tenaga_kerja' => $worker1->id_tenaga_kerja,
            'nomor_pks' => 'GFM/PKS/2026/001',
            'tanggal_pembuatan' => '2026-12-10',
            'status_pks' => Pks::STATUS_DITANDATANGANI,
        ]);

        $placement = PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'IT Support',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-20',
            'status_penempatan' => PenempatanSdm::STATUS_DIRENCANAKAN,
        ]);

        // Admin: full PKS & placement management (except placement update/delete)
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Pks::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $pks));
        $this->assertTrue(Gate::forUser($admin)->allows('downloadDocument', $pks));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Pks::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $pks));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $pks));
        $this->assertTrue(Gate::forUser($admin)->allows('markWaitingSignature', $pks));
        $this->assertTrue(Gate::forUser($admin)->allows('uploadSignedDocument', $pks));

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', PenempatanSdm::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $placement));
        $this->assertTrue(Gate::forUser($admin)->allows('create', PenempatanSdm::class));
        $this->assertTrue(Gate::forUser($admin)->allows('activate', $placement));
        $this->assertTrue(Gate::forUser($admin)->allows('complete', $placement));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $placement));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $placement));

        // Director: read + download only, zero mutations
        $this->assertTrue(Gate::forUser($director)->allows('viewAny', Pks::class));
        $this->assertTrue(Gate::forUser($director)->allows('view', $pks));
        $this->assertTrue(Gate::forUser($director)->allows('downloadDocument', $pks));
        $this->assertFalse(Gate::forUser($director)->allows('create', Pks::class));
        $this->assertFalse(Gate::forUser($director)->allows('update', $pks));
        $this->assertFalse(Gate::forUser($director)->allows('delete', $pks));
        $this->assertFalse(Gate::forUser($director)->allows('markWaitingSignature', $pks));
        $this->assertFalse(Gate::forUser($director)->allows('uploadSignedDocument', $pks));

        $this->assertTrue(Gate::forUser($director)->allows('viewAny', PenempatanSdm::class));
        $this->assertTrue(Gate::forUser($director)->allows('view', $placement));
        $this->assertFalse(Gate::forUser($director)->allows('create', PenempatanSdm::class));
        $this->assertFalse(Gate::forUser($director)->allows('activate', $placement));
        $this->assertFalse(Gate::forUser($director)->allows('complete', $placement));

        // Field Receiver: denied everywhere
        foreach (['viewAny', 'create'] as $ability) {
            $this->assertFalse(Gate::forUser($field)->allows($ability, Pks::class));
            $this->assertFalse(Gate::forUser($field)->allows($ability, PenempatanSdm::class));
        }
        foreach (['view', 'downloadDocument', 'update', 'delete', 'markWaitingSignature', 'uploadSignedDocument'] as $ability) {
            $this->assertFalse(Gate::forUser($field)->allows($ability, $pks));
        }
        foreach (['view', 'activate', 'complete', 'update', 'delete'] as $ability) {
            $this->assertFalse(Gate::forUser($field)->allows($ability, $placement));
        }
    }

    public function test_admin_can_manage_pks_and_placements_without_exposing_storage_paths(): void
    {
        ['admin' => $admin, 'transaksi' => $transaksi, 'worker1' => $worker1, 'worker2' => $worker2] = $this->seedActorsAndServiceTransaction();

        // Create draft PKS #1
        $createRes = $this->actingAs($admin)
            ->postJson(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker1->id_tenaga_kerja,
            ])
            ->assertCreated()
            ->assertJsonPath('nomor_pks', 'GFM/PKS/2026/001')
            ->assertJsonPath('status_pks', Pks::STATUS_DRAFT)
            ->assertJsonPath('has_signed_document', false)
            ->assertJsonMissingPath('file_pks');

        $pksId = $createRes->json('id_pks');
        $pks = Pks::findOrFail($pksId);

        // Update draft PKS #1
        $this->actingAs($admin)
            ->patchJson(route('administrasi.pks.update', $pks), [
                'id_tenaga_kerja' => $worker2->id_tenaga_kerja,
            ])
            ->assertOk()
            ->assertJsonPath('tenaga_kerja.id_tenaga_kerja', $worker2->id_tenaga_kerja);

        // Create & delete a second draft PKS
        $draft2Id = $this->actingAs($admin)
            ->postJson(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker1->id_tenaga_kerja,
            ])
            ->assertCreated()
            ->json('id_pks');

        $this->actingAs($admin)
            ->deleteJson(route('administrasi.pks.destroy', $draft2Id))
            ->assertOk()
            ->assertJsonPath('deleted', true);

        // Unsigned PKS download returns 404
        $this->actingAs($admin)
            ->get(route('pks.dokumen', $pks))
            ->assertNotFound();

        // Transition draft -> menunggu_tanda_tangan -> ditandatangani (signed PDF upload)
        $this->actingAs($admin)
            ->patchJson(route('administrasi.pks.menunggu-tanda-tangan', $pks))
            ->assertOk()
            ->assertJsonPath('status_pks', Pks::STATUS_MENUNGGU_TANDA_TANGAN);

        $uploadRes = $this->actingAs($admin)
            ->postJson(route('administrasi.pks.unggah', $pks), [
                'file_pks' => UploadedFile::fake()->create('pks-signed.pdf', 120, 'application/pdf'),
            ])
            ->assertOk()
            ->assertJsonPath('status_pks', Pks::STATUS_DITANDATANGANI)
            ->assertJsonPath('has_signed_document', true)
            ->assertJsonMissingPath('file_pks');

        $storedPath = $pks->fresh()->file_pks;
        $this->assertNotNull($storedPath);
        $this->assertStringNotContainsString($storedPath, (string) $uploadRes->getContent());

        // Admin reads list, detail, and downloads signed document
        $indexContent = (string) $this->actingAs($admin)
            ->getJson(route('pks.index'))
            ->assertOk()
            ->assertJsonPath('data.0.nomor_pks', 'GFM/PKS/2026/001')
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $indexContent);

        $this->actingAs($admin)
            ->get(route('pks.dokumen', $pks))
            ->assertOk()
            ->assertDownload('GFM-PKS-2026-001.pdf');

        // Placement lifecycle: create -> activate -> complete
        $placementId = $this->actingAs($admin)
            ->postJson(route('administrasi.penempatan-sdm.store', $pks), [
                'posisi_pekerjaan' => 'Network Engineer',
                'lokasi_proyek' => 'Sragen',
                'tanggal_mulai' => '2026-12-20',
            ])
            ->assertCreated()
            ->assertJsonPath('status_penempatan', PenempatanSdm::STATUS_DIRENCANAKAN)
            ->json('id_penempatan');

        $this->actingAs($admin)
            ->patchJson(route('administrasi.penempatan-sdm.aktifkan', $placementId))
            ->assertOk()
            ->assertJsonPath('status_penempatan', PenempatanSdm::STATUS_BERLANGSUNG);

        $this->actingAs($admin)
            ->patchJson(route('administrasi.penempatan-sdm.selesai', $placementId), [
                'tanggal_selesai' => '2026-12-25',
            ])
            ->assertOk()
            ->assertJsonPath('status_penempatan', PenempatanSdm::STATUS_SELESAI)
            ->assertJsonPath('tanggal_selesai', '2026-12-25');

        $placementDetail = (string) $this->actingAs($admin)
            ->getJson(route('penempatan-sdm.show', $placementId))
            ->assertOk()
            ->assertJsonPath('pks.nomor_pks', 'GFM/PKS/2026/001')
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $placementDetail);
    }

    public function test_director_is_read_only_field_receiver_gets_403_everywhere_and_missing_file_returns_404(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'transaksi' => $transaksi, 'worker1' => $worker1] = $this->seedActorsAndServiceTransaction();

        $pksService = app(PksService::class);
        $pks = $pksService->create($transaksi, ['id_tenaga_kerja' => $worker1->id_tenaga_kerja]);
        $pks = $pksService->markWaitingSignature($pks);
        $pks = $pksService->uploadSignedDocument($pks, UploadedFile::fake()->create('signed.pdf', 100, 'application/pdf'));

        $placement = PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'IT Support',
            'lokasi_proyek' => 'Solo',
            'tanggal_mulai' => '2026-12-20',
            'status_penempatan' => PenempatanSdm::STATUS_DIRENCANAKAN,
        ]);

        // Guest redirected to login
        $this->get(route('pks.index'))->assertRedirect(route('login'));
        $this->get(route('pks.dokumen', $pks))->assertRedirect(route('login'));
        $this->get(route('penempatan-sdm.index'))->assertRedirect(route('login'));

        // Director can read & download private signed PKS without seeing raw storage path
        $dirShow = (string) $this->actingAs($director)
            ->getJson(route('pks.show', $pks))
            ->assertOk()
            ->assertJsonPath('nomor_pks', $pks->nomor_pks)
            ->assertJsonMissingPath('file_pks')
            ->getContent();
        $this->assertStringNotContainsString((string) $pks->file_pks, $dirShow);

        $this->actingAs($director)->getJson(route('pks.index'))->assertOk();
        $this->actingAs($director)->get(route('pks.dokumen', $pks))->assertOk()->assertDownload('GFM-PKS-2026-001.pdf');
        $this->actingAs($director)->getJson(route('penempatan-sdm.index'))->assertOk();
        $this->actingAs($director)->getJson(route('penempatan-sdm.show', $placement))->assertOk();

        // Director and Field Receiver get 403 on ALL Admin mutation routes
        foreach ([$director, $field] as $nonAdmin) {
            $this->actingAs($nonAdmin)->postJson(route('administrasi.pks.store', $transaksi), ['id_tenaga_kerja' => $worker1->id_tenaga_kerja])->assertForbidden();
            $this->actingAs($nonAdmin)->patchJson(route('administrasi.pks.update', $pks), ['tanggal_pembuatan' => '2026-12-21'])->assertForbidden();
            $this->actingAs($nonAdmin)->deleteJson(route('administrasi.pks.destroy', $pks))->assertForbidden();
            $this->actingAs($nonAdmin)->patchJson(route('administrasi.pks.menunggu-tanda-tangan', $pks))->assertForbidden();
            $this->actingAs($nonAdmin)->postJson(route('administrasi.pks.unggah', $pks), ['file_pks' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertForbidden();
            $this->actingAs($nonAdmin)->postJson(route('administrasi.penempatan-sdm.store', $pks), ['posisi_pekerjaan' => 'X', 'lokasi_proyek' => 'Y', 'tanggal_mulai' => '2026-12-20'])->assertForbidden();
            $this->actingAs($nonAdmin)->patchJson(route('administrasi.penempatan-sdm.aktifkan', $placement))->assertForbidden();
            $this->actingAs($nonAdmin)->patchJson(route('administrasi.penempatan-sdm.selesai', $placement))->assertForbidden();
        }

        // Field Receiver gets 403 on ALL read & download routes too
        $this->actingAs($field)->getJson(route('pks.index'))->assertForbidden();
        $this->actingAs($field)->getJson(route('pks.show', $pks))->assertForbidden();
        $this->actingAs($field)->get(route('pks.dokumen', $pks))->assertForbidden();
        $this->actingAs($field)->getJson(route('penempatan-sdm.index'))->assertForbidden();
        $this->actingAs($field)->getJson(route('penempatan-sdm.show', $placement))->assertForbidden();

        // Read services enforce policies directly even outside route middleware
        try {
            app(PksReadService::class)->paginateFor($field);
            $this->fail('Expected AuthorizationException on PksReadService for Field Receiver.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        try {
            app(PenempatanSdmReadService::class)->paginateFor($field);
            $this->fail('Expected AuthorizationException on PenempatanSdmReadService for Field Receiver.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Missing file on disk returns safe 404 without exposing storage path
        Storage::disk(PksService::PRIVATE_DISK)->delete((string) $pks->file_pks);

        $missingRes = $this->actingAs($director)
            ->get(route('pks.dokumen', $pks))
            ->assertNotFound();
        $this->assertStringNotContainsString((string) $pks->file_pks, (string) $missingRes->getContent());
    }
}
