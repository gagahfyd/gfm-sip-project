<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Klien;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiPengadaan>
 */
class TransaksiPengadaanFactory extends Factory
{
    protected $model = TransaksiPengadaan::class;

    public function definition(): array
    {
        return [
            'id_klien' => Klien::factory(),
            'id_pengguna' => User::factory()->withRole(UserRole::ADMIN),
            'nomor_transaksi' => 'TRX-'.fake()->unique()->numerify('######'),
            'created_at' => now('Asia/Jakarta'),
            'tanggal_transaksi' => now('Asia/Jakarta')->toDateString(),
            'nama_proyek' => fake()->sentence(3),
            'jenis_pengadaan' => fake()->randomElement(['barang', 'jasa']),
            'deskripsi' => fake()->paragraph(),
            'skema_pembayaran' => 'lunas',
            'persentase_dp' => null,
            'tanggal_jatuh_tempo_dp' => null,
            'tanggal_jatuh_tempo_pelunasan' => now('Asia/Jakarta')->addDays(7)->toDateString(),
            'status_transaksi' => 'draft',
            'total_harga_beli' => 0,
            'total_harga_jual' => 0,
        ];
    }
}
