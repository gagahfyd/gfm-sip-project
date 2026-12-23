<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Business rules for future workflow/service implementation:
 * - Satu pembayaran hanya memiliki satu kuitansi.
 */
class Kuitansi extends Model
{
    use HasFactory;

    protected $table = 'kuitansi';
    protected $primaryKey = 'id_kuitansi';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_pembayaran',
        'nomor_kuitansi',
        'tanggal_terbit',
        'jumlah_pembayaran',
        'file_kuitansi',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'jumlah_pembayaran' => 'decimal:2',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }
}
