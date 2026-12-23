<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class DetailPurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'detail_purchase_order';
    protected $primaryKey = 'id_detail_po';
    public $timestamps = false;

    protected $fillable = [
        'id_po',
        'id_detail_pengadaan',
        'nama_barang',
        'spesifikasi',
        'jumlah_pesan',
        'satuan',
        'harga_beli',
    ];

    protected $casts = [
        'jumlah_pesan' => 'integer',
        'harga_beli' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Detail Purchase Order yang sudah diterbitkan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Detail Purchase Order yang sudah diterbitkan tidak dapat dihapus.');
        });
    }

    public function subtotalCents(): int
    {
        if (! array_key_exists('harga_beli', $this->attributes)) {
            throw new LogicException('Informasi harga beli tidak tersedia pada proyeksi data ini.');
        }

        return Money::toCents($this->harga_beli) * (int) $this->jumlah_pesan;
    }

    public function subtotal(): string
    {
        return Money::toDecimal($this->subtotalCents());
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'id_po', 'id_po');
    }

    public function detailPengadaan()
    {
        return $this->belongsTo(DetailPengadaan::class, 'id_detail_pengadaan', 'id_detail_pengadaan');
    }

    public function detailPenerimaan()
    {
        return $this->hasOne(DetailPenerimaan::class, 'id_detail_po', 'id_detail_po');
    }
}
