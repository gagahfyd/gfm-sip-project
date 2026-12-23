<?php

namespace Tests\Feature;

use App\Models\PenempatanSdm;
use App\Models\Pks;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenempatanSdmTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisitePks(): Pks
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Penempatan',
            'alamat' => 'Jl. Penempatan No. 1',
            'nama_kontak' => 'Putra',
            'nomor_telepon' => '081234567806',
            'email' => 'klien_sdm_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Penempatan',
            'username' => 'admin_sdm_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-SDM-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Penempatan SDM',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Penempatan tenaga kerja proyek',
            'persentase_markup' => 15.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 5000000.00,
            'total_harga_jual' => 5750000.00,
        ]);

        $idTenagaKerja = DB::table('tenaga_kerja')->insertGetId([
            'nama' => 'Rudi Hartono',
            'alamat' => 'Jl. Melati No. 5',
            'nomor_telepon' => '081234567807',
            'keahlian' => 'Operator Lapangan',
            'status' => 'tersedia',
        ]);

        return Pks::create([
            'id_transaksi' => $idTransaksi,
            'id_tenaga_kerja' => $idTenagaKerja,
            'nomor_pks' => 'PKS-SDM-' . uniqid(),
            'tanggal_pembuatan' => '2026-12-01',
            'tanggal_penandatanganan' => '2026-12-02',
            'status_pks' => 'ditandatangani',
        ]);
    }

    public function test_penempatan_sdm_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('penempatan_sdm'));

        $expectedColumns = [
            'id_penempatan',
            'id_pks',
            'posisi_pekerjaan',
            'lokasi_proyek',
            'tanggal_mulai',
            'tanggal_selesai',
            'status_penempatan',
        ];

        $this->assertTrue(Schema::hasColumns('penempatan_sdm', $expectedColumns));

        $columns = collect(Schema::getColumns('penempatan_sdm'))->keyBy('name');

        $this->assertFalse($columns['id_pks']['nullable']);
        $this->assertFalse($columns['posisi_pekerjaan']['nullable']);
        $this->assertFalse($columns['lokasi_proyek']['nullable']);
        $this->assertFalse($columns['tanggal_mulai']['nullable']);
        $this->assertTrue($columns['tanggal_selesai']['nullable']);
        $this->assertFalse($columns['status_penempatan']['nullable']);
    }

    public function test_can_create_penempatan_sdm_with_defaults_and_access_relationships(): void
    {
        $pks = $this->createPrerequisitePks();

        $penempatan = PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Operator Lapangan',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-05',
        ]);

        $penempatan->refresh();

        $this->assertNotNull($penempatan->id_penempatan);
        $this->assertSame('direncanakan', $penempatan->status_penempatan);
        $this->assertNull($penempatan->tanggal_selesai);
        $this->assertSame('2026-12-05', $penempatan->tanggal_mulai->toDateString());

        $this->assertInstanceOf(Pks::class, $penempatan->pks);
        $this->assertSame($pks->id_pks, $penempatan->pks->id_pks);

        $this->assertInstanceOf(PenempatanSdm::class, $pks->penempatanSdm);
        $this->assertSame($penempatan->id_penempatan, $pks->penempatanSdm->id_penempatan);
    }

    public function test_penempatan_sdm_supports_all_valid_status_values(): void
    {
        $pks = $this->createPrerequisitePks();

        $penempatan = PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Teknisi',
            'lokasi_proyek' => 'Solo',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2027-01-05',
        ]);

        foreach (['direncanakan', 'berlangsung', 'selesai'] as $status) {
            $penempatan->update(['status_penempatan' => $status]);
            $this->assertSame($status, $penempatan->fresh()->status_penempatan);
        }
    }

    public function test_penempatan_sdm_enforces_one_penempatan_per_pks(): void
    {
        $pks = $this->createPrerequisitePks();

        PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Teknisi',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-05',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Teknisi Cadangan',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-06',
        ]);
    }

    public function test_penempatan_sdm_foreign_key_constraints_prevent_invalid_pks(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        PenempatanSdm::create([
            'id_pks' => 999999,
            'posisi_pekerjaan' => 'Teknisi',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-05',
        ]);
    }

    public function test_penempatan_sdm_foreign_key_restricts_deleting_referenced_pks(): void
    {
        $this->enableForeignKeysIfSqlite();
        $pks = $this->createPrerequisitePks();

        PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Teknisi',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-05',
        ]);

        $this->expectException(QueryException::class);

        DB::table('pks')->where('id_pks', $pks->id_pks)->delete();
    }
}
