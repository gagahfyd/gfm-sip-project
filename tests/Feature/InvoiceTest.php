<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Kontrak;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function enableForeignKeysIfSqlite(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function createPrerequisiteKontrak(): array
    {
        $idKlien = DB::table('klien')->insertGetId([
            'nama_perusahaan' => 'PT Klien Invoice',
            'alamat' => 'Jl. Invoice No. 1',
            'nama_kontak' => 'Dina',
            'nomor_telepon' => '081234567892',
            'email' => 'klien_inv_' . uniqid() . '@example.test',
        ]);

        $idPengguna = DB::table('pengguna')->insertGetId([
            'nama' => 'Admin Invoice',
            'username' => 'admin_inv_' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        $idTransaksi1 = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idPengguna,
            'nomor_transaksi' => 'TRX-INV-1-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Invoice 1',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Pengadaan 1',
            'persentase_markup' => 10.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);

        $idTransaksi2 = DB::table('transaksi_pengadaan')->insertGetId([
            'id_klien' => $idKlien,
            'id_pengguna' => $idPengguna,
            'nomor_transaksi' => 'TRX-INV-2-' . uniqid(),
            'created_at' => '2026-11-30 10:00:00',
            'tanggal_transaksi' => '2026-11-30',
            'nama_proyek' => 'Proyek Invoice 2',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Pengadaan 2',
            'persentase_markup' => 15.00,
            'skema_pembayaran' => 'lunas',
            'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
            'status_transaksi' => 'draft',
            'total_harga_beli' => 2000000.00,
            'total_harga_jual' => 2300000.00,
        ]);

        $kontrak1 = Kontrak::create([
            'id_transaksi' => $idTransaksi1,
            'nomor_kontrak' => 'KTR-INV-1-' . uniqid(),
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        $kontrak2 = Kontrak::create([
            'id_transaksi' => $idTransaksi2,
            'nomor_kontrak' => 'KTR-INV-2-' . uniqid(),
            'status_kontrak' => 'valid',
            'tanggal_validasi' => '2026-12-01',
        ]);

        return [
            'kontrak_1' => $kontrak1,
            'kontrak_2' => $kontrak2,
        ];
    }

    public function test_invoice_table_has_expected_columns_and_nullability(): void
    {
        $this->assertTrue(Schema::hasTable('invoice'));

        $expectedColumns = [
            'id_invoice',
            'id_kontrak',
            'nomor_invoice',
            'tanggal_terbit',
            'total_tagihan',
            'total_terbayar',
            'status_invoice',
        ];

        $this->assertTrue(Schema::hasColumns('invoice', $expectedColumns));
        $this->assertFalse(Schema::hasColumn('invoice', 'tanggal_jatuh_tempo'));

        $columns = collect(Schema::getColumns('invoice'))->keyBy('name');

        $this->assertFalse($columns['id_kontrak']['nullable']);
        $this->assertFalse($columns['nomor_invoice']['nullable']);
        $this->assertFalse($columns['tanggal_terbit']['nullable']);
        $this->assertFalse($columns['total_tagihan']['nullable']);
        $this->assertFalse($columns['total_terbayar']['nullable']);
        $this->assertFalse($columns['status_invoice']['nullable']);
    }

    public function test_can_create_invoice_with_defaults_and_nullable_fields(): void
    {
        $refs = $this->createPrerequisiteKontrak();

        $invoice = Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/001',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $invoice->refresh();

        $this->assertNotNull($invoice->id_invoice);
        $this->assertSame('0.00', $invoice->total_terbayar);
        $this->assertSame('belum_dibayar', $invoice->status_invoice);
        $this->assertSame('1100000.00', $invoice->total_tagihan);
        $this->assertSame('2026-12-02', $invoice->tanggal_terbit->toDateString());
    }

    public function test_invoice_supports_all_valid_status_values(): void
    {
        $refs = $this->createPrerequisiteKontrak();

        $invoice = Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/002',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        foreach (['belum_dibayar', 'dibayar_sebagian', 'lunas'] as $status) {
            $invoice->update(['status_invoice' => $status]);
            $this->assertSame($status, $invoice->fresh()->status_invoice);
        }
    }

    public function test_invoice_enforces_unique_id_kontrak(): void
    {
        $refs = $this->createPrerequisiteKontrak();

        Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/003',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/004',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);
    }

    public function test_invoice_enforces_unique_nomor_invoice(): void
    {
        $refs = $this->createPrerequisiteKontrak();

        Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/DUP',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Invoice::create([
            'id_kontrak' => $refs['kontrak_2']->id_kontrak,
            'nomor_invoice' => 'INV/2026/DUP',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 2300000.00,
        ]);
    }

    public function test_invoice_and_kontrak_eloquent_relationships(): void
    {
        $refs = $this->createPrerequisiteKontrak();

        $invoice = Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/005',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $this->assertInstanceOf(Kontrak::class, $invoice->kontrak);
        $this->assertSame($refs['kontrak_1']->id_kontrak, $invoice->kontrak->id_kontrak);

        $this->assertInstanceOf(Invoice::class, $refs['kontrak_1']->invoice);
        $this->assertSame($invoice->id_invoice, $refs['kontrak_1']->invoice->id_invoice);
    }

    public function test_invoice_foreign_key_constraints_prevent_invalid_and_restricted_operations(): void
    {
        $this->enableForeignKeysIfSqlite();

        $this->expectException(QueryException::class);

        Invoice::create([
            'id_kontrak' => 999999,
            'nomor_invoice' => 'INV/2026/INVALID',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 100000.00,
        ]);
    }

    public function test_invoice_foreign_key_restricts_deleting_referenced_kontrak(): void
    {
        $this->enableForeignKeysIfSqlite();
        $refs = $this->createPrerequisiteKontrak();

        Invoice::create([
            'id_kontrak' => $refs['kontrak_1']->id_kontrak,
            'nomor_invoice' => 'INV/2026/RESTRICT',
            'tanggal_terbit' => '2026-12-02',
            'total_tagihan' => 1100000.00,
        ]);

        $this->expectException(QueryException::class);

        DB::table('kontrak')->where('id_kontrak', $refs['kontrak_1']->id_kontrak)->delete();
    }
}
