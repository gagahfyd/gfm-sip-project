<?php

namespace Tests\Feature;

use App\Models\Pks;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PksTest extends TestCase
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
            'nama_perusahaan' => 'PT Klien PKS',
            'alamat' => 'Jl. PKS No. 1',
            'nama_kontak' => 'Oki',
            'nomor_telepon' => '081234567803',
            'email' => 'klien_pks_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin PKS',
            'username' => 'admin_pks_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-PKS-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Pengadaan Jasa',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Pengadaan tenaga kerja',
            'persentase_markup' => 15.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 5000000.00,
            'total_harga_jual' => 5750000.00,
        ]);

        $idTenagaKerja1 = DB::table('tenaga_kerja')->insertGetId([
            'nama' => 'Bambang Sutrisno',
            'alamat' => 'Jl. Merdeka No. 10',
            'nomor_telepon' => '081234567804',
            'keahlian' => 'Teknisi Jaringan',
            'status' => 'tersedia',
        ]);

        $idTenagaKerja2 = DB::table('tenaga_kerja')->insertGetId([
            'nama' => 'Sari Wulandari',
            'alamat' => 'Jl. Merdeka No. 11',
            'nomor_telepon' => '081234567805',
            'keahlian' => 'Administrasi Proyek',
            'status' => 'tersedia',
        ]);

        return [
            'id_transaksi' => $idTransaksi,
            'id_tenaga_kerja_1' => $idTenagaKerja1,
            'id_tenaga_kerja_2' => $idTenagaKerja2,
        ];
    }

    public function test_pks_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('pks'));

        $expectedColumns = [
            'id_pks',
            'id_transaksi',
            'id_tenaga_kerja',
            'nomor_pks',
            'tanggal_pembuatan',
            'tanggal_penandatanganan',
            'status_pks',
            'file_pks',
        ];

        $this->assertTrue(Schema::hasColumns('pks', $expectedColumns));

        $columns = collect(Schema::getColumns('pks'))->keyBy('name');

        $this->assertFalse($columns['id_transaksi']['nullable']);
        $this->assertFalse($columns['id_tenaga_kerja']['nullable']);
        $this->assertFalse($columns['nomor_pks']['nullable']);
        $this->assertFalse($columns['tanggal_pembuatan']['nullable']);
        $this->assertTrue($columns['tanggal_penandatanganan']['nullable']);
        $this->assertFalse($columns['status_pks']['nullable']);
        $this->assertTrue($columns['file_pks']['nullable']);
    }

    public function test_can_create_pks_with_defaults_and_access_relationships(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $pks = Pks::create([
            'id_transaksi' => $refs['id_transaksi'],
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_1'],
            'nomor_pks' => 'PKS/2026/001',
            'tanggal_pembuatan' => '2026-12-01',
        ]);

        $pks->refresh();

        $this->assertNotNull($pks->id_pks);
        $this->assertSame('draft', $pks->status_pks);
        $this->assertNull($pks->tanggal_penandatanganan);
        $this->assertNull($pks->file_pks);
        $this->assertSame('2026-12-01', $pks->tanggal_pembuatan->toDateString());

        $this->assertInstanceOf(TransaksiPengadaan::class, $pks->transaksi);
        $this->assertSame($refs['id_transaksi'], $pks->transaksi->id_transaksi);

        $this->assertInstanceOf(TenagaKerja::class, $pks->tenagaKerja);
        $this->assertSame($refs['id_tenaga_kerja_1'], $pks->tenagaKerja->id_tenaga_kerja);
    }

    public function test_pks_supports_all_valid_status_values(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $pks = Pks::create([
            'id_transaksi' => $refs['id_transaksi'],
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_1'],
            'nomor_pks' => 'PKS/2026/002',
            'tanggal_pembuatan' => '2026-12-01',
        ]);

        foreach (['draft', 'menunggu_tanda_tangan', 'ditandatangani'] as $status) {
            $pks->update(['status_pks' => $status]);
            $this->assertSame($status, $pks->fresh()->status_pks);
        }
    }

    public function test_pks_enforces_unique_nomor_pks(): void
    {
        $refs = $this->createPrerequisiteRecords();

        Pks::create([
            'id_transaksi' => $refs['id_transaksi'],
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_1'],
            'nomor_pks' => 'PKS/2026/DUP',
            'tanggal_pembuatan' => '2026-12-01',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Pks::create([
            'id_transaksi' => $refs['id_transaksi'],
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_2'],
            'nomor_pks' => 'PKS/2026/DUP',
            'tanggal_pembuatan' => '2026-12-02',
        ]);
    }

    public function test_pks_foreign_key_constraints_prevent_invalid_references(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        $this->expectException(QueryException::class);

        Pks::create([
            'id_transaksi' => 999999,
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_1'],
            'nomor_pks' => 'PKS/2026/INVALID',
            'tanggal_pembuatan' => '2026-12-01',
        ]);
    }

    public function test_pks_foreign_key_restricts_deleting_referenced_tenaga_kerja(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        Pks::create([
            'id_transaksi' => $refs['id_transaksi'],
            'id_tenaga_kerja' => $refs['id_tenaga_kerja_1'],
            'nomor_pks' => 'PKS/2026/RESTRICT',
            'tanggal_pembuatan' => '2026-12-01',
        ]);

        $this->expectException(QueryException::class);

        DB::table('tenaga_kerja')->where('id_tenaga_kerja', $refs['id_tenaga_kerja_1'])->delete();
    }
}
