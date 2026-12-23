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
use App\Services\Workforce\PksService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class PksBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PksService::PRIVATE_DISK);
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{transaksi:TransaksiPengadaan, workers:array<int, TenagaKerja>}
     */
    private function seedServiceTransaction(
        string $jenis = 'jasa',
        string $contractStatus = 'valid',
        int $workerSlots = 2,
    ): array {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create(['status' => true]);
        $klien = Klien::factory()->create();

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $admin->id_pengguna,
            'jenis_pengadaan' => $jenis,
            'nama_proyek' => 'Proyek Tenaga Kerja Operasional',
        ]);

        if ($contractStatus !== 'none') {
            Kontrak::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_kontrak' => $contractStatus,
                'tanggal_validasi' => $contractStatus === 'valid' ? '2026-12-01' : null,
            ]);
        }

        if ($workerSlots > 0) {
            DetailPengadaan::factory()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'nama_kebutuhan' => 'Tenaga Teknisi',
                'posisi_tenaga_kerja' => $jenis === 'jasa' ? 'Teknisi Lapangan' : null,
                'jumlah' => $workerSlots,
                'satuan' => 'orang',
                'harga_beli' => '3000000.00',
                'persentase_markup' => '10.00',
                'harga_jual' => '3300000.00',
            ]);
        }

        $workers = [
            TenagaKerja::create([
                'nama' => 'Budi Santoso',
                'keahlian' => 'Teknisi Jaringan',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ]),
            TenagaKerja::create([
                'nama' => 'Siti Aminah',
                'keahlian' => 'Teknisi Server',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ]),
            TenagaKerja::create([
                'nama' => 'Roni Pratama',
                'keahlian' => 'Teknisi Listrik',
                'status' => TenagaKerja::STATUS_TERSEDIA,
            ]),
        ];

        return compact('transaksi', 'workers');
    }

    public function test_creates_pks_with_yearly_numbering_and_enforces_prerequisites_and_limits(): void
    {
        $service = app(PksService::class);
        ['transaksi' => $transaksi, 'workers' => $workers] = $this->seedServiceTransaction('jasa', 'valid', 2);

        // Client-supplied nomor_pks / status_pks are ignored.
        $pks1 = $service->create($transaksi, [
            'id_tenaga_kerja' => $workers[0]->id_tenaga_kerja,
            'nomor_pks' => 'FAKE-001',
            'status_pks' => Pks::STATUS_DITANDATANGANI,
        ]);

        $this->assertSame('GFM/PKS/2026/001', $pks1->nomor_pks);
        $this->assertSame(Pks::STATUS_DRAFT, $pks1->status_pks);
        $this->assertSame('2026-12-10', $pks1->tanggal_pembuatan->toDateString());
        $this->assertNull($pks1->tanggal_penandatanganan);
        $this->assertNull($pks1->file_pks);

        // Same worker cannot receive second PKS on same transaction (D-906).
        try {
            $service->create($transaksi, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);
            $this->fail('Expected ValidationException for duplicate worker on same transaction.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_tenaga_kerja', $e->errors());
        }

        // Second distinct worker succeeds and increments sequence.
        $pks2 = $service->create($transaksi, [
            'id_tenaga_kerja' => $workers[1]->id_tenaga_kerja,
            'tanggal_pembuatan' => '2026-12-11',
        ]);
        $this->assertSame('GFM/PKS/2026/002', $pks2->nomor_pks);

        // Third worker exceeds sum(detail_pengadaan.jumlah) = 2 (D-906).
        try {
            $service->create($transaksi, ['id_tenaga_kerja' => $workers[2]->id_tenaga_kerja]);
            $this->fail('Expected ValidationException when exceeding total workforce detail quantity.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_transaksi', $e->errors());
        }

        // Yearly sequence resets in 2027 on another valid service transaction.
        ['transaksi' => $transaksi2027] = $this->seedServiceTransaction('jasa', 'valid', 1);
        $pks2027 = $service->create($transaksi2027, [
            'id_tenaga_kerja' => $workers[0]->id_tenaga_kerja,
            'tanggal_pembuatan' => '2027-01-05',
        ]);
        $this->assertSame('GFM/PKS/2027/001', $pks2027->nomor_pks);
    }

    public function test_rejects_goods_transaction_non_valid_contract_and_inactive_worker(): void
    {
        $service = app(PksService::class);

        ['transaksi' => $goodsTx, 'workers' => $workers] = $this->seedServiceTransaction('barang', 'valid', 2);
        try {
            $service->create($goodsTx, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);
            $this->fail('Expected ValidationException for barang transaction.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_transaksi', $e->errors());
        }

        foreach (['none', 'draft', 'diajukan', 'disetujui', 'ditolak'] as $status) {
            ['transaksi' => $tx] = $this->seedServiceTransaction('jasa', $status, 2);
            try {
                $service->create($tx, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);
                $this->fail("Expected ValidationException for contract status {$status}.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('id_transaksi', $e->errors());
            }
        }

        ['transaksi' => $validTx] = $this->seedServiceTransaction('jasa', 'valid', 2);
        $inactive = TenagaKerja::create([
            'nama' => 'Non Aktif',
            'keahlian' => 'Teknisi',
            'status' => TenagaKerja::STATUS_TIDAK_AKTIF,
        ]);

        try {
            $service->create($validTx, ['id_tenaga_kerja' => $inactive->id_tenaga_kerja]);
            $this->fail('Expected ValidationException for tidak_aktif worker.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('id_tenaga_kerja', $e->errors());
        }
    }

    public function test_draft_edit_delete_and_signed_document_lifecycle_with_rollback_cleanup(): void
    {
        $service = app(PksService::class);
        ['transaksi' => $transaksi, 'workers' => $workers] = $this->seedServiceTransaction('jasa', 'valid', 3);

        // Draft can be edited and deleted.
        $draftToDelete = $service->create($transaksi, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);
        $updated = $service->updateDraft($draftToDelete, [
            'id_tenaga_kerja' => $workers[1]->id_tenaga_kerja,
            'tanggal_pembuatan' => '2026-12-12',
        ]);
        $this->assertSame($workers[1]->id_tenaga_kerja, $updated->id_tenaga_kerja);
        $this->assertSame('2026-12-12', $updated->tanggal_pembuatan->toDateString());

        $service->deleteDraft($updated);
        $this->assertDatabaseMissing('pks', ['id_pks' => $updated->id_pks]);

        // Create PKS and transition draft -> menunggu_tanda_tangan -> ditandatangani.
        $pks = $service->create($transaksi, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);

        // Cannot upload signed document directly on draft; newly stored file must be cleaned up.
        $pdfOnDraft = UploadedFile::fake()->create('pks-draft.pdf', 100, 'application/pdf');
        try {
            $service->uploadSignedDocument($pks, $pdfOnDraft);
            $this->fail('Expected ValidationException when uploading on draft PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status_pks', $e->errors());
        }
        $this->assertSame([], Storage::disk(PksService::PRIVATE_DISK)->allFiles());

        // Move to menunggu_tanda_tangan.
        $waiting = $service->markWaitingSignature($pks);
        $this->assertSame(Pks::STATUS_MENUNGGU_TANDA_TANGAN, $waiting->status_pks);

        // Waiting PKS cannot be edited or deleted.
        try {
            $service->updateDraft($waiting, ['id_tenaga_kerja' => $workers[2]->id_tenaga_kerja]);
            $this->fail('Expected ValidationException editing waiting PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pks', $e->errors());
        }

        try {
            $service->deleteDraft($waiting);
            $this->fail('Expected ValidationException deleting waiting PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pks', $e->errors());
        }

        // Invalid mime or oversized file rejected before DB mutation.
        $badFile = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');
        try {
            $service->uploadSignedDocument($waiting, $badFile);
            $this->fail('Expected ValidationException for invalid file mime.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file_pks', $e->errors());
        }

        // Signed date earlier than tanggal_pembuatan rolls back and removes stored file.
        $pdfEarlyDate = UploadedFile::fake()->create('pks-early.pdf', 100, 'application/pdf');
        try {
            $service->uploadSignedDocument($waiting, $pdfEarlyDate, '2026-12-01');
            $this->fail('Expected ValidationException for signed date before creation date.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_penandatanganan', $e->errors());
        }
        $this->assertSame([], Storage::disk(PksService::PRIVATE_DISK)->allFiles());

        // Valid upload stores file privately and finalizes PKS.
        $validPdf = UploadedFile::fake()->create('pks-signed.pdf', 256, 'application/pdf');
        $signed = $service->uploadSignedDocument($waiting, $validPdf);
        $this->assertSame(Pks::STATUS_DITANDATANGANI, $signed->status_pks);
        $this->assertSame('2026-12-10', $signed->tanggal_penandatanganan->toDateString());
        $this->assertNotNull($signed->file_pks);
        Storage::disk(PksService::PRIVATE_DISK)->assertExists($signed->file_pks);

        // Signed PKS is immutable: re-upload, edit, and delete are rejected.
        $replacement = UploadedFile::fake()->create('pks-v2.pdf', 100, 'application/pdf');
        try {
            $service->uploadSignedDocument($signed, $replacement);
            $this->fail('Expected ValidationException re-uploading signed PKS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status_pks', $e->errors());
        }
        $this->assertCount(1, Storage::disk(PksService::PRIVATE_DISK)->allFiles());

        $this->expectException(LogicException::class);
        $signed->fresh()->delete();
    }

    public function test_model_guards_block_backward_transitions_and_core_mutations(): void
    {
        $service = app(PksService::class);
        ['transaksi' => $transaksi, 'workers' => $workers] = $this->seedServiceTransaction('jasa', 'valid', 2);

        $pks = $service->create($transaksi, ['id_tenaga_kerja' => $workers[0]->id_tenaga_kerja]);

        try {
            $pks->fresh()->update(['nomor_pks' => 'GFM/PKS/2026/999']);
            $this->fail('Expected LogicException changing nomor_pks.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        try {
            $pks->fresh()->update(['status_pks' => Pks::STATUS_DITANDATANGANI]);
            $this->fail('Expected LogicException skipping draft -> ditandatangani.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $waiting = $service->markWaitingSignature($pks);

        $this->expectException(LogicException::class);
        $waiting->fresh()->update(['status_pks' => Pks::STATUS_DRAFT]);
    }
}
