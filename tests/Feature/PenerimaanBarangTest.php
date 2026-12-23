<?php

namespace Tests\Feature;

use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenerimaanBarangTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisitePo(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Penerimaan',
            'alamat' => 'Jl. Penerimaan No. 1',
            'nama_kontak' => 'Gita',
            'nomor_telepon' => '081234567895',
            'email' => 'klien_pb_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin PO',
            'username' => 'admin_pb_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idLapangan = DB::table('pengguna')->insertGetId([
            'nama' => 'Staf Lapangan',
            'username' => 'lapangan_pb_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'penerima_lapangan',
            'status' => true,
        ]);

        $idVendor = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor PB',
            'alamat' => 'Jl. Vendor PB',
            'nama_kontak' => 'Hadi',
            'nomor_telepon' => '081234567896',
            'email' => 'vendor_pb_' . uniqid() . '@example.test',
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-PB-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Penerimaan',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan barang penerimaan',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $idTransaksi,
            'id_vendor' => $idVendor,
            'id_pengguna' => $idAdmin,
            'nomor_po' => 'PO-PB-' . uniqid(),
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        return [
            'po' => $po,
            'id_lapangan' => $idLapangan,
        ];
    }

    public function test_penerimaan_barang_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('penerimaan_barang'));

        $expectedColumns = [
            'id_penerimaan',
            'id_po',
            'id_pengguna',
            'nomor_surat_jalan',
            'tanggal_terima',
            'catatan_pemeriksaan',
            'status_penerimaan',
        ];

        $this->assertTrue(Schema::hasColumns('penerimaan_barang', $expectedColumns));

        $columns = collect(Schema::getColumns('penerimaan_barang'))->keyBy('name');

        $this->assertFalse($columns['id_po']['nullable']);
        $this->assertFalse($columns['id_pengguna']['nullable']);
        $this->assertFalse($columns['nomor_surat_jalan']['nullable']);
        $this->assertFalse($columns['tanggal_terima']['nullable']);
        $this->assertTrue($columns['catatan_pemeriksaan']['nullable']);
        $this->assertFalse($columns['status_penerimaan']['nullable']);
    }

    public function test_can_create_penerimaan_barang_and_access_relationships(): void
    {
        $refs = $this->createPrerequisitePo();

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $refs['po']->id_po,
            'id_pengguna' => $refs['id_lapangan'],
            'nomor_surat_jalan' => 'SJ/2026/001',
            'tanggal_terima' => '2026-12-02',
            'catatan_pemeriksaan' => null,
            'status_penerimaan' => 'sesuai',
        ]);

        $penerimaan->refresh();

        $this->assertNotNull($penerimaan->id_penerimaan);
        $this->assertNull($penerimaan->catatan_pemeriksaan);
        $this->assertSame('2026-12-02', $penerimaan->tanggal_terima->toDateString());
        $this->assertSame('sesuai', $penerimaan->status_penerimaan);

        $this->assertInstanceOf(PurchaseOrder::class, $penerimaan->purchaseOrder);
        $this->assertSame($refs['po']->id_po, $penerimaan->purchaseOrder->id_po);

        $this->assertInstanceOf(User::class, $penerimaan->pengguna);
        $this->assertSame($refs['id_lapangan'], $penerimaan->pengguna->id_pengguna);

        $this->assertInstanceOf(PenerimaanBarang::class, $refs['po']->penerimaanBarang);
        $this->assertSame($penerimaan->id_penerimaan, $refs['po']->penerimaanBarang->id_penerimaan);
    }

    public function test_penerimaan_barang_enforces_one_penerimaan_per_purchase_order(): void
    {
        $refs = $this->createPrerequisitePo();

        PenerimaanBarang::create([
            'id_po' => $refs['po']->id_po,
            'id_pengguna' => $refs['id_lapangan'],
            'nomor_surat_jalan' => 'SJ/2026/002',
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'sesuai',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        PenerimaanBarang::create([
            'id_po' => $refs['po']->id_po,
            'id_pengguna' => $refs['id_lapangan'],
            'nomor_surat_jalan' => 'SJ/2026/003',
            'tanggal_terima' => '2026-12-03',
            'status_penerimaan' => 'terdapat_ketidaksesuaian',
        ]);
    }

    public function test_penerimaan_barang_foreign_key_constraints_prevent_invalid_po(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisitePo();

        $this->expectException(QueryException::class);

        PenerimaanBarang::create([
            'id_po' => 999999,
            'id_pengguna' => $refs['id_lapangan'],
            'nomor_surat_jalan' => 'SJ/2026/INVALID',
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'sesuai',
        ]);
    }

    public function test_penerimaan_barang_foreign_key_restricts_deleting_referenced_po(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisitePo();

        PenerimaanBarang::create([
            'id_po' => $refs['po']->id_po,
            'id_pengguna' => $refs['id_lapangan'],
            'nomor_surat_jalan' => 'SJ/2026/RESTRICT',
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'sesuai',
        ]);

        $this->expectException(QueryException::class);

        DB::table('purchase_order')->where('id_po', $refs['po']->id_po)->delete();
    }
}
