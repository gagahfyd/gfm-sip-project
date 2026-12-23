<?php

namespace Database\Factories;

use App\Models\TenagaKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenagaKerja>
 */
class TenagaKerjaFactory extends Factory
{
    protected $model = TenagaKerja::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'alamat' => fake()->address(),
            'nomor_telepon' => fake()->numerify('08##########'),
            'keahlian' => fake()->randomElement(['tukang batu', 'tukang besi', 'mandor', 'logistik']),
            'status' => 'tersedia',
        ];
    }
}
