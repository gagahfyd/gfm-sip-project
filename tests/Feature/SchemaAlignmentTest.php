<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\Klien;
use App\Models\PurchaseOrder;
use App\Models\TenagaKerja;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_models_support_eloquent_create_and_update_without_timestamps(): void
    {
        $user = User::factory()->withRole(UserRole::ADMIN)->create();

        $klien = Klien::create([
            'nama_perusahaan' => 'PT Klien Tanpa Timestamp',
            'alamat' => 'Jl. Raya No. 10',
            'nama_kontak' => 'Budi',
            'nomor_telepon' => '081234567890',
            'email' => 'klien.ts@example.test',
        ]);
        $klien->update(['nama_kontak' => 'Budi Santoso']);
        $this->assertSame('Budi Santoso', $klien->fresh()->nama_kontak);

        $vendor = Vendor::create([
            'nama_vendor' => 'CV Vendor Tanpa Timestamp',
            'alamat' => 'Jl. Vendor No. 20',
            'nama_kontak' => 'Ani',
            'nomor_telepon' => '081234567891',
            'email' => 'vendor.ts@example.test',
        ]);
        $vendor->update(['nama_kontak' => 'Ani Wijaya']);
        $this->assertSame('Ani Wijaya', $vendor->fresh()->nama_kontak);

        $tenagaKerja = TenagaKerja::create([
            'nama' => 'Siti Aminah',
            'alamat' => 'Jl. Kerja No. 30',
            'nomor_telepon' => '081234567892',
            'keahlian' => 'Teknisi',
            'status' => 'tersedia',
        ]);
        $tenagaKerja->update(['status' => 'ditempatkan']);
        $this->assertSame('ditempatkan', $tenagaKerja->fresh()->status);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $user->id_pengguna,
            'nomor_transaksi' => 'TRX-TS-001',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek Uji Timestamp',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Uji Eloquent tanpa timestamps',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 1000000.00,
            'total_harga_jual' => 1100000.00,
        ]);
        $transaksi->update(['nama_proyek' => 'Proyek Uji Timestamp Updated']);
        $this->assertSame('Proyek Uji Timestamp Updated', $transaksi->fresh()->nama_proyek);

        $detail = DetailPengadaan::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Kertas A4',
            'spesifikasi' => '80 gsm',
            'jumlah' => 10,
            'satuan' => 'rim',
            'harga_beli' => 50000.00,
            'persentase_markup' => 10.00,
            'harga_jual' => 55000.00,
            'keterangan' => null,
        ]);
        $detail->update(['jumlah' => 15]);
        $this->assertSame(15, $detail->fresh()->jumlah);

        $this->assertInstanceOf(Klien::class, $transaksi->klien);
        $this->assertInstanceOf(User::class, $transaksi->pengguna);
        $this->assertTrue($transaksi->details->contains($detail));
        $this->assertInstanceOf(TransaksiPengadaan::class, $detail->transaksi);
    }

    public function test_transaksi_pengadaan_enforces_unique_nomor_transaksi(): void
    {
        $user = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create([
            'nama_perusahaan' => 'PT Unik TRX',
            'alamat' => 'Jl. Unik 1',
        ]);

        TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $user->id_pengguna,
            'nomor_transaksi' => 'TRX-UNIQUE-001',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek 1',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Deskripsi 1',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $user->id_pengguna,
            'nomor_transaksi' => 'TRX-UNIQUE-001',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek 2',
            'jenis_pengadaan' => 'jasa',
            'deskripsi' => 'Deskripsi 2',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);
    }

    public function test_purchase_order_enforces_unique_nomor_po(): void
    {
        $user = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::create([
            'nama_perusahaan' => 'PT Unik PO',
            'alamat' => 'Jl. Unik 2',
        ]);
        $vendor = Vendor::create([
            'nama_vendor' => 'CV Unik Vendor',
            'alamat' => 'Jl. Vendor Unik',
        ]);
        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $user->id_pengguna,
            'nomor_transaksi' => 'TRX-FOR-PO-001',
            'tanggal_transaksi' => '2026-12-02',
            'nama_proyek' => 'Proyek PO',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Deskripsi PO',
            'persentase_markup' => 10.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $po = PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $user->id_pengguna,
            'nomor_po' => 'PO-UNIQUE-001',
            'tanggal_po' => '2026-12-02',
            'status_po' => 'diterbitkan',
        ]);

        $this->assertInstanceOf(TransaksiPengadaan::class, $po->transaksi);
        $this->assertInstanceOf(Vendor::class, $po->vendor);

        $this->expectException(UniqueConstraintViolationException::class);

        PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $user->id_pengguna,
            'nomor_po' => 'PO-UNIQUE-001',
            'tanggal_po' => '2026-12-02',
            'status_po' => 'diterbitkan',
        ]);
    }
}
