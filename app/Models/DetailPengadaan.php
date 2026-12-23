<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPengadaan extends Model
{
    use HasFactory;

 public const DEFAULT_MARKUP = 10;

    protected $table = 'detail_pengadaan';
    protected $primaryKey = 'id_detail_pengadaan';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $attributes = [
 'persentase_markup' => self::DEFAULT_MARKUP,
];

protected $fillable = [
        'id_transaksi',
        'nama_kebutuhan',
        'posisi_tenaga_kerja',
        'spesifikasi',
        'jumlah',
        'satuan',
        'harga_beli',
        'persentase_markup',
        'harga_jual',
        'keterangan',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_beli' => 'decimal:2',
        'persentase_markup' => 'decimal:2',
        'harga_jual' => 'decimal:2',
    ];

    public function transaksi()
    {
        return $this->belongsTo(TransaksiPengadaan::class, 'id_transaksi', 'id_transaksi');
    }

    public function penawaranVendor()
    {
        return $this->hasMany(PenawaranVendor::class, 'id_detail_pengadaan', 'id_detail_pengadaan');
    }

    public function detailPurchaseOrders()
    {
        return $this->hasMany(DetailPurchaseOrder::class, 'id_detail_pengadaan', 'id_detail_pengadaan');
    }

    public function totalHargaBeli(): float
 {
 return round((float) $this->jumlah * (float) $this->harga_beli, 2);
 }

 public function totalHargaJual(): float
 {
 return round((float) $this->jumlah * (float) $this->harga_jual, 2);
 }

 public function isReferencedByOperations(): bool
    {
        return $this->penawaranVendor()->exists()
            || $this->detailPurchaseOrders()->exists();
    }
}
