<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KuitansiTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisitePembayaran(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Kuitansi',
            'alamat' => 'Jl. Kuitansi No. 1',
            'nama_kontak' => 'Fajar',
            'nomor_telepon' => '081234567894',
            'email' => 'klien_kui_' . uniqid() . '@example.test',
        ]);

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Kuitansi',
            'username' => 'admin_kui_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idPengguna,
            'nomor_transaksi' => 'TRX-KUI-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Kuitansi',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan kuitansi',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $kontrak = Kontrak::create([
            'id_transaksi' => $idTransaksi,
            'nomor_kontrak' => 'KTR-KUI-' . uniqid(),
            'status_kontrak' => 'valid',
        ]);

        $invoice = Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'INV-KUI-' . uniqid(),
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $pembayaran1 = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
            'metode_pembayaran' => 'transfer_bank',
        ]);

        $pembayaran2 = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-03',
            'jumlah_pembayaran' => 600000.00,
            'metode_pembayaran' => 'tunai',
        ]);

        return [
            'pembayaran_1' => $pembayaran1,
            'pembayaran_2' => $pembayaran2,
        ];
    }

    public function test_kuitansi_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('kuitansi'));

        $expectedColumns = [
            'id_kuitansi',
            'id_pembayaran',
            'nomor_kuitansi',
            'tanggal_terbit',
            'jumlah_pembayaran',
            'file_kuitansi',
        ];

        $this->assertTrue(Schema::hasColumns('kuitansi', $expectedColumns));

        $columns = collect(Schema::getColumns('kuitansi'))->keyBy('name');

        $this->assertFalse($columns['id_pembayaran']['nullable']);
        $this->assertFalse($columns['nomor_kuitansi']['nullable']);
        $this->assertFalse($columns['tanggal_terbit']['nullable']);
        $this->assertFalse($columns['jumlah_pembayaran']['nullable']);
        $this->assertTrue($columns['file_kuitansi']['nullable']);
    }

    public function test_can_create_kuitansi_and_access_eloquent_relationships(): void
    {
        $refs = $this->createPrerequisitePembayaran();

        $kuitansi = Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_1']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/001',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
        ]);

        $kuitansi->refresh();

        $this->assertNotNull($kuitansi->id_kuitansi);
        $this->assertNull($kuitansi->file_kuitansi);
        $this->assertSame('500000.00', $kuitansi->jumlah_pembayaran);
        $this->assertSame('2026-12-02', $kuitansi->tanggal_terbit->toDateString());

        $this->assertInstanceOf(Pembayaran::class, $kuitansi->pembayaran);
        $this->assertSame($refs['pembayaran_1']->id_pembayaran, $kuitansi->pembayaran->id_pembayaran);

        $this->assertInstanceOf(Kuitansi::class, $refs['pembayaran_1']->kuitansi);
        $this->assertSame($kuitansi->id_kuitansi, $refs['pembayaran_1']->kuitansi->id_kuitansi);
    }

    public function test_kuitansi_enforces_one_kuitansi_per_pembayaran(): void
    {
        $refs = $this->createPrerequisitePembayaran();

        Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_1']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/002',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_1']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/003',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
        ]);
    }

    public function test_kuitansi_enforces_unique_nomor_kuitansi(): void
    {
        $refs = $this->createPrerequisitePembayaran();

        Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_1']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/DUP',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_2']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/DUP',
            'tanggal_terbit' => '2026-12-03',
            'jumlah_pembayaran' => 600000.00,
        ]);
    }

    public function test_kuitansi_foreign_key_constraints_prevent_invalid_pembayaran(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        Kuitansi::create([
            'id_pembayaran' => 999999,
            'nomor_kuitansi' => 'KUI/2026/INVALID',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 100000.00,
        ]);
    }

    public function test_kuitansi_foreign_key_restricts_deleting_referenced_pembayaran(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisitePembayaran();

        Kuitansi::create([
            'id_pembayaran' => $refs['pembayaran_1']->id_pembayaran,
            'nomor_kuitansi' => 'KUI/2026/RESTRICT',
            'tanggal_terbit' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
        ]);

        $this->expectException(QueryException::class);

        DB::table('pembayaran')->where('id_pembayaran', $refs['pembayaran_1']->id_pembayaran)->delete();
    }
}
