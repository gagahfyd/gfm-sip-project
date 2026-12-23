<?php

namespace Tests\Feature;

use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TindakLanjutTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisiteKetidaksesuaian(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Tindak Lanjut',
            'alamat' => 'Jl. Tindak Lanjut No. 1',
            'nama_kontak' => 'Maya',
            'nomor_telepon' => '081234567801',
            'email' => 'klien_tl_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin TL',
            'username' => 'admin_tl_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idLapangan = DB::table('pengguna')->insertGetId([
            'nama' => 'Lapangan TL',
            'username' => 'lapangan_tl_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'penerima_lapangan',
            'status' => true,
        ]);

        $idVendor = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor TL',
            'alamat' => 'Jl. Vendor TL',
            'nama_kontak' => 'Nando',
            'nomor_telepon' => '081234567802',
            'email' => 'vendor_tl_' . uniqid() . '@example.test',
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-TL-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Tindak Lanjut',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan tindak lanjut',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $idDetailPengadaan = DB::table('detail_pengadaan')->insertGetId([
            'id_transaksi' => $idTransaksi,
            'nama_kebutuhan' => 'Scanner Dokumen',
            'spesifikasi' => 'ADF Duplex',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_beli' => 2500000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 2750000.00,
            'keterangan' => null,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $idTransaksi,
            'id_vendor' => $idVendor,
            'id_pengguna' => $idAdmin,
            'nomor_po' => 'PO-TL-' . uniqid(),
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        $detailPo = DetailPurchaseOrder::create([
            'id_po' => $po->id_po,
            'id_detail_pengadaan' => $idDetailPengadaan,
            'nama_barang' => 'Scanner Dokumen',
            'spesifikasi' => 'ADF Duplex',
            'jumlah_pesan' => 2,
            'satuan' => 'unit',
            'harga_beli' => 2500000.00,
        ]);

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $po->id_po,
            'id_pengguna' => $idLapangan,
            'nomor_surat_jalan' => 'SJ-TL-' . uniqid(),
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'terdapat_ketidaksesuaian',
        ]);

        $detailPenerimaan = DetailPenerimaan::create([
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'id_detail_po' => $detailPo->id_detail_po,
            'jumlah_diterima' => 1,
            'kondisi_barang' => '1 unit rusak, 1 unit baik',
            'hasil_pemeriksaan' => 'tidak_sesuai',
        ]);

        $ketidaksesuaian = Ketidaksesuaian::create([
            'id_detail_penerimaan' => $detailPenerimaan->id_detail_penerimaan,
            'id_pengguna' => $idLapangan,
            'jenis_ketidaksesuaian' => 'rusak',
            'jumlah_bermasalah' => 1,
            'deskripsi' => '1 unit scanner tidak menyala',
            'tanggal_catat' => '2026-12-02',
        ]);

        return [
            'ketidaksesuaian' => $ketidaksesuaian,
            'id_admin' => $idAdmin,
        ];
    }

    public function test_tindak_lanjut_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('tindak_lanjut'));

        $expectedColumns = [
            'id_tindak_lanjut',
            'id_ketidaksesuaian',
            'id_pengguna',
            'jenis_tindak_lanjut',
            'tanggal_tindak_lanjut',
            'hasil_tindak_lanjut',
            'status',
            'keterangan',
        ];

        $this->assertTrue(Schema::hasColumns('tindak_lanjut', $expectedColumns));

        $columns = collect(Schema::getColumns('tindak_lanjut'))->keyBy('name');

        $this->assertFalse($columns['id_ketidaksesuaian']['nullable']);
        $this->assertFalse($columns['id_pengguna']['nullable']);
        $this->assertFalse($columns['jenis_tindak_lanjut']['nullable']);
        $this->assertFalse($columns['tanggal_tindak_lanjut']['nullable']);
        $this->assertTrue($columns['hasil_tindak_lanjut']['nullable']);
        $this->assertFalse($columns['status']['nullable']);
        $this->assertTrue($columns['keterangan']['nullable']);
    }

    public function test_can_create_tindak_lanjut_with_defaults_and_access_relationships(): void
    {
        $refs = $this->createPrerequisiteKetidaksesuaian();

        $tindakLanjut = TindakLanjut::create([
            'id_ketidaksesuaian' => $refs['ketidaksesuaian']->id_ketidaksesuaian,
            'id_pengguna' => $refs['id_admin'],
            'jenis_tindak_lanjut' => 'penggantian_barang',
            'tanggal_tindak_lanjut' => '2026-12-03',
        ]);

        $tindakLanjut->refresh();

        $this->assertNotNull($tindakLanjut->id_tindak_lanjut);
        $this->assertSame('dalam_proses', $tindakLanjut->status);
        $this->assertNull($tindakLanjut->hasil_tindak_lanjut);
        $this->assertNull($tindakLanjut->keterangan);
        $this->assertSame('2026-12-03', $tindakLanjut->tanggal_tindak_lanjut->toDateString());

        $this->assertInstanceOf(Ketidaksesuaian::class, $tindakLanjut->ketidaksesuaian);
        $this->assertSame($refs['ketidaksesuaian']->id_ketidaksesuaian, $tindakLanjut->ketidaksesuaian->id_ketidaksesuaian);

        $this->assertInstanceOf(User::class, $tindakLanjut->pengguna);
        $this->assertSame($refs['id_admin'], $tindakLanjut->pengguna->id_pengguna);

        $this->assertTrue($refs['ketidaksesuaian']->tindakLanjut->contains($tindakLanjut));
    }

    public function test_ketidaksesuaian_can_have_multiple_tindak_lanjut_and_valid_enums(): void
    {
        $refs = $this->createPrerequisiteKetidaksesuaian();

        $tl1 = TindakLanjut::create([
            'id_ketidaksesuaian' => $refs['ketidaksesuaian']->id_ketidaksesuaian,
            'id_pengguna' => $refs['id_admin'],
            'jenis_tindak_lanjut' => 'retur',
            'tanggal_tindak_lanjut' => '2026-12-03',
            'hasil_tindak_lanjut' => 'Unit rusak dikembalikan ke vendor',
            'status' => 'dalam_proses',
            'keterangan' => 'Tahap retur',
        ]);

        $tl2 = TindakLanjut::create([
            'id_ketidaksesuaian' => $refs['ketidaksesuaian']->id_ketidaksesuaian,
            'id_pengguna' => $refs['id_admin'],
            'jenis_tindak_lanjut' => 'penggantian_barang',
            'tanggal_tindak_lanjut' => '2026-12-05',
            'hasil_tindak_lanjut' => 'Vendor mengirim unit pengganti',
            'status' => 'selesai',
            'keterangan' => 'Selesai diganti',
        ]);

        $this->assertCount(2, $refs['ketidaksesuaian']->tindakLanjut);
        $this->assertSame('retur', $tl1->jenis_tindak_lanjut);
        $this->assertSame('selesai', $tl2->status);
    }

    public function test_tindak_lanjut_foreign_key_constraints_prevent_invalid_ketidaksesuaian(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteKetidaksesuaian();

        $this->expectException(QueryException::class);

        TindakLanjut::create([
            'id_ketidaksesuaian' => 999999,
            'id_pengguna' => $refs['id_admin'],
            'jenis_tindak_lanjut' => 'retur',
            'tanggal_tindak_lanjut' => '2026-12-03',
        ]);
    }

    public function test_tindak_lanjut_foreign_key_restricts_deleting_referenced_ketidaksesuaian(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteKetidaksesuaian();

        TindakLanjut::create([
            'id_ketidaksesuaian' => $refs['ketidaksesuaian']->id_ketidaksesuaian,
            'id_pengguna' => $refs['id_admin'],
            'jenis_tindak_lanjut' => 'retur',
            'tanggal_tindak_lanjut' => '2026-12-03',
        ]);

        $this->expectException(QueryException::class);

        DB::table('ketidaksesuaian')
            ->where('id_ketidaksesuaian', $refs['ketidaksesuaian']->id_ketidaksesuaian)
            ->delete();
    }
}
