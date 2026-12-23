<?php

namespace Tests\Feature;

use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KontrakTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisiteRecords(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Kontrak',
            'alamat' => 'Jl. Kontrak No. 1',
            'nama_kontak' => 'Rina',
            'nomor_telepon' => '081234567891',
            'email' => 'klien_kontrak_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Kontrak',
            'username' => 'admin_kontrak_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idDirektur = DB::table('pengguna')->insertGetId([
            'nama' => 'Direktur Kontrak',
            'username' => 'direktur_kontrak_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'direktur',
            'status' => true,
        ]);

        $idTransaksi1 = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-K1-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Kontrak 1',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan kontrak 1',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $idTransaksi2 = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-K2-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Kontrak 2',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Pengadaan kontrak 2',
            'persentase_markup' => 15.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 2000000.00,
            'total_harga_jual' => 2300000.00,
        ]);

        return [
            'id_direktur' => $idDirektur,
            'id_transaksi_1' => $idTransaksi1,
            'id_transaksi_2' => $idTransaksi2,
        ];
    }

    public function test_kontrak_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('kontrak'));

        $expectedColumns = [
            'id_kontrak',
            'id_transaksi',
            'id_pengguna',
            'nomor_kontrak',
            'tanggal_pengajuan',
            'tanggal_persetujuan',
            'tanggal_validasi',
            'status_kontrak',
            'file_kontrak',
            'catatan_penolakan',
        ];

        $this->assertTrue(Schema::hasColumns('kontrak', $expectedColumns));

        $columns = collect(Schema::getColumns('kontrak'))->keyBy('name');

        $this->assertFalse($columns['id_transaksi']['nullable']);
        $this->assertTrue($columns['id_pengguna']['nullable']);
        $this->assertFalse($columns['nomor_kontrak']['nullable']);
        $this->assertTrue($columns['tanggal_pengajuan']['nullable']);
        $this->assertTrue($columns['tanggal_persetujuan']['nullable']);
        $this->assertTrue($columns['tanggal_validasi']['nullable']);
        $this->assertFalse($columns['status_kontrak']['nullable']);
        $this->assertTrue($columns['file_kontrak']['nullable']);
        $this->assertTrue($columns['catatan_penolakan']['nullable']);
    }

    public function test_can_create_kontrak_with_default_draft_status_and_nullable_fields(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $kontrak = Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/001',
        ]);

        $kontrak->refresh();

        $this->assertNotNull($kontrak->id_kontrak);
        $this->assertSame('draft', $kontrak->status_kontrak);
        $this->assertNull($kontrak->id_pengguna);
        $this->assertNull($kontrak->tanggal_pengajuan);
        $this->assertNull($kontrak->tanggal_persetujuan);
        $this->assertNull($kontrak->tanggal_validasi);
        $this->assertNull($kontrak->file_kontrak);
        $this->assertNull($kontrak->catatan_penolakan);
    }

    public function test_kontrak_supports_all_valid_status_values(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $kontrak = Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/002',
        ]);

        foreach (['draft', 'diajukan', 'ditolak', 'disetujui', 'valid', 'dibatalkan'] as $status) {
            $kontrak->update(['status_kontrak' => $status]);
            $this->assertSame($status, $kontrak->fresh()->status_kontrak);
        }
    }

    public function test_kontrak_enforces_one_contract_per_transaksi(): void
    {
        $refs = $this->createPrerequisiteRecords();

        Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/003',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/004',
        ]);
    }

    public function test_kontrak_enforces_unique_nomor_kontrak(): void
    {
        $refs = $this->createPrerequisiteRecords();

        Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/DUPLICATE',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_2'],
            'nomor_kontrak' => 'KTR/2026/DUPLICATE',
        ]);
    }

    public function test_kontrak_relationships_return_expected_models(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $kontrak = Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'id_pengguna' => $refs['id_direktur'],
            'nomor_kontrak' => 'KTR/2026/005',
            'tanggal_pengajuan' => '2026-11-30',
            'tanggal_persetujuan' => '2026-12-01',
            'tanggal_validasi' => '2026-12-02',
            'status_kontrak' => 'valid',
            'file_kontrak' => 'kontrak/ktr-005.pdf',
        ]);

        $this->assertInstanceOf(TransaksiPengadaan::class, $kontrak->transaksi);
        $this->assertSame($refs['id_transaksi_1'], $kontrak->transaksi->id_transaksi);

        $this->assertInstanceOf(User::class, $kontrak->pengguna);
        $this->assertSame($refs['id_direktur'], $kontrak->pengguna->id_pengguna);

        $this->assertSame('2026-11-30', $kontrak->tanggal_pengajuan->toDateString());
        $this->assertSame('2026-12-01', $kontrak->tanggal_persetujuan->toDateString());
        $this->assertSame('2026-12-02', $kontrak->tanggal_validasi->toDateString());
    }

    public function test_kontrak_foreign_key_constraints_prevent_invalid_references(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        Kontrak::create([
            'id_transaksi' => 999999,
            'nomor_kontrak' => 'KTR/2026/INVALID-TRX',
        ]);
    }

    public function test_kontrak_foreign_key_restricts_deleting_referenced_transaksi(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        Kontrak::create([
            'id_transaksi' => $refs['id_transaksi_1'],
            'nomor_kontrak' => 'KTR/2026/RESTRICT',
        ]);

        $this->expectException(QueryException::class);

        DB::table('transaksi_pengadaan')->where('id_transaksi', $refs['id_transaksi_1'])->delete();
    }
}
