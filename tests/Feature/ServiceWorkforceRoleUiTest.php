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
use Tests\TestCase;

class ServiceWorkforceRoleUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{admin:User, director:User, field:User, transaksi:TransaksiPengadaan, draftPks:Pks, signedPks:Pks, placement:PenempatanSdm}
     */
    private function seedWorkforceScenario(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin Pengadaan']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur Utama']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Jasa Utama']);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => 'Proyek Operasional Data Center',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Engineer Data Center',
            'posisi_tenaga_kerja' => 'Data Center Engineer',
            'jumlah' => 2,
            'satuan' => 'orang',
            'harga_beli' => '4500000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '4950000.00',
        ]);

        $worker1 = TenagaKerja::create([
            'nama' => 'Wahyu Saputra',
            'keahlian' => 'Data Center Engineer',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $worker2 = TenagaKerja::create([
            'nama' => 'Nadia Putri',
            'keahlian' => 'Monitoring Operator',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $pksService = app(PksService::class);
        $signedPks = $pksService->create($transaksi, ['id_tenaga_kerja' => $worker1->id_tenaga_kerja]);
        $signedPks = $pksService->markWaitingSignature($signedPks);
        $signedPks = $pksService->uploadSignedDocument(
            $signedPks,
            UploadedFile::fake()->create('pks-signed.pdf', 100, 'application/pdf'),
            '2026-12-20'
        );

        $draftPks = $pksService->create($transaksi, ['id_tenaga_kerja' => $worker2->id_tenaga_kerja]);

        $placement = app(PenempatanSdmService::class)->create($signedPks, [
            'posisi_pekerjaan' => 'Data Center Engineer',
            'lokasi_proyek' => 'Sragen DC-1',
            'tanggal_mulai' => '2026-12-20',
        ]);

        return compact('admin', 'director', 'field', 'transaksi', 'draftPks', 'signedPks', 'placement');
    }

    public function test_director_has_sidebar_links_read_only_html_pages_and_secure_download_without_path_leakage(): void
    {
        ['director' => $director, 'transaksi' => $transaksi, 'draftPks' => $draftPks, 'signedPks' => $signedPks, 'placement' => $placement] = $this->seedWorkforceScenario();
        $storedPath = (string) $signedPks->file_pks;

        // Director sidebar displays PKS & Penempatan SDM
        $this->actingAs($director)
            ->get(route('direktur.index'))
            ->assertOk()
            ->assertSee(route('pks.index'), false)
            ->assertSee(route('penempatan-sdm.index'), false);

        // Director PKS index & show (both signed and draft) are strictly read-only
        $pksIndexHtml = (string) $this->actingAs($director)
            ->get(route('pks.index'))
            ->assertOk()
            ->assertViewIs('direktur.pks.index')
            ->assertSee($signedPks->nomor_pks)
            ->assertSee('Wahyu Saputra')
            ->assertDontSee('Buat PKS')
            ->assertDontSee(route('administrasi.pks.create'), false)
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $pksIndexHtml);

        $pksSignedHtml = (string) $this->actingAs($director)
            ->get(route('pks.show', $signedPks))
            ->assertOk()
            ->assertViewIs('direktur.pks.show')
            ->assertSee($signedPks->nomor_pks)
            ->assertSee('Unduh Dokumen PKS')
            ->assertSee(route('pks.dokumen', $signedPks), false)
            ->assertSee(route('direktur.transaksi-pengadaan.show', $transaksi), false)
            ->assertSee('Mode tinjauan Direktur')
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $pksSignedHtml);

        $pksDraftHtml = (string) $this->actingAs($director)
            ->get(route('pks.show', $draftPks))
            ->assertOk()
            ->assertViewIs('direktur.pks.show')
            ->assertSee($draftPks->nomor_pks)
            ->assertSee('Mode tinjauan Direktur')
            ->getContent();

        foreach ([$pksSignedHtml, $pksDraftHtml] as $html) {
            foreach ([
                'Edit Draft',
                'Ajukan Tanda Tangan',
                'Hapus Draft PKS',
                'Unggah &amp; Finalisasi PKS',
                'Buat Penempatan SDM',
                '/administrasi/pks',
                '/administrasi/penempatan-sdm',
            ] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $html);
            }
        }

        // Director can download signed document securely
        $this->actingAs($director)
            ->get(route('pks.dokumen', $signedPks))
            ->assertOk()
            ->assertDownload('GFM-PKS-2026-001.pdf');

        // Director Placement index & show are strictly read-only
        $this->actingAs($director)
            ->get(route('penempatan-sdm.index'))
            ->assertOk()
            ->assertViewIs('direktur.penempatan-sdm.index')
            ->assertSee('Wahyu Saputra')
            ->assertSee('Data Center Engineer')
            ->assertDontSee('Buat Penempatan SDM')
            ->assertDontSee(route('administrasi.penempatan-sdm.create'), false);

        $placementShowHtml = (string) $this->actingAs($director)
            ->get(route('penempatan-sdm.show', $placement))
            ->assertOk()
            ->assertViewIs('direktur.penempatan-sdm.show')
            ->assertSee('Sragen DC-1')
            ->assertSee('direncanakan')
            ->assertSee('Mode baca saja')
            ->getContent();

        foreach ([
            'Aktifkan Penempatan',
            'Selesaikan Penempatan',
            '/administrasi/penempatan-sdm',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $placementShowHtml);
        }
    }

    public function test_field_receiver_remains_blocked_and_admin_html_and_json_contracts_are_preserved(): void
    {
        ['admin' => $admin, 'director' => $director, 'field' => $field, 'signedPks' => $signedPks, 'placement' => $placement] = $this->seedWorkforceScenario();

        // Field Receiver gets 403 on all PKS & placement endpoints and has no sidebar links
        $this->actingAs($field)
            ->get(route('lapangan.index'))
            ->assertOk()
            ->assertDontSee(route('pks.index'), false)
            ->assertDontSee(route('penempatan-sdm.index'), false);

        $this->actingAs($field)->get(route('pks.index'))->assertForbidden();
        $this->actingAs($field)->get(route('pks.show', $signedPks))->assertForbidden();
        $this->actingAs($field)->get(route('pks.dokumen', $signedPks))->assertForbidden();
        $this->actingAs($field)->get(route('penempatan-sdm.index'))->assertForbidden();
        $this->actingAs($field)->get(route('penempatan-sdm.show', $placement))->assertForbidden();

        // Admin HTML views remain intact with management actions
        $this->actingAs($admin)
            ->get(route('pks.index'))
            ->assertOk()
            ->assertViewIs('administrasi.pks.index')
            ->assertSee('Buat PKS');

        $this->actingAs($admin)
            ->get(route('penempatan-sdm.show', $placement))
            ->assertOk()
            ->assertViewIs('administrasi.penempatan-sdm.show')
            ->assertSee('Aktifkan Penempatan');

        // JSON contract preserved for both Admin & Director
        foreach ([$admin, $director] as $actor) {
            $this->actingAs($actor)
                ->getJson(route('pks.show', $signedPks))
                ->assertOk()
                ->assertJsonPath('nomor_pks', $signedPks->nomor_pks)
                ->assertJsonMissingPath('file_pks');

            $this->actingAs($actor)
                ->getJson(route('penempatan-sdm.show', $placement))
                ->assertOk()
                ->assertJsonPath('posisi_pekerjaan', 'Data Center Engineer');
        }
    }
}
