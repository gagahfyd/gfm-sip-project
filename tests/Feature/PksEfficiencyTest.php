<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Services\Documents\PdfDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PksEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createEligibleServiceTransaction(User $admin, int $quota = 4): TransaksiPengadaan
    {
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => 'jasa',
            'total_harga_beli' => '12000000.00',
            'total_harga_jual' => '13200000.00',
        ]);

        DetailPengadaan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Tenaga Kerja Proyek',
            'posisi_tenaga_kerja' => 'Teknisi & Operator',
            'jumlah' => $quota,
            'satuan' => 'orang',
            'harga_beli' => '3000000.00',
            'harga_jual' => '3300000.00',
        ]);

        Kontrak::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-05',
        ]);

        return $transaksi;
    }

    public function test_quick_create_workforce_from_pks_menu_reuses_validation_and_becomes_immediately_selectable(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $transaksi = $this->createEligibleServiceTransaction($admin, 2);

        // PKS create page exposes quick-create workforce UI
        $this->actingAs($admin)
            ->get(route('administrasi.pks.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertOk()
            ->assertSee('Tambah Tenaga Kerja Baru');

        // Director cannot quick-create workforce
        $this->actingAs($director)
            ->postJson(route('administrasi.tenaga-kerja.store'), [
                'nama' => 'Unauthorized Worker',
                'keahlian' => 'Teknisi',
                'status' => 'tersedia',
            ])
            ->assertForbidden();

        // Validation errors are enforced
        $this->actingAs($admin)
            ->postJson(route('administrasi.tenaga-kerja.store'), [
                'nama' => '',
                'keahlian' => '',
                'status' => 'invalid_status',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama', 'keahlian', 'status']);

        // Valid quick-create returns 201 and is immediately selectable on PKS create page
        $response = $this->actingAs($admin)
            ->postJson(route('administrasi.tenaga-kerja.store'), [
                'nama' => 'Rizky Pratama',
                'keahlian' => 'Teknisi Listrik',
                'nomor_telepon' => '08123456789',
                'alamat' => 'Sragen',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ])
            ->assertCreated()
            ->assertJsonFragment([
                'nama' => 'Rizky Pratama',
                'keahlian' => 'Teknisi Listrik',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ]);

        $newWorkerId = (int) $response->json('id_tenaga_kerja');
        $this->assertGreaterThan(0, $newWorkerId);

        $this->actingAs($admin)
            ->get(route('administrasi.pks.create', ['transaksi' => $transaksi->id_transaksi]))
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('Teknisi Listrik');
    }

    public function test_bulk_draft_creation_groups_by_category_creates_individual_drafts_and_does_not_persist_terms(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $director = User::factory()->withRole(UserRole::DIREKTUR)->create(['status' => true]);
        $transaksi = $this->createEligibleServiceTransaction($admin, 4);

        $elec1 = TenagaKerja::create(['nama' => 'Andi Listrik', 'keahlian' => 'Teknisi Listrik', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $elec2 = TenagaKerja::create(['nama' => 'Budi Listrik', 'keahlian' => 'Teknisi Listrik', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $oper1 = TenagaKerja::create(['nama' => 'Candra Operator', 'keahlian' => 'Operator Lapangan', 'status' => TenagaKerja::STATUS_TERSEDIA]);

        $renderedTermsByWorker = [];
        $spyPdf = new class($renderedTermsByWorker) extends PdfDocumentService
        {
            /** @var array<int, array<string, mixed>> */
            public array $captured;

            public function __construct(array &$captured)
            {
                $this->captured = &$captured;
            }

            public function renderPks(Pks $pks, array $terms, bool $showDirectorSignature = false): string
            {
                $this->captured[(int) $pks->id_tenaga_kerja] = $terms;

                return parent::renderPks($pks, $terms, $showDirectorSignature);
            }
        };
        $this->app->instance(PdfDocumentService::class, $spyPdf);

        $this->actingAs($admin)
            ->post(route('administrasi.pks.store-bulk', $transaksi), [
                'worker_ids' => [$elec1->id_tenaga_kerja, $elec2->id_tenaga_kerja, $oper1->id_tenaga_kerja],
                'tanggal_pembuatan' => '2026-12-08',
                'categories' => [
                    [
                        'kategori' => 'Teknisi Listrik',
                        'upah' => '4500000',
                        'satuan_upah' => 'bulan',
                        'jadwal_kerja' => 'Senin - Jumat, 08.00 - 17.00',
                        'waktu_istirahat' => '12.00 - 13.00',
                        'ketentuan_lembur' => 'Lembur listrik sesuai persetujuan',
                        'lokasi_penempatan' => 'Site A Sragen',
                        'durasi_kerja' => '3 bulan',
                        'fasilitas' => 'APD Listrik',
                        'ketentuan_tambahan' => 'Sertifikasi K3 wajib aktif.',
                    ],
                    [
                        'kategori' => 'Operator Lapangan',
                        'upah' => '3200000',
                        'satuan_upah' => 'bulan',
                        'jadwal_kerja' => 'Shift Pagi 07.00 - 15.00',
                        'waktu_istirahat' => '11.30 - 12.30',
                        'ketentuan_lembur' => 'Shift lembur 1.5x',
                        'lokasi_penempatan' => 'Site B Sragen',
                        'durasi_kerja' => '2 bulan',
                        'fasilitas' => 'Helm dan rompi',
                        'ketentuan_tambahan' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('pks.index'))
            ->assertSessionHas('success');

        // 3 individual PKS records created AND immediately submitted (diajukan) in one atomic action
        $pksList = Pks::query()->orderBy('id_pks')->get();
        $this->assertCount(3, $pksList);
        $this->assertSame(['GFM/PKS/2026/001', 'GFM/PKS/2026/002', 'GFM/PKS/2026/003'], $pksList->pluck('nomor_pks')->all());

        // Same-category workers receive identical work conditions; different categories receive their own conditions
        $this->assertSame($renderedTermsByWorker[$elec1->id_tenaga_kerja], $renderedTermsByWorker[$elec2->id_tenaga_kerja]);
        $this->assertSame('4500000', (string) $renderedTermsByWorker[$elec1->id_tenaga_kerja]['upah']);
        $this->assertSame('Site A Sragen', $renderedTermsByWorker[$elec1->id_tenaga_kerja]['lokasi_penempatan']);
        $this->assertSame('3200000', (string) $renderedTermsByWorker[$oper1->id_tenaga_kerja]['upah']);
        $this->assertSame('Site B Sragen', $renderedTermsByWorker[$oper1->id_tenaga_kerja]['lokasi_penempatan']);
        $this->assertNotSame($renderedTermsByWorker[$elec1->id_tenaga_kerja], $renderedTermsByWorker[$oper1->id_tenaga_kerja]);

        foreach ($pksList as $pks) {
            $this->assertSame(Pks::STATUS_DIAJUKAN, $pks->status_pks);
            $this->assertNotNull($pks->tanggal_pengajuan);
            $this->assertNull($pks->file_pks);
            $this->assertTrue(Storage::disk('local')->exists($pks->draftPdfPath()));
            $this->assertTrue(Storage::disk('local')->exists($pks->stagedApprovedPdfPath()));
            $this->assertStringStartsWith('%PDF-', (string) Storage::disk('local')->get($pks->draftPdfPath()));
        }

        // Verify no work-condition columns exist in pks table (zero persistence)
        $pksColumns = Schema::getColumnListing('pks');
        foreach (['upah', 'satuan_upah', 'jadwal_kerja', 'waktu_istirahat', 'ketentuan_lembur', 'ketentuan_kerja', 'fasilitas'] as $forbiddenCol) {
            $this->assertNotContains($forbiddenCol, $pksColumns);
        }

        // Director reviews and approves PKS #1 individually, while rejecting PKS #2 individually
        $firstPks = $pksList->first();
        $secondPks = $pksList->get(1);
        $originalDraftBytes = (string) Storage::disk('local')->get($firstPks->draftPdfPath());

        $directorDraftResp = $this->actingAs($director)->get(route('pks.pdf.draft', $firstPks));
        $directorDraftResp->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($originalDraftBytes, $directorDraftResp->getContent());

        $this->actingAs($director)
            ->post(route('direktur.pks.setujui', $firstPks))
            ->assertRedirect(route('pks.show', $firstPks));

        $this->assertSame(Pks::STATUS_DISETUJUI, $firstPks->fresh()->status_pks);
        $this->assertTrue(Storage::disk('local')->exists($firstPks->approvedPdfPath()));
        $this->assertStringStartsWith('%PDF-', (string) Storage::disk('local')->get($firstPks->approvedPdfPath()));

        // PKS #2 remains diajukan until Director decides on it individually
        $this->assertSame(Pks::STATUS_DIAJUKAN, $secondPks->fresh()->status_pks);
        $this->actingAs($director)
            ->post(route('direktur.pks.tolak', $secondPks), ['catatan_penolakan' => 'Perlu revisi jadwal kerja.'])
            ->assertRedirect(route('pks.show', $secondPks));
        $this->assertSame(Pks::STATUS_DITOLAK, $secondPks->fresh()->status_pks);

        // Worker-signed final upload works on approved PKS #1
        $this->actingAs($admin)
            ->post(route('administrasi.pks.unggah', $firstPks), [
                'file_pks' => UploadedFile::fake()->create('signed-andi.pdf', 100, 'application/pdf'),
                'tanggal_penandatanganan' => '2026-12-08',
            ])
            ->assertRedirect(route('pks.show', $firstPks));

        $this->assertSame(Pks::STATUS_DITANDATANGANI, $firstPks->fresh()->status_pks);
        $this->assertNotNull($firstPks->fresh()->file_pks);
    }

    public function test_bulk_creation_enforces_eligibility_quota_and_atomicity(): void
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $transaksi = $this->createEligibleServiceTransaction($admin, 2);

        $active1 = TenagaKerja::create(['nama' => 'Aktif 1', 'keahlian' => 'Teknisi', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $active2 = TenagaKerja::create(['nama' => 'Aktif 2', 'keahlian' => 'Teknisi', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $active3 = TenagaKerja::create(['nama' => 'Aktif 3', 'keahlian' => 'Teknisi', 'status' => TenagaKerja::STATUS_TERSEDIA]);
        $inactive = TenagaKerja::create(['nama' => 'Nonaktif', 'keahlian' => 'Teknisi', 'status' => TenagaKerja::STATUS_TIDAK_AKTIF]);

        $validCategory = [[
            'kategori' => 'Teknisi',
            'upah' => '3000000',
            'satuan_upah' => 'bulan',
            'jadwal_kerja' => '08.00 - 17.00',
            'waktu_istirahat' => '12.00 - 13.00',
            'ketentuan_lembur' => 'Sesuai persetujuan',
            'lokasi_penempatan' => 'Sragen',
            'durasi_kerja' => '2 bulan',
        ]];

        // 1. Inactive worker in batch fails atomically (0 PKS created, 0 orphan PDFs)
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store-bulk', $transaksi), [
                'worker_ids' => [$active1->id_tenaga_kerja, $inactive->id_tenaga_kerja],
                'categories' => $validCategory,
            ])
            ->assertSessionHasErrors('worker_ids');

        $this->assertDatabaseCount('pks', 0);
        $this->assertSame([], Storage::disk('local')->files('pks/drafts'));

        // 2. Exceeding transaction quota (3 workers when quota is 2) fails atomically
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store-bulk', $transaksi), [
                'worker_ids' => [$active1->id_tenaga_kerja, $active2->id_tenaga_kerja, $active3->id_tenaga_kerja],
                'categories' => $validCategory,
            ])
            ->assertSessionHasErrors('worker_ids');

        $this->assertDatabaseCount('pks', 0);

        // 3. Create 1 valid PKS, then attempting duplicate worker in bulk fails atomically
        $this->actingAs($admin)
            ->post(route('administrasi.pks.store-bulk', $transaksi), [
                'worker_ids' => [$active1->id_tenaga_kerja],
                'categories' => $validCategory,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('pks', 1);

        $this->actingAs($admin)
            ->post(route('administrasi.pks.store-bulk', $transaksi), [
                'worker_ids' => [$active1->id_tenaga_kerja],
                'categories' => $validCategory,
            ])
            ->assertSessionHasErrors('worker_ids');

        $this->assertDatabaseCount('pks', 1);
    }
}
