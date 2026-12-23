<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - Satu PKS menjadi dasar satu penempatan SDM (1:1 via id_pks UNIQUE).
 * - Satu tenaga kerja hanya boleh memiliki satu penempatan berstatus 'berlangsung' pada satu waktu.
 * - Tenaga kerja dengan status 'tidak_aktif' tidak boleh ditempatkan.
 * - Status tenaga kerja harus disinkronkan dengan status penempatan pada fase workflow.
 */
class PenempatanSdm extends Model
{
    use HasFactory;

    public const STATUS_DIRENCANAKAN = 'direncanakan';

    public const STATUS_BERLANGSUNG = 'berlangsung';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_OPTIONS = [
        self::STATUS_DIRENCANAKAN,
        self::STATUS_BERLANGSUNG,
        self::STATUS_SELESAI,
    ];

    protected $table = 'penempatan_sdm';
    protected $primaryKey = 'id_penempatan';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_pks',
        'posisi_pekerjaan',
        'lokasi_proyek',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_penempatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $penempatan): void {
            $originalStatus = (string) ($penempatan->getOriginal('status_penempatan') ?? self::STATUS_DIRENCANAKAN);

            if ($penempatan->isDirty('id_pks')) {
                throw new LogicException('Referensi PKS pada penempatan SDM tidak dapat diubah.');
            }

            if ($originalStatus === self::STATUS_SELESAI) {
                throw new LogicException('Penempatan SDM yang sudah selesai bersifat permanen dan tidak dapat diubah.');
            }

            if ($originalStatus === self::STATUS_BERLANGSUNG) {
                $dirty = array_keys($penempatan->getDirty());
                $allowed = ['status_penempatan', 'tanggal_selesai'];

                if (array_diff($dirty, $allowed) !== [] || $penempatan->status_penempatan !== self::STATUS_SELESAI) {
                    throw new LogicException('Penempatan SDM yang sedang berlangsung hanya dapat diubah menjadi Selesai.');
                }

                return;
            }

            if ($originalStatus === self::STATUS_DIRENCANAKAN) {
                $targetStatus = (string) ($penempatan->status_penempatan ?? self::STATUS_DIRENCANAKAN);

                if (! in_array($targetStatus, [self::STATUS_DIRENCANAKAN, self::STATUS_BERLANGSUNG], true)) {
                    throw new LogicException('Status penempatan SDM hanya dapat bergerak satu arah dari Direncanakan ke Berlangsung.');
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Catatan penempatan SDM tidak dapat dihapus.');
        });
    }

    public function pks()
    {
        return $this->belongsTo(Pks::class, 'id_pks', 'id_pks');
    }
}
