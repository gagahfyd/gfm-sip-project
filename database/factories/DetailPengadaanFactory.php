<?php

namespace Database\Factories;

use App\Models\DetailPengadaan;
use App\Models\TransaksiPengadaan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPengadaan>
 */
class DetailPengadaanFactory extends Factory
{
    protected $model = DetailPengadaan::class;

    public function definition(): array
    {
        return [
            'id_transaksi' => TransaksiPengadaan::factory(),
            'nama_kebutuhan' => fake()->words(3, true),
            'spesifikasi' => null,
            'jumlah' => fake()->numberBetween(1, 100),
            'satuan' => fake()->randomElement(['pcs', 'unit', 'm2', 'kg']),
            'harga_beli' => 0,
            'persentase_markup' => 10.00,
            'harga_jual' => 0,
            'keterangan' => null,
        ];
    }
}
