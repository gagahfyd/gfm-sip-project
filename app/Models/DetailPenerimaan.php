<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - Setiap detail PO diperiksa pada satu detail penerimaan (1:1).
 * - Mencatat jumlah diterima, kondisi barang, dan hasil pemeriksaan ('sesuai' atau 'tidak_sesuai').
 */
class DetailPenerimaan extends Model
{
    use HasFactory;

    public const HASIL_SESUAI = 'sesuai';

    public const HASIL_TIDAK_SESUAI = 'tidak_sesuai';

    protected $table = 'detail_penerimaan';
    protected $primaryKey = 'id_detail_penerimaan';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_penerimaan',
        'id_detail_po',
        'jumlah_diterima',
        'kondisi_barang',
        'hasil_pemeriksaan',
        'catatan',
    ];

    protected $casts = [
        'jumlah_diterima' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Detail penerimaan barang yang sudah dicatat tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Detail penerimaan barang yang sudah dicatat tidak dapat dihapus.');
        });
    }

    public function penerimaanBarang()
    {
        return $this->belongsTo(PenerimaanBarang::class, 'id_penerimaan', 'id_penerimaan');
    }

    public function detailPurchaseOrder()
    {
        return $this->belongsTo(DetailPurchaseOrder::class, 'id_detail_po', 'id_detail_po');
    }

    public function ketidaksesuaian()
    {
        return $this->hasMany(Ketidaksesuaian::class, 'id_detail_penerimaan', 'id_detail_penerimaan');
    }
}
