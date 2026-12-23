<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use App\Models\Klien;
use App\Models\Vendor;
use App\Models\TenagaKerja;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that the master tables are created with correct columns.
     */
    public function test_tables_structure()
    {
        // Klien table
        $this->assertTrue(Schema::hasTable('klien'));
        $this->assertTrue(Schema::hasColumns('klien', [
            'id_klien',
            'nama_perusahaan',
            'alamat',
            'nama_kontak',
            'nomor_telepon',
            'email',
        ]));

        // Vendor table
        $this->assertTrue(Schema::hasTable('vendor'));
        $this->assertTrue(Schema::hasColumns('vendor', [
            'id_vendor',
            'nama_vendor',
            'alamat',
            'nama_kontak',
            'nomor_telepon',
            'email',
        ]));
        $this->assertFalse(Schema::hasColumn('vendor', 'jenis_vendor'));

        // Tenaga Kerja table
        $this->assertTrue(Schema::hasTable('tenaga_kerja'));
        $this->assertTrue(Schema::hasColumns('tenaga_kerja', [
            'id_tenaga_kerja',
            'nama',
            'alamat',
            'nomor_telepon',
            'keahlian',
            'status',
        ]));
    }

    /**
     * Test that models can create and retrieve records, and mass assignment works.
     */
    public function test_model_crud_operations()
    {
        // Klien
        $klien = Klien::create([
            'nama_perusahaan' => 'PT Example',
            'alamat' => 'Jalan Contoh 123',
            'nama_kontak' => 'Budi',
            'nomor_telepon' => '08123456789',
            'email' => 'budi@example.com',
        ]);
        $this->assertDatabaseHas('klien', ['id_klien' => $klien->id_klien]);
        $this->assertEquals('PT Example', $klien->nama_perusahaan);

        // Vendor
        $vendor = Vendor::create([
            'nama_vendor' => 'Vendor A',
            'alamat' => 'Alamat Vendor',
            'nama_kontak' => null,
            'nomor_telepon' => null,
            'email' => null,
        ]);
        $this->assertDatabaseHas('vendor', ['id_vendor' => $vendor->id_vendor]);
        $this->assertEquals('Vendor A', $vendor->nama_vendor);

        // TenagaKerja
        $tenaga = TenagaKerja::create([
            'nama' => 'Andi',
            'alamat' => 'Desa A',
            'nomor_telepon' => '08211223344',
            'keahlian' => 'Masonry',
            'status' => 'tersedia',
        ]);
        $this->assertDatabaseHas('tenaga_kerja', ['id_tenaga_kerja' => $tenaga->id_tenaga_kerja]);
        $this->assertEquals('tersedia', $tenaga->status);
    }
}
