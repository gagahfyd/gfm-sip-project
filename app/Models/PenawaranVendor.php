<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenawaranVendor extends Model
{
    use HasFactory;

    public const STATUS_DIPILIH = 'dipilih';
    public const STATUS_TIDAK_DIPILIH = 'tidak_dipilih';

    protected $table = 'penawaran_vendor';
    protected $primaryKey = 'id_penawaran';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_detail_pengadaan',
        'id_vendor',
        'tanggal_penawaran',
        'harga_penawaran',
        'jumlah_ditawarkan',
        'estimasi_pengiriman',
        'keterangan',
        'status_pemilihan',
    ];

    protected $casts = [
        'tanggal_penawaran' => 'date',
        'harga_penawaran' => 'decimal:2',
        'jumlah_ditawarkan' => 'integer',
    ];

    public function detailPengadaan()
    {
        return $this->belongsTo(DetailPengadaan::class, 'id_detail_pengadaan', 'id_detail_pengadaan');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function isSelected(): bool
    {
        return $this->status_pemilihan === self::STATUS_DIPILIH;
    }

    public function totalHarga(): float
    {
        return round((float) $this->harga_penawaran * (int) $this->jumlah_ditawarkan, 2);
    }
}
