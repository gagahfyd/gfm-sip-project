<?php

namespace Database\Factories;

use App\Models\Klien;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Klien>
 */
class KlienFactory extends Factory
{
    protected $model = Klien::class;

    public function definition(): array
    {
        return [
            'nama_perusahaan' => fake()->unique()->company(),
            'alamat' => fake()->address(),
            'nama_kontak' => fake()->name(),
            'nomor_telepon' => fake()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
