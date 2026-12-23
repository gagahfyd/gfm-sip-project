<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Kontrak;
use App\Models\Pembayaran;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisiteInvoice(): Invoice
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Pembayaran',
            'alamat' => 'Jl. Pembayaran No. 1',
            'nama_kontak' => 'Eko',
            'nomor_telepon' => '081234567893',
            'email' => 'klien_pay_' . uniqid() . '@example.test',
        ]);

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Pembayaran',
            'username' => 'admin_pay_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idPengguna,
            'nomor_transaksi' => 'TRX-PAY-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Pembayaran',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan pembayaran',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $kontrak = Kontrak::create([
            'id_transaksi' => $idTransaksi,
            'nomor_kontrak' => 'KTR-PAY-' . uniqid(),
            'status_kontrak' => 'valid',
        ]);

        return Invoice::create([
            'id_kontrak' => $kontrak->id_kontrak,
            'nomor_invoice' => 'INV-PAY-' . uniqid(),
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);
    }

    public function test_pembayaran_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('pembayaran'));

        $expectedColumns = [
            'id_pembayaran',
            'id_invoice',
            'tanggal_pembayaran',
            'jumlah_pembayaran',
            'metode_pembayaran',
            'keterangan',
            'file_bukti_pembayaran',
        ];

        $this->assertTrue(Schema::hasColumns('pembayaran', $expectedColumns));

        $columns = collect(Schema::getColumns('pembayaran'))->keyBy('name');

        $this->assertFalse($columns['id_invoice']['nullable']);
        $this->assertFalse($columns['tanggal_pembayaran']['nullable']);
        $this->assertFalse($columns['jumlah_pembayaran']['nullable']);
        $this->assertFalse($columns['metode_pembayaran']['nullable']);
        $this->assertTrue($columns['keterangan']['nullable']);
        $this->assertTrue($columns['file_bukti_pembayaran']['nullable']);
    }

    public function test_can_create_multiple_pembayaran_for_one_invoice(): void
    {
        $invoice = $this->createPrerequisiteInvoice();

        $dp = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
            'metode_pembayaran' => 'transfer_bank',
            'keterangan' => 'DP tahap 1',
        ]);

        $pelunasan = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-05',
            'jumlah_pembayaran' => 600000.00,
            'metode_pembayaran' => 'cash',
            'keterangan' => null,
        ]);

        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertSame('500000.00', $dp->jumlah_pembayaran);
        $this->assertNull($pelunasan->keterangan);
        $this->assertCount(2, $invoice->pembayaran);
    }

    public function test_pembayaran_belongs_to_invoice(): void
    {
        $invoice = $this->createPrerequisiteInvoice();

        $pembayaran = Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 500000.00,
            'metode_pembayaran' => 'transfer_bank',
        ]);

        $this->assertInstanceOf(Invoice::class, $pembayaran->invoice);
        $this->assertSame($invoice->id_invoice, $pembayaran->invoice->id_invoice);
        $this->assertSame('2026-12-02', $pembayaran->tanggal_pembayaran->toDateString());
    }

    public function test_pembayaran_foreign_key_constraints_prevent_invalid_invoice(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        Pembayaran::create([
            'id_invoice' => 999999,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 100000.00,
            'metode_pembayaran' => 'cash',
        ]);
    }

    public function test_pembayaran_foreign_key_restricts_deleting_referenced_invoice(): void
    {
        $this->enableForeignKeysIfSqlite();
        $invoice = $this->createPrerequisiteInvoice();

        Pembayaran::create([
            'id_invoice' => $invoice->id_invoice,
            'tanggal_pembayaran' => '2026-12-02',
            'jumlah_pembayaran' => 100000.00,
            'metode_pembayaran' => 'cash',
        ]);

        $this->expectException(QueryException::class);

        DB::table('invoice')->where('id_invoice', $invoice->id_invoice)->delete();
    }
}
