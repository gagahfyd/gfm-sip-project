<?php

namespace Tests\Feature;

use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DetailPenerimaanTest extends TestCase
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
            'nama_perusahaan' => 'PT Klien Detail PB',
            'alamat' => 'Jl. Detail PB No. 1',
            'nama_kontak' => 'Indra',
            'nomor_telepon' => '081234567897',
            'email' => 'klien_dpb_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin DPB',
            'username' => 'admin_dpb_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idLapangan = DB::table('pengguna')->insertGetId([
            'nama' => 'Lapangan DPB',
            'username' => 'lapangan_dpb_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'penerima_lapangan',
            'status' => true,
        ]);

        $idVendor = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor DPB',
            'alamat' => 'Jl. Vendor DPB',
            'nama_kontak' => 'Joko',
            'nomor_telepon' => '081234567898',
            'email' => 'vendor_dpb_' . uniqid() . '@example.test',
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-DPB-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Detail PB',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan detail penerimaan',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $idDetailPengadaan = DB::table('detail_pengadaan')->insertGetId([
            'id_transaksi' => $idTransaksi,
            'nama_kebutuhan' => 'Monitor 24 Inch',
            'spesifikasi' => 'IPS Full HD',
            'jumlah' => 5,
            'satuan' => 'unit',
            'harga_beli' => 1500000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 1650000.00,
            'keterangan' => null,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $idTransaksi,
            'id_vendor' => $idVendor,
            'id_pengguna' => $idAdmin,
            'nomor_po' => 'PO-DPB-' . uniqid(),
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        $detailPo = DetailPurchaseOrder::create([
            'id_po' => $po->id_po,
            'id_detail_pengadaan' => $idDetailPengadaan,
            'nama_barang' => 'Monitor 24 Inch',
            'spesifikasi' => 'IPS Full HD',
            'jumlah_pesan' => 5,
            'satuan' => 'unit',
            'harga_beli' => 1500000.00,
        ]);

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $po->id_po,
            'id_pengguna' => $idLapangan,
            'nomor_surat_jalan' => 'SJ-DPB-' . uniqid(),
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'sesuai',
        ]);

        return [
            'penerimaan' => $penerimaan,
            'detail_po' => $detailPo,
        ];
    }

    public function test_detail_penerimaan_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('detail_penerimaan'));

        $expectedColumns = [
            'id_detail_penerimaan',
            'id_penerimaan',
            'id_detail_po',
            'jumlah_diterima',
            'kondisi_barang',
            'hasil_pemeriksaan',
            'catatan',
        ];

        $this->assertTrue(Schema::hasColumns('detail_penerimaan', $expectedColumns));

        $columns = collect(Schema::getColumns('detail_penerimaan'))->keyBy('name');

        $this->assertFalse($columns['id_penerimaan']['nullable']);
        $this->assertFalse($columns['id_detail_po']['nullable']);
        $this->assertFalse($columns['jumlah_diterima']['nullable']);
        $this->assertFalse($columns['kondisi_barang']['nullable']);
        $this->assertFalse($columns['hasil_pemeriksaan']['nullable']);
        $this->assertTrue($columns['catatan']['nullable']);
    }

    public function test_can_create_detail_penerimaan_and_access_relationships(): void
    {
        $refs = $this->createPrerequisiteRecords();

        $detailPenerimaan = DetailPenerimaan::create([
            'id_penerimaan' => $refs['penerimaan']->id_penerimaan,
            'id_detail_po' => $refs['detail_po']->id_detail_po,
            'jumlah_diterima' => 5,
            'kondisi_barang' => 'Baik dan tersegel',
            'hasil_pemeriksaan' => 'sesuai',
            'catatan' => null,
        ]);

        $detailPenerimaan->refresh();

        $this->assertNotNull($detailPenerimaan->id_detail_penerimaan);
        $this->assertSame(5, $detailPenerimaan->jumlah_diterima);
        $this->assertNull($detailPenerimaan->catatan);

        $this->assertInstanceOf(PenerimaanBarang::class, $detailPenerimaan->penerimaanBarang);
        $this->assertSame($refs['penerimaan']->id_penerimaan, $detailPenerimaan->penerimaanBarang->id_penerimaan);

        $this->assertInstanceOf(DetailPurchaseOrder::class, $detailPenerimaan->detailPurchaseOrder);
        $this->assertSame($refs['detail_po']->id_detail_po, $detailPenerimaan->detailPurchaseOrder->id_detail_po);

        $this->assertTrue($refs['penerimaan']->details->contains($detailPenerimaan));
        $this->assertInstanceOf(DetailPenerimaan::class, $refs['detail_po']->detailPenerimaan);
    }

    public function test_detail_penerimaan_enforces_unique_id_detail_po(): void
    {
        $refs = $this->createPrerequisiteRecords();

        DetailPenerimaan::create([
            'id_penerimaan' => $refs['penerimaan']->id_penerimaan,
            'id_detail_po' => $refs['detail_po']->id_detail_po,
            'jumlah_diterima' => 5,
            'kondisi_barang' => 'Baik',
            'hasil_pemeriksaan' => 'sesuai',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        DetailPenerimaan::create([
            'id_penerimaan' => $refs['penerimaan']->id_penerimaan,
            'id_detail_po' => $refs['detail_po']->id_detail_po,
            'jumlah_diterima' => 4,
            'kondisi_barang' => 'Rusak 1',
            'hasil_pemeriksaan' => 'tidak_sesuai',
        ]);
    }

    public function test_detail_penerimaan_foreign_key_constraints_prevent_invalid_references(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        $this->expectException(QueryException::class);

        DetailPenerimaan::create([
            'id_penerimaan' => 999999,
            'id_detail_po' => $refs['detail_po']->id_detail_po,
            'jumlah_diterima' => 5,
            'kondisi_barang' => 'Baik',
            'hasil_pemeriksaan' => 'sesuai',
        ]);
    }

    public function test_detail_penerimaan_foreign_key_restricts_deleting_referenced_penerimaan(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteRecords();

        DetailPenerimaan::create([
            'id_penerimaan' => $refs['penerimaan']->id_penerimaan,
            'id_detail_po' => $refs['detail_po']->id_detail_po,
            'jumlah_diterima' => 5,
            'kondisi_barang' => 'Baik',
            'hasil_pemeriksaan' => 'sesuai',
        ]);

        $this->expectException(QueryException::class);

        DB::table('penerimaan_barang')->where('id_penerimaan', $refs['penerimaan']->id_penerimaan)->delete();
    }
}
