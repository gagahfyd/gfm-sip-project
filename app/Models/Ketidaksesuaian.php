<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - Ketidaksesuaian dicatat oleh Staf Penerima Lapangan ketika hasil pemeriksaan tidak sesuai pesanan.
 * - Satu detail penerimaan dapat memiliki catatan ketidaksesuaian.
 */
class Ketidaksesuaian extends Model
{
    use HasFactory;

    public const JENIS_RUSAK = 'rusak';

    public const JENIS_KURANG_JUMLAH = 'kurang_jumlah';

    public const JENIS_TIDAK_SESUAI_SPESIFIKASI = 'tidak_sesuai_spesifikasi';

    public const JENIS_LAINNYA = 'lainnya';

    public const JENIS_OPTIONS = [
        self::JENIS_RUSAK,
        self::JENIS_KURANG_JUMLAH,
        self::JENIS_TIDAK_SESUAI_SPESIFIKASI,
        self::JENIS_LAINNYA,
    ];

    public const STATUS_BELUM_DITINDAKLANJUTI = 'belum_ditindaklanjuti';

    public const STATUS_DALAM_PROSES = 'dalam_proses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_OPTIONS = [
        self::STATUS_BELUM_DITINDAKLANJUTI,
        self::STATUS_DALAM_PROSES,
        self::STATUS_SELESAI,
    ];

    protected $table = 'ketidaksesuaian';
    protected $primaryKey = 'id_ketidaksesuaian';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_detail_penerimaan',
        'id_pengguna',
        'jenis_ketidaksesuaian',
        'jumlah_bermasalah',
        'deskripsi',
        'tanggal_catat',
        'status',
    ];

    protected $casts = [
        'jumlah_bermasalah' => 'integer',
        'tanggal_catat' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $ketidaksesuaian): void {
            $dirty = array_keys($ketidaksesuaian->getDirty());

            if ($dirty === ['status']
                && in_array($ketidaksesuaian->status, self::STATUS_OPTIONS, true)) {
                return;
            }

            throw new LogicException('Atribut inti catatan ketidaksesuaian tidak dapat diubah setelah dicatat.');
        });

        static::deleting(function (): void {
            throw new LogicException('Catatan ketidaksesuaian tidak dapat dihapus.');
        });
    }

    public function detailPenerimaan()
    {
        return $this->belongsTo(DetailPenerimaan::class, 'id_detail_penerimaan', 'id_detail_penerimaan');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function tindakLanjut()
    {
        return $this->hasMany(TindakLanjut::class, 'id_ketidaksesuaian', 'id_ketidaksesuaian');
    }
}
