<?php

namespace Database\Factories;

use App\Models\Kontrak;
use App\Models\TransaksiPengadaan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kontrak>
 */
class KontrakFactory extends Factory
{
    protected $model = Kontrak::class;

    private static int $sequence = 0;

    public function definition(): array
    {
        self::$sequence++;

        return [
            'id_transaksi' => TransaksiPengadaan::factory(),
            'id_pengguna' => null,
            'nomor_kontrak' => sprintf('GFM/KTR/9/%d/%03d', now()->year, self::$sequence),
            'tanggal_pengajuan' => null,
            'tanggal_persetujuan' => null,
            'tanggal_validasi' => null,
            'status_kontrak' => 'draft',
            'file_kontrak' => null,
            'catatan_penolakan' => null,
        ];
    }

    public function diajukan(): static
    {
        return $this->state(fn (array $attributes) => [
            'tanggal_pengajuan' => now()->toDateString(),
            'status_kontrak' => 'diajukan',
        ]);
    }

    public function ditolak(string $catatan = 'Dokumen kontrak belum lengkap.'): static
    {
        return $this->state(fn (array $attributes) => [
            'tanggal_pengajuan' => $attributes['tanggal_pengajuan'] ?? now()->toDateString(),
            'status_kontrak' => 'ditolak',
            'catatan_penolakan' => $catatan,
        ]);
    }

    public function disetujui(?string $nomorKontrak = null): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_kontrak' => $nomorKontrak ?? $attributes['nomor_kontrak'],
            'tanggal_pengajuan' => $attributes['tanggal_pengajuan'] ?? now()->toDateString(),
            'tanggal_persetujuan' => now()->toDateString(),
            'status_kontrak' => 'disetujui',
        ]);
    }
}
