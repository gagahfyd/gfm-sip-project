<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class PurchaseOrder extends Model
{
    use HasFactory;

    public const STATUS_DITERBITKAN = 'diterbitkan';

    public const STATUS_DITERIMA = 'diterima';

    protected $table = 'purchase_order';
    protected $primaryKey = 'id_po';
    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_vendor',
        'id_pengguna',
        'nomor_po',
        'tanggal_po',
        'status_po',
    ];

    protected $casts = [
        'tanggal_po' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $po): void {
            $dirty = array_keys($po->getDirty());

            if ($dirty === ['status_po']
                && $po->getOriginal('status_po') === self::STATUS_DITERBITKAN
                && $po->status_po === self::STATUS_DITERIMA) {
                return;
            }

            throw new LogicException('Purchase Order yang sudah diterbitkan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Purchase Order yang sudah diterbitkan tidak dapat dihapus.');
        });
    }

    public function totalNilaiCents(): int
    {
        $details = $this->relationLoaded('details') ? $this->details : $this->details()->get();

        $totalCents = 0;

        foreach ($details as $detail) {
            $totalCents += $detail->subtotalCents();
        }

        return $totalCents;
    }

    public function totalNilai(): string
    {
        return Money::toDecimal($this->totalNilaiCents());
    }

    // Relationships
    public function transaksi()
    {
        return $this->belongsTo(TransaksiPengadaan::class, 'id_transaksi', 'id_transaksi');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'id_vendor', 'id_vendor');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function details()
    {
        return $this->hasMany(DetailPurchaseOrder::class, 'id_po', 'id_po');
    }

    public function penerimaanBarang()
    {
        return $this->hasOne(PenerimaanBarang::class, 'id_po', 'id_po');
    }
}
