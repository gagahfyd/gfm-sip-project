<?php

namespace Tests\Feature;

use App\Models\DetailPengadaan;
use App\Models\PenawaranVendor;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenawaranVendorTest extends TestCase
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
            'nama_perusahaan' => 'PT Klien Uji',
            'alamat' => 'Jl. Raya Sragen No. 1',
            'nama_kontak' => 'Budi',
            'nomor_telepon' => '081234567890',
            'email' => 'klien@example.test',
        ]);

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Uji',
            'username' => 'admin_uji_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idPengguna,
            'nomor_transaksi' => 'TRX-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Uji Penawaran',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan barang uji',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $idDetailPengadaan = DB::table('detail_pengadaan')->insertGetId([
            'id_transaksi' => $idTransaksi,
            'nama_kebutuhan' => 'Kertas A4',
            'spesifikasi' => '80 gsm',
            'jumlah' => 50,
            'satuan' => 'rim',
            'harga_beli' => 45000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 49500.00,
            'keterangan' => null,
        ]);

        $idVendor1 = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor Satu',
            'alamat' => 'Jl. Vendor 1',
            'nama_kontak' => 'Andi',
            'nomor_telepon' => '081111111111',
            'email' => 'vendor1_' . uniqid() . '@example.test',
        ]);

        $idVendor2 = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor Dua',
            'alamat' => 'Jl. Vendor 2',
            'nama_kontak' => 'Siti',
            'nomor_telepon' => '082222222222',
            'email' => 'vendor2_' . uniqid() . '@example.test',
        ]);

        return [
            'id_detail_pengadaan' => $idDetailPengadaan,
            'id_vendor_1' => $idVendor1,
            'id_vendor_2' => $idVendor2,
        ];
    }

    public function test_penawaran_vendor_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('penawaran_vendor'));

        $expectedColumns = [
            'id_penawaran',
            'id_detail_pengadaan',
            'id_vendor',
            'tanggal_penawaran',
            'harga_penawaran',
            'jumlah_ditawarkan',
            'estimasi_pengiriman',
            'keterangan',
            'status_pemilihan',
        ];

        $this->assertTrue(Schema::hasColumns('penawaran_vendor', $expectedColumns));

        $columns = collect(Schema::getColumns('penawaran_vendor'))->keyBy('name');

        $this->assertFalse($columns['id_detail_pengadaan']['nullable']);
        $this->assertFalse($columns['id_vendor']['nullable']);
        $this->assertFalse($columns['tanggal_penawaran']['nullable']);
        $this->assertFalse($columns['harga_penawaran']['nullable']);
        $this->assertFalse($columns['jumlah_ditawarkan']['nullable']);
        $this->assertTrue($columns['estimasi_pengiriman']['nullable']);
        $this->assertTrue($columns['keterangan']['nullable']);
        $this->assertFalse($columns['status_pemilihan']['nullable']);
    }

    public function test_can_create_penawaran_vendor_with_defaults_and_nullable_fields(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $penawaran = PenawaranVendor::create([
            'id_detail_pengadaan' => $refs['id_detail_pengadaan'],
            'id_vendor' => $refs['id_vendor_1'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 42500.50,
            'jumlah_ditawarkan' => 50,
        ]);

        $penawaran->refresh();

        $this->assertNotNull($penawaran->id_penawaran);
        $this->assertSame('tidak_dipilih', $penawaran->status_pemilihan);
        $this->assertNull($penawaran->estimasi_pengiriman);
        $this->assertNull($penawaran->keterangan);
        $this->assertSame('42500.50', $penawaran->harga_penawaran);
        $this->assertSame(50, $penawaran->jumlah_ditawarkan);
        $this->assertSame('2026-11-30', $penawaran->tanggal_penawaran->toDateString());
    }

    public function test_can_create_multiple_penawaran_vendor_for_same_detail_pengadaan(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $offer1 = PenawaranVendor::create([
            'id_detail_pengadaan' => $refs['id_detail_pengadaan'],
            'id_vendor' => $refs['id_vendor_1'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 42000.00,
            'jumlah_ditawarkan' => 50,
            'estimasi_pengiriman' => '3 hari kerja',
            'keterangan' => 'Penawaran terpilih',
            'status_pemilihan' => 'dipilih',
        ]);

        $offer2 = PenawaranVendor::create([
            'id_detail_pengadaan' => $refs['id_detail_pengadaan'],
            'id_vendor' => $refs['id_vendor_2'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 44000.00,
            'jumlah_ditawarkan' => 50,
            'status_pemilihan' => 'tidak_dipilih',
        ]);

        $this->assertDatabaseCount('penawaran_vendor', 2);
        $this->assertSame('dipilih', $offer1->status_pemilihan);
        $this->assertSame('tidak_dipilih', $offer2->status_pemilihan);
    }

    public function test_penawaran_vendor_relationships_return_expected_models(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $penawaran = PenawaranVendor::create([
            'id_detail_pengadaan' => $refs['id_detail_pengadaan'],
            'id_vendor' => $refs['id_vendor_1'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 43000.00,
            'jumlah_ditawarkan' => 50,
        ]);

        $this->assertInstanceOf(DetailPengadaan::class, $penawaran->detailPengadaan);
        $this->assertSame($refs['id_detail_pengadaan'], $penawaran->detailPengadaan->id_detail_pengadaan);

        $this->assertInstanceOf(Vendor::class, $penawaran->vendor);
        $this->assertSame($refs['id_vendor_1'], $penawaran->vendor->id_vendor);
    }

    public function test_penawaran_vendor_foreign_key_constraints_prevent_invalid_references(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        $this->expectException(QueryException::class);

        PenawaranVendor::create([
            'id_detail_pengadaan' => 999999,
            'id_vendor' => $refs['id_vendor_1'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 43000.00,
            'jumlah_ditawarkan' => 50,
        ]);
    }

    public function test_penawaran_vendor_foreign_key_restricts_deleting_referenced_vendor(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        PenawaranVendor::create([
            'id_detail_pengadaan' => $refs['id_detail_pengadaan'],
            'id_vendor' => $refs['id_vendor_1'],
            'tanggal_penawaran' => '2026-11-30',
            'harga_penawaran' => 43000.00,
            'jumlah_ditawarkan' => 50,
        ]);

        $this->expectException(QueryException::class);

        DB::table('vendor')->where('id_vendor', $refs['id_vendor_1'])->delete();
    }
}
