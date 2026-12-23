<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TenagaKerja extends Model
{
    use HasFactory;

    public const STATUS_TERSEDIA = 'tersedia';

    public const STATUS_DITEMPATKAN = 'ditempatkan';

    public const STATUS_TIDAK_AKTIF = 'tidak_aktif';

    public const STATUS_OPTIONS = [
        self::STATUS_TERSEDIA,
        self::STATUS_DITEMPATKAN,
        self::STATUS_TIDAK_AKTIF,
    ];

    protected $table = 'tenaga_kerja';
    protected $primaryKey = 'id_tenaga_kerja';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'nama',
        'alamat',
        'nomor_telepon',
        'keahlian',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function pks()
    {
        return $this->hasMany(Pks::class, 'id_tenaga_kerja', 'id_tenaga_kerja');
    }

    public function hasActivePlacement(?int $exceptPenempatanId = null): bool
    {
        return PenempatanSdm::query()
            ->where('status_penempatan', PenempatanSdm::STATUS_BERLANGSUNG)
            ->when(
                $exceptPenempatanId !== null,
                fn ($query) => $query->where('id_penempatan', '!=', $exceptPenempatanId)
            )
            ->whereHas('pks', fn ($query) => $query->where('id_tenaga_kerja', $this->id_tenaga_kerja))
            ->exists();
    }
}
