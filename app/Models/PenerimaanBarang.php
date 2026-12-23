<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - Penerimaan barang hanya berlaku untuk transaksi pengadaan jenis 'barang'.
 * - Satu Purchase Order hanya boleh memiliki satu penerimaan barang (tidak ada penerimaan parsial).
 * - Penerimaan dan pemeriksaan dicatat oleh Staf Penerima Lapangan.
 */
class PenerimaanBarang extends Model
{
    use HasFactory;

    public const STATUS_SESUAI = 'sesuai';

    public const STATUS_TERDAPAT_KETIDAKSESUAIAN = 'terdapat_ketidaksesuaian';

    protected $table = 'penerimaan_barang';
    protected $primaryKey = 'id_penerimaan';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_po',
        'id_pengguna',
        'nomor_surat_jalan',
        'tanggal_terima',
        'catatan_pemeriksaan',
        'status_penerimaan',
    ];

    protected $casts = [
        'tanggal_terima' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Penerimaan barang yang sudah dicatat tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Penerimaan barang yang sudah dicatat tidak dapat dihapus.');
        });
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'id_po', 'id_po');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function details()
    {
        return $this->hasMany(DetailPenerimaan::class, 'id_penerimaan', 'id_penerimaan');
    }
}
