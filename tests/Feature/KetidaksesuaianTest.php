<?php

namespace Tests\Feature;

use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KetidaksesuaianTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisiteDetailPenerimaan(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Ketidaksesuaian',
            'alamat' => 'Jl. Ketidaksesuaian No. 1',
            'nama_kontak' => 'Kiki',
            'nomor_telepon' => '081234567899',
            'email' => 'klien_kts_' . uniqid() . '@example.test',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin KTS',
            'username' => 'admin_kts_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idLapangan = DB::table('pengguna')->insertGetId([
            'nama' => 'Lapangan KTS',
            'username' => 'lapangan_kts_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'penerima_lapangan',
            'status' => true,
        ]);

        $idVendor = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Vendor KTS',
            'alamat' => 'Jl. Vendor KTS',
            'nama_kontak' => 'Lina',
            'nomor_telepon' => '081234567800',
            'email' => 'vendor_kts_' . uniqid() . '@example.test',
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-KTS-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Ketidaksesuaian',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan ketidaksesuaian',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $idDetailPengadaan = DB::table('detail_pengadaan')->insertGetId([
            'id_transaksi' => $idTransaksi,
            'nama_kebutuhan' => 'Printer Laser',
            'spesifikasi' => 'Monochrome',
            'jumlah' => 4,
            'satuan' => 'unit',
            'harga_beli' => 2000000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 2200000.00,
            'keterangan' => null,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $idTransaksi,
            'id_vendor' => $idVendor,
            'id_pengguna' => $idAdmin,
            'nomor_po' => 'PO-KTS-' . uniqid(),
            'tanggal_po' => '2026-12-01',
            'status_po' => 'diterbitkan',
        ]);

        $detailPo = DetailPurchaseOrder::create([
            'id_po' => $po->id_po,
            'id_detail_pengadaan' => $idDetailPengadaan,
            'nama_barang' => 'Printer Laser',
            'spesifikasi' => 'Monochrome',
            'jumlah_pesan' => 4,
            'satuan' => 'unit',
            'harga_beli' => 2000000.00,
        ]);

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $po->id_po,
            'id_pengguna' => $idLapangan,
            'nomor_surat_jalan' => 'SJ-KTS-' . uniqid(),
            'tanggal_terima' => '2026-12-02',
            'status_penerimaan' => 'terdapat_ketidaksesuaian',
        ]);

        $detailPenerimaan = DetailPenerimaan::create([
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'id_detail_po' => $detailPo->id_detail_po,
            'jumlah_diterima' => 3,
            'kondisi_barang' => '1 unit rusak kemasan & 1 unit kurang',
            'hasil_pemeriksaan' => 'tidak_sesuai',
        ]);

        return [
            'detail_penerimaan' => $detailPenerimaan,
            'id_lapangan' => $idLapangan,
        ];
    }

    public function test_ketidaksesuaian_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('ketidaksesuaian'));

        $expectedColumns = [
            'id_ketidaksesuaian',
            'id_detail_penerimaan',
            'id_pengguna',
            'jenis_ketidaksesuaian',
            'jumlah_bermasalah',
            'deskripsi',
            'tanggal_catat',
            'status',
        ];

        $this->assertTrue(Schema::hasColumns('ketidaksesuaian', $expectedColumns));

        $columns = collect(Schema::getColumns('ketidaksesuaian'))->keyBy('name');

        $this->assertFalse($columns['id_detail_penerimaan']['nullable']);
        $this->assertFalse($columns['id_pengguna']['nullable']);
        $this->assertFalse($columns['jenis_ketidaksesuaian']['nullable']);
        $this->assertFalse($columns['jumlah_bermasalah']['nullable']);
        $this->assertFalse($columns['deskripsi']['nullable']);
        $this->assertFalse($columns['tanggal_catat']['nullable']);
        $this->assertFalse($columns['status']['nullable']);
    }

    public function test_can_create_ketidaksesuaian_with_default_status_and_access_relationships(): void
    {
        $refs = $this->createPrerequisiteDetailPenerimaan();

        $ketidaksesuaian = Ketidaksesuaian::create([
            'id_detail_penerimaan' => $refs['detail_penerimaan']->id_detail_penerimaan,
            'id_pengguna' => $refs['id_lapangan'],
            'jenis_ketidaksesuaian' => 'kurang_jumlah',
            'jumlah_bermasalah' => 1,
            'deskripsi' => 'Jumlah diterima 3 dari 4 unit yang dipesan.',
            'tanggal_catat' => '2026-12-02',
        ]);

        $ketidaksesuaian->refresh();

        $this->assertNotNull($ketidaksesuaian->id_ketidaksesuaian);
        $this->assertSame('belum_ditindaklanjuti', $ketidaksesuaian->status);
        $this->assertSame(1, $ketidaksesuaian->jumlah_bermasalah);
        $this->assertSame('2026-12-02', $ketidaksesuaian->tanggal_catat->toDateString());

        $this->assertInstanceOf(DetailPenerimaan::class, $ketidaksesuaian->detailPenerimaan);
        $this->assertSame($refs['detail_penerimaan']->id_detail_penerimaan, $ketidaksesuaian->detailPenerimaan->id_detail_penerimaan);

        $this->assertInstanceOf(User::class, $ketidaksesuaian->pengguna);
        $this->assertSame($refs['id_lapangan'], $ketidaksesuaian->pengguna->id_pengguna);

        $this->assertTrue($refs['detail_penerimaan']->ketidaksesuaian->contains($ketidaksesuaian));
    }

    public function test_ketidaksesuaian_supports_all_valid_enum_values(): void
    {
        $refs = $this->createPrerequisiteDetailPenerimaan();

        foreach (['rusak', 'kurang_jumlah', 'tidak_sesuai_spesifikasi', 'lainnya'] as $jenis) {
            $record = Ketidaksesuaian::create([
                'id_detail_penerimaan' => $refs['detail_penerimaan']->id_detail_penerimaan,
                'id_pengguna' => $refs['id_lapangan'],
                'jenis_ketidaksesuaian' => $jenis,
                'jumlah_bermasalah' => 1,
                'deskripsi' => 'Uji jenis ' . $jenis,
                'tanggal_catat' => '2026-12-02',
            ]);

            $this->assertSame($jenis, $record->fresh()->jenis_ketidaksesuaian);
        }

        $record = Ketidaksesuaian::first();
        foreach (['belum_ditindaklanjuti', 'dalam_proses', 'selesai'] as $status) {
            $record->update(['status' => $status]);
            $this->assertSame($status, $record->fresh()->status);
        }
    }

    public function test_ketidaksesuaian_foreign_key_constraints_prevent_invalid_detail_penerimaan(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteDetailPenerimaan();

        $this->expectException(QueryException::class);

        Ketidaksesuaian::create([
            'id_detail_penerimaan' => 999999,
            'id_pengguna' => $refs['id_lapangan'],
            'jenis_ketidaksesuaian' => 'rusak',
            'jumlah_bermasalah' => 1,
            'deskripsi' => 'Invalid FK',
            'tanggal_catat' => '2026-12-02',
        ]);
    }

    public function test_ketidaksesuaian_foreign_key_restricts_deleting_referenced_detail_penerimaan(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteDetailPenerimaan();

        Ketidaksesuaian::create([
            'id_detail_penerimaan' => $refs['detail_penerimaan']->id_detail_penerimaan,
            'id_pengguna' => $refs['id_lapangan'],
            'jenis_ketidaksesuaian' => 'rusak',
            'jumlah_bermasalah' => 1,
            'deskripsi' => 'Restrict delete',
            'tanggal_catat' => '2026-12-02',
        ]);

        $this->expectException(QueryException::class);

        DB::table('detail_penerimaan')
            ->where('id_detail_penerimaan', $refs['detail_penerimaan']->id_detail_penerimaan)
            ->delete();
    }
}
