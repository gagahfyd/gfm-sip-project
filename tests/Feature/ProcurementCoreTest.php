<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use App\Models\User;
use App\Models\Klien;
use App\Models\TransaksiPengadaan;
use App\Models\DetailPengadaan;
use App\Enums\UserRole;

class ProcurementCoreTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function transaksi_pengadaan_table_structure(): void
    {
        $this->assertTrue(Schema::hasTable('transaksi_pengadaan'));
        $this->assertTrue(Schema::hasColumns('transaksi_pengadaan', [
            'id_transaksi',
            'id_klien',
            'id_pengguna',
            'nomor_transaksi',
            'created_at',
            'tanggal_transaksi',
            'nama_proyek',
            'jenis_pengadaan',
            'deskripsi',
            'persentase_markup',
            'skema_pembayaran',
            'persentase_dp',
            'tanggal_jatuh_tempo_dp',
            'tanggal_jatuh_tempo_pelunasan',
            'status_transaksi',
            'total_harga_beli',
            'total_harga_jual',
        ]));
    }

    /** @test */
    public function detail_pengadaan_table_structure(): void
    {
        $this->assertTrue(Schema::hasTable('detail_pengadaan'));
        $this->assertTrue(Schema::hasColumns('detail_pengadaan', [
            'id_detail_pengadaan',
            'id_transaksi',
            'nama_kebutuhan',
            'posisi_tenaga_kerja',
            'spesifikasi',
            'jumlah',
            'satuan',
            'harga_beli',
            'persentase_markup',
            'harga_jual',
            'keterangan',
        ]));
    }

    /** @test */
    public function e_loquent_relationships_work(): void
    {
        // create user and client
        $user = User::factory()->withRole(UserRole::ADMIN)->create();
        $klien = Klien::factory()->create([
            'nama_perusahaan' => 'PT Example',
            'alamat' => 'Jl Example',
        ]);

        $transaksi = TransaksiPengadaan::factory()->create([
            'id_klien' => $klien->id_klien,
            'id_pengguna' => $user->id_pengguna,
            'nomor_transaksi' => 'TRX001',
            'tanggal_transaksi' => now()->toDateString(),
            'nama_proyek' => 'Proyek A',
            'jenis_pengadaan' => 'barang',
            'deskripsi' => 'Kebutuhan barang A',
            'persentase_markup' => 5.00,
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ]);

        $detail = DetailPengadaan::create([
            'id_transaksi' => $transaksi->id_transaksi,
            'nama_kebutuhan' => 'Batu Bata',
            'spesifikasi' => null,
            'jumlah' => 100,
            'satuan' => 'pcs',
            'harga_beli' => 0,
            'persentase_markup' => 5.00,
            'harga_jual' => 0,
            'keterangan' => null,
        ]);

        $this->assertEquals($klien->id_klien, $transaksi->klien->id_klien);
        $this->assertEquals($user->id_pengguna, $transaksi->pengguna->id_pengguna);
        $this->assertTrue($transaksi->details->contains($detail));
        $this->assertEquals($transaksi->id_transaksi, $detail->transaksi->id_transaksi);
    }
}
