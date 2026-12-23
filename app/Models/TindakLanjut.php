<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - Tindak lanjut dicatat oleh Admin untuk menindaklanjuti ketidaksesuaian.
 * - Pengiriman retur/penggantian fisik tidak dikelola sistem.
 */
class TindakLanjut extends Model
{
    use HasFactory;

    public const JENIS_RETUR = 'retur';

    public const JENIS_PENGGANTIAN_BARANG = 'penggantian_barang';

    public const JENIS_PENGIRIMAN_KEKURANGAN = 'pengiriman_kekurangan';

    public const JENIS_LAINNYA = 'lainnya';

    public const JENIS_OPTIONS = [
        self::JENIS_RETUR,
        self::JENIS_PENGGANTIAN_BARANG,
        self::JENIS_PENGIRIMAN_KEKURANGAN,
        self::JENIS_LAINNYA,
    ];

    public const STATUS_DALAM_PROSES = 'dalam_proses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_OPTIONS = [
        self::STATUS_DALAM_PROSES,
        self::STATUS_SELESAI,
    ];

    protected $table = 'tindak_lanjut';
    protected $primaryKey = 'id_tindak_lanjut';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_ketidaksesuaian',
        'id_pengguna',
        'jenis_tindak_lanjut',
        'tanggal_tindak_lanjut',
        'hasil_tindak_lanjut',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_tindak_lanjut' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $tindakLanjut): void {
            if ($tindakLanjut->getOriginal('status') === self::STATUS_SELESAI) {
                throw new LogicException('Tindak lanjut yang sudah berstatus Selesai tidak dapat diubah kembali.');
            }

            $dirty = array_keys($tindakLanjut->getDirty());
            $allowed = ['status', 'hasil_tindak_lanjut', 'keterangan'];

            if (array_diff($dirty, $allowed) !== []) {
                throw new LogicException('Atribut inti catatan tindak lanjut tidak dapat diubah.');
            }

            if ($tindakLanjut->isDirty('status') && $tindakLanjut->status !== self::STATUS_SELESAI) {
                throw new LogicException('Status tindak lanjut hanya boleh berubah dari Dalam Proses menjadi Selesai.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Catatan tindak lanjut tidak dapat dihapus.');
        });
    }

    public function ketidaksesuaian()
    {
        return $this->belongsTo(Ketidaksesuaian::class, 'id_ketidaksesuaian', 'id_ketidaksesuaian');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }
}
