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
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceWorkforceAdminUiTest extends TestCase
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
    private function seedContext(): array
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true, 'nama' => 'Admin Pengadaan']);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true, 'nama' => 'Direktur Utama']);
        $field = User::factory()->withRole(UserRole::PENERIMA_LAPANGAN)->create(['status' => true, 'nama' => 'Staf Lapangan']);

        $klien = Klien::factory()->create(['nama_perusahaan' => 'PT Klien Layanan']);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'nama_proyek' => 'Proyek Dukungan IT',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Helpdesk',
            'posisi_tenaga_kerja' => 'Helpdesk Engineer',
            'jumlah' => 2,
            'satuan' => 'orang',
            'harga_beli' => '3500000.00',
            'persentase_markup' => '10.00',
            'harga_jual' => '3850000.00',
        ]);

        $worker1 = TenagaKerja::create([
            'nama' => 'Fajar Nugroho',
            'keahlian' => 'Helpdesk Engineer',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        $worker2 = TenagaKerja::create([
            'nama' => 'Lina Marlina',
            'keahlian' => 'System Support',
            'status' => TenagaKerja::STATUS_TERSEDIA,
        ]);

        return compact('admin', 'director', 'field', 'transaksi', 'worker1', 'worker2');
    }

    public function test_admin_pks_and_placement_full_ui_workflow_without_storage_path_leakage(): void
    {
        ['admin' => $admin, 'transaksi' => $transaksi, 'worker1' => $worker1, 'worker2' => $worker2] = $this->seedContext();

        // Sidebar links & Buat PKS button on valid service transaction detail
        $this->actingAs($admin)
            ->get(route('administrasi.transaksi-pengadaan.show', $transaksi))
            ->assertOk()
            ->assertSee('Buat PKS')
            ->assertSee('Penempatan SDM');

        // PKS create page renders eligible transaction & workers
        $this->actingAs($admin)
            ->get(route('administrasi.pks.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertOk()
            ->assertViewIs('administrasi.pks.create')
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Fajar Nugroho');

        // Create draft PKS #1 via HTML form
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker1->id_tenaga_kerja,
                'tanggal_pembuatan' => '2026-12-20',
            ])
            ->assertRedirect();

        $pks = Pks::query()->sole();
        $this->assertSame('GFM/PKS/2026/001', $pks->nomor_pks);

        // Edit draft PKS #1
        $this->actingAs($admin)
            ->get(route('administrasi.pks.edit', $pks))
            ->assertOk()
            ->assertViewIs('administrasi.pks.edit')
            ->assertSee('GFM/PKS/2026/001');

        $this->actingAs($admin)
            ->patch(route('administrasi.pks.update', $pks), [
                'id_tenaga_kerja' => $worker2->id_tenaga_kerja,
                'tanggal_pembuatan' => '2026-12-20',
            ])
            ->assertRedirect(route('pks.show', $pks))
            ->assertSessionHas('success');

        $this->assertSame($worker2->id_tenaga_kerja, $pks->fresh()->id_tenaga_kerja);

        // Create & delete a second draft PKS
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store', $transaksi), [
                'id_tenaga_kerja' => $worker1->id_tenaga_kerja,
            ])
            ->assertRedirect();

        $draft2 = Pks::query()->where('id_pks', '!=', $pks->id_pks)->sole();

        $this->actingAs($admin)
            ->delete(route('administrasi.pks.destroy', $draft2))
            ->assertRedirect(route('pks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pks', ['id_pks' => $draft2->id_pks]);

        // Submit draft #1 -> menunggu_tanda_tangan
        $this->actingAs($admin)
            ->patch(route('administrasi.pks.menunggu-tanda-tangan', $pks))
            ->assertRedirect(route('pks.show', $pks));

        // Waiting PKS cannot open edit page
        $this->actingAs($admin)
            ->get(route('administrasi.pks.edit', $pks))
            ->assertRedirect(route('pks.show', $pks))
            ->assertSessionHas('error');

        // Upload signed document -> ditandatangani
        $this->actingAs($admin)
            ->post(route('administrasi.pks.unggah', $pks), [
                'file_pks' => UploadedFile::fake()->create('signed-pks.pdf', 120, 'application/pdf'),
                'tanggal_penandatanganan' => '2026-12-20',
            ])
            ->assertRedirect(route('pks.show', $pks))
            ->assertSessionHas('success');

        $pks->refresh();
        $this->assertSame(Pks::STATUS_DITANDATANGANI, $pks->status_pks);
        $storedPath = (string) $pks->file_pks;

        // PKS index & show render cleanly, provide download link, and NEVER leak raw storage path
        $pksIndexHtml = (string) $this->actingAs($admin)
            ->get(route('pks.index', ['status' => 'ditandatangani']))
            ->assertOk()
            ->assertViewIs('administrasi.pks.index')
            ->assertSee('GFM/PKS/2026/001')
            ->assertSee('Tersedia')
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $pksIndexHtml);

        $pksShowHtml = (string) $this->actingAs($admin)
            ->get(route('pks.show', $pks))
            ->assertOk()
            ->assertViewIs('administrasi.pks.show')
            ->assertSee('Unduh Dokumen PKS')
            ->assertSee(route('pks.dokumen', $pks), false)
            ->assertSee('Buat Penempatan SDM')
            ->assertDontSee('Edit Draft')
            ->assertDontSee('Hapus Draft PKS')
            ->getContent();
        $this->assertStringNotContainsString($storedPath, $pksShowHtml);

        $this->actingAs($admin)
            ->get(route('pks.dokumen', $pks))
            ->assertOk()
            ->assertDownload('GFM-PKS-2026-001.pdf');

        // Placement create page & store
        $this->actingAs($admin)
            ->get(route('administrasi.penempatan-sdm.create', ['pks' => $pks->id_pks]))
            ->assertOk()
            ->assertViewIs('administrasi.penempatan-sdm.create')
            ->assertSee('GFM/PKS/2026/001');

        $this->actingAs($admin)
            ->post(route('administrasi.penempatan-sdm.store', $pks), [
                'posisi_pekerjaan' => 'System Support',
                'lokasi_proyek' => 'Sragen',
                'tanggal_mulai' => '2026-12-20',
            ])
            ->assertRedirect();

        $placement = PenempatanSdm::query()->sole();
        $this->assertSame(PenempatanSdm::STATUS_DIRENCANAKAN, $placement->status_penempatan);

        // Placement index & show
        $this->actingAs($admin)
            ->get(route('penempatan-sdm.index', ['status' => 'direncanakan']))
            ->assertOk()
            ->assertViewIs('administrasi.penempatan-sdm.index')
            ->assertSee('Lina Marlina')
            ->assertSee('System Support');

        $this->actingAs($admin)
            ->get(route('penempatan-sdm.show', $placement))
            ->assertOk()
            ->assertViewIs('administrasi.penempatan-sdm.show')
            ->assertSee('Aktifkan Penempatan')
            ->assertDontSee('Selesaikan Penempatan');

        // Activate placement -> berlangsung & worker becomes ditempatkan
        $this->actingAs($admin)
            ->patch(route('administrasi.penempatan-sdm.aktifkan', $placement))
            ->assertRedirect(route('penempatan-sdm.show', $placement))
            ->assertSessionHas('success');

        $this->assertSame(PenempatanSdm::STATUS_BERLANGSUNG, $placement->fresh()->status_penempatan);
        $this->assertSame(TenagaKerja::STATUS_DITEMPATKAN, $worker2->fresh()->status);

        // Invalid transition (re-activating active placement) returns validation error
        $this->actingAs($admin)
            ->from(route('penempatan-sdm.show', $placement))
            ->patch(route('administrasi.penempatan-sdm.aktifkan', $placement))
            ->assertRedirect(route('penempatan-sdm.show', $placement))
            ->assertSessionHasErrors('status_penempatan');

        // Complete placement -> selesai & worker reverts to tersedia
        $this->actingAs($admin)
            ->patch(route('administrasi.penempatan-sdm.selesai', $placement), [
                'tanggal_selesai' => '2026-12-24',
            ])
            ->assertRedirect(route('penempatan-sdm.show', $placement))
            ->assertSessionHas('success');

        $this->assertSame(PenempatanSdm::STATUS_SELESAI, $placement->fresh()->status_penempatan);
        $this->assertSame('2026-12-24', $placement->fresh()->tanggal_selesai->toDateString());
        $this->assertSame(TenagaKerja::STATUS_TERSEDIA, $worker2->fresh()->status);

        $this->actingAs($admin)
            ->get(route('penempatan-sdm.show', $placement))
            ->assertOk()
            ->assertDontSee('Aktifkan Penempatan')
            ->assertDontSee('Selesaikan Penempatan');
    }

    public function test_director_and_field_receiver_cannot_access_admin_workforce_form_routes(): void
    {
        ['director' => $director, 'field' => $field, 'transaksi' => $transaksi, 'worker1' => $worker1] = $this->seedContext();

        $pks = app(PksService::class)->create($transaksi, ['id_tenaga_kerja' => $worker1->id_tenaga_kerja]);

        foreach ([$director, $field] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('administrasi.pks.create'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('administrasi.pks.edit', $pks))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('administrasi.penempatan-sdm.create'))->assertForbidden();
        }

        // Field Receiver remains blocked on read routes too
        $this->actingAs($field)->get(route('pks.index'))->assertForbidden();
        $this->actingAs($field)->get(route('penempatan-sdm.index'))->assertForbidden();
    }
}
