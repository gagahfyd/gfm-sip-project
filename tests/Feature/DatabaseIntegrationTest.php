<?php

namespace Tests\Feature;

use App\Models\DetailPengadaan;
use App\Models\DetailPenerimaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenawaranVendor;
use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TenagaKerja;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function test_all_19_erd_tables_exist_after_migrations(): void
    {
        $expectedTables = [
            'pengguna',
            'klien',
            'vendor',
            'tenaga_kerja',
            'transaksi_pengadaan',
            'detail_pengadaan',
            'penawaran_vendor',
            'kontrak',
            'invoice',
            'pembayaran',
            'kuitansi',
            'purchase_order',
            'detail_purchase_order',
            'penerimaan_barang',
            'detail_penerimaan',
            'ketidaksesuaian',
            'tindak_lanjut',
            'pks',
            'penempatan_sdm',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table '{$table}' to exist.");
        }

        $this->assertCount(19, $expectedTables);
    }

    public function test_foreign_key_constraints_are_enforced_across_chains(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        DB::table('transaksi_pengadaan')->insert([
            'id_klien' => 999999,
            'id_pengguna' => 999999,
            'nomor_transaksi' => 'TRX-BAD-FK',
            'created_at' => '2026-12-02 10:00:00',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Invalid FK',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Invalid FK test',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2027-01-01',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);
    }

    public function test_end_to_end_barang_and_jasa_relational_chains(): void
    {
        $this->enableForeignKeysIfSqlite();

        // Master data (insert via DB::table where legacy models omit $timestamps = false)
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Integrasi Klien',
            'alamat' => 'Jl. Integrasi No. 1',
            'nama_kontak' => 'Rudi',
            'nomor_telepon' => '081234567890',
            'email' => 'integrasi@example.test',
        ]);

        $idVendor = DB::table('vendor')->insertGetId([
            'nama_vendor' => 'CV Integrasi Vendor',
            'alamat' => 'Jl. Vendor No. 1',
            'nama_kontak' => 'Sari',
            'nomor_telepon' => '081234567891',
            'email' => 'vendor.int@example.test',
        ]);

        $idTenagaKerja = DB::table('tenaga_kerja')->insertGetId([
            'nama' => 'Agus Setiawan',
            'alamat' => 'Jl. Kerja No. 1',
            'nomor_telepon' => '081234567892',
            'keahlian' => 'Teknisi Listrik',
            'status' => 'tersedia',
        ]);

        $idAdmin = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Integrasi',
            'username' => 'admin_int',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idDirektur = DB::table('pengguna')->insertGetId([
            'nama' => 'Direktur Integrasi',
            'username' => 'direktur_int',
            'password' => bcrypt('password'),
            'role' => 'direktur',
            'status' => true,
        ]);

        $idLapangan = DB::table('pengguna')->insertGetId([
            'nama' => 'Lapangan Integrasi',
            'username' => 'lapangan_int',
            'password' => bcrypt('password'),
            'role' => 'penerima_lapangan',
            'status' => true,
        ]);

        // 1. Barang procurement chain
        $idTransaksiBarang = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-INT-BRG-001',
            'created_at' => '2026-12-01 10:00:00',
            'tanggal_transaksi' => '2026-12-01',
            'nama_proyek' => 'Pengadaan Perangkat Kantor',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan laptop dan printer',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'status_transaksi' => 'berjalan',
            'total_harga_beli' => 10000000.00,
            'total_harga_jual' => 11000000.00,
        ]);

        $idDetailPengadaan = DB::table('detail_pengadaan')->insertGetId([
            'id_transaksi' => $idTransaksiBarang,
            'nama_kebutuhan' => 'Laptop Kerja',
            'spesifikasi' => 'RAM 16GB SSD 512GB',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_beli' => 5000000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 5500000.00,
            'keterangan' => null,
        ]);

        $penawaran = PenawaranVendor::create([
            'id_detail_pengadaan' => $idDetailPengadaan,
            'id_vendor' => $idVendor,
            'tanggal_penawaran' => '2026-12-01',
            'harga_penawaran' => 5000000.00,
            'jumlah_ditawarkan' => 2,
            'status_pemilihan' => 'dipilih',
        ]);

        $kontrak = Kontrak::create([
            'id_transaksi' => $idTransaksiBarang,
            'id_pengguna' => $idDirektur,
            'nomor_kontrak' => 'KTR-INT-001',
            'tanggal_pengajuan' => '2026-12-01',
            'tanggal_persetujuan' => '2026-12-01',
            'tanggal_validasi' => '2026-12-02',
            'status_kontrak' => 'valid',
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'INV-INT-001',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 11000000.00,
            'total_terbayar' => 5500000.00,
            'status_invoice' => 'dibayar_sebagian',
        ]);

        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 5500000.00,
            'metode_pembayaran' => 'transfer_bank',
        ]);

        $kuitansi = Kuitansi::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nomor_kuitansi' => 'KUI-INT-001',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 5500000.00,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $idTransaksiBarang,
            'id_vendor' => $idVendor,
            'id_pengguna' => $idAdmin,
            'nomor_po' => 'PO-INT-001',
            'tanggal_po' => '2026-12-02',
            'status_po' => 'diterima',
        ]);

        $detailPo = DetailPurchaseOrder::create([
            'id_po' => $po->id_po,
            'id_detail_pengadaan' => $idDetailPengadaan,
            'nama_barang' => 'Laptop Kerja',
            'spesifikasi' => 'RAM 16GB SSD 512GB',
            'jumlah_pesan' => 2,
            'satuan' => 'unit',
            'harga_beli' => 5000000.00,
        ]);

        $penerimaan = PenerimaanBarang::create([
            'id_po' => $po->id_po,
            'id_pengguna' => $idLapangan,
            'nomor_surat_jalan' => 'SJ-INT-001',
            'tanggal_terima' => '2026-12-03',
            'status_penerimaan' => 'terdapat_ketidaksesuaian',
        ]);

        $detailPenerimaan = DetailPenerimaan::create([
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'id_detail_po' => $detailPo->id_detail_po,
            'jumlah_diterima' => 1,
            'kondisi_barang' => '1 unit baik, 1 unit layar retak',
            'hasil_pemeriksaan' => 'tidak_sesuai',
        ]);

        $ketidaksesuaian = Ketidaksesuaian::create([
            'id_detail_penerimaan' => $detailPenerimaan->id_detail_penerimaan,
            'id_pengguna' => $idLapangan,
            'jenis_ketidaksesuaian' => 'rusak',
            'jumlah_bermasalah' => 1,
            'deskripsi' => 'Layar retak saat diterima',
            'tanggal_catat' => '2026-12-03',
        ]);

        $tindakLanjut = TindakLanjut::create([
            'id_ketidaksesuaian' => $ketidaksesuaian->id_ketidaksesuaian,
            'id_pengguna' => $idAdmin,
            'jenis_tindak_lanjut' => 'penggantian_barang',
            'tanggal_tindak_lanjut' => '2026-12-04',
            'status' => 'selesai',
        ]);

        // 2. Jasa / SDM chain
        $idTransaksiJasa = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idAdmin,
            'nomor_transaksi' => 'TRX-INT-JSA-001',
            'created_at' => '2026-12-01 10:00:00',
            'tanggal_transaksi' => '2026-12-01',
            'nama_proyek' => 'Jasa Teknisi Listrik',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Penempatan teknisi 1 bulan',
            'persentase_markup' => 15.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
            'status_transaksi' => 'berjalan',
            'total_harga_beli' => 4000000.00,
            'total_harga_jual' => 4600000.00,
        ]);

        $pks = Pks::create([
            'id_transaksi' => $idTransaksiJasa,
            'id_tenaga_kerja' => $idTenagaKerja,
            'nomor_pks' => 'PKS-INT-001',
            'tanggal_pembuatan' => '2026-12-01',
            'tanggal_penandatanganan' => '2026-12-02',
            'status_pks' => 'ditandatangani',
        ]);

        $penempatan = PenempatanSdm::create([
            'id_pks' => $pks->id_pks,
            'posisi_pekerjaan' => 'Teknisi Listrik',
            'lokasi_proyek' => 'Sragen',
            'tanggal_mulai' => '2026-12-05',
            'status_penempatan' => 'berlangsung',
        ]);

        // Assert Eloquent relationship traversals
        $this->assertInstanceOf(DetailPengadaan::class, $penawaran->detailPengadaan);
        $this->assertInstanceOf(Vendor::class, $penawaran->vendor);
        $this->assertInstanceOf(Klien::class, $kontrak->transaksi->klien);
        $this->assertInstanceOf(User::class, $kontrak->pengguna);
        $this->assertSame($kuitansi->id_kuitansi, $kontrak->invoice->pembayaran->first()->kuitansi->id_kuitansi);
        $this->assertSame($tindakLanjut->id_tindak_lanjut, $po->penerimaanBarang->details->first()->ketidaksesuaian->first()->tindakLanjut->first()->id_tindak_lanjut);
        $this->assertInstanceOf(TransaksiPengadaan::class, $pks->transaksi);
        $this->assertInstanceOf(TenagaKerja::class, $pks->tenagaKerja);
        $this->assertSame($penempatan->id_penempatan, $pks->penempatanSdm->id_penempatan);
        $this->assertSame($pks->id_pks, $penempatan->pks->id_pks);
    }
}
