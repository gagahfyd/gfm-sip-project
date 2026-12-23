<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\DetailPurchaseOrder;
use App\Models\TransaksiPengadaan;
use App\Models\Vendor;
use App\Models\User;
use App\Models\DetailPengadaan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Illuminate\Database\QueryException;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;


    /** @test */
    public function purchase_order_table_has_expected_columns()
    {
        $this->assertTrue(Schema::hasTable('purchase_order'));
        $expected = [
            'id_po',
            'id_transaksi',
            'id_vendor',
            'id_pengguna',
            'nomor_po',
            'tanggal_po',
            'status_po',
        ];
        foreach ($expected as $col) {
            $this->assertTrue(Schema::hasColumn('purchase_order', $col));
        }
    }

    /** @test */
    public function detail_purchase_order_table_has_expected_columns()
    {
        $this->assertTrue(Schema::hasTable('detail_purchase_order'));
        $expected = [
            'id_detail_po',
            'id_po',
            'id_detail_pengadaan',
            'nama_barang',
            'spesifikasi',
            'jumlah_pesan',
            'satuan',
            'harga_beli',
        ];
        foreach ($expected as $col) {
            $this->assertTrue(Schema::hasColumn('detail_purchase_order', $col));
        }
    }

    /** @test */
    public function can_create_purchase_order_and_access_relationships()
    {
        $user = User::factory()->create();
        $vendor = Vendor::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create();

        $po = PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $user->id_pengguna,
            'nomor_po' => 'PO-001',
            'tanggal_po' => now()->toDateString(),
        ]);

        $this->assertNotNull($po);
        $this->assertEquals('PO-001', $po->nomor_po);
        $this->assertSame('diterbitkan', $po->refresh()->status_po);
        $this->assertInstanceOf(TransaksiPengadaan::class, $po->transaksi);
        $this->assertInstanceOf(Vendor::class, $po->vendor);
        $this->assertInstanceOf(User::class, $po->admin);
    }

    /** @test */
    public function can_create_detail_purchase_order_and_access_relationships()
    {
        $user = User::factory()->create();
        $vendor = Vendor::factory()->create();
        $transaksi = TransaksiPengadaan::factory()->create();
        $detailPengadaan = DetailPengadaan::factory()->create();

        $po = PurchaseOrder::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_vendor' => $vendor->id_vendor,
            'id_pengguna' => $user->id_pengguna,
            'nomor_po' => 'PO-002',
            'tanggal_po' => now()->toDateString(),
            'status_po' => 'diterbitkan',
        ]);

        $detail = DetailPurchaseOrder::create([
            'id_po' => $po->id_po,
            'id_detail_pengadaan' => $detailPengadaan->id_detail_pengadaan,
            'nama_barang' => 'Barang A',
            'spesifikasi' => null,
            'jumlah_pesan' => 10,
            'satuan' => 'pcs',
            'harga_beli' => 12345.67,
        ]);

        $this->assertNotNull($detail);
        $this->assertEquals('Barang A', $detail->nama_barang);
        $this->assertInstanceOf(PurchaseOrder::class, $detail->purchaseOrder);
        $this->assertInstanceOf(DetailPengadaan::class, $detail->detailPengadaan);
    }

    /** @test */
    public function foreign_key_constraints_prevent_invalid_references()
    {
        $this->expectException(QueryException::class);
        // attempt to create PO with non‑existent foreign keys
        PurchaseOrder::create([
            'id_transaksi' => 99999,
            'id_vendor' => 99999,
            'id_pengguna' => 99999,
            'nomor_po' => 'PO-ERR',
            'tanggal_po' => now()->toDateString(),
            'status_po' => 'diterbitkan',
        ]);
    }
}
