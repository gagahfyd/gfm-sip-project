<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Business rules for future workflow/service implementation:
 * - Pencatatan pembayaran dilakukan secara manual (tanpa payment gateway/integrasi bank).
 * - Akumulasi pembayaran pada satu invoice tidak boleh melebihi total tagihan invoice.
 * - Setiap pembayaran hanya memiliki satu kuitansi.
 * - Catatan skema: metode_pembayaran sementara menggunakan VARCHAR(50) hingga nilai ENUM ditetapkan.
 */
class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_invoice',
        'tanggal_pembayaran',
        'jumlah_pembayaran',
        'metode_pembayaran',
        'keterangan',
        'file_bukti_pembayaran',
    ];

    protected $casts = [
        'tanggal_pembayaran' => 'date',
        'jumlah_pembayaran' => 'decimal:2',
    ];

    public function metodePembayaranLabel(): string
    {
        return match ($this->metode_pembayaran) {
            'cash' => 'Tunai',
            'transfer_bank' => 'Transfer Bank',
            null, '' => 'Tidak diketahui',
            default => 'Tidak dikenal ('.$this->metode_pembayaran.')',
        };
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'id_invoice', 'id_invoice');
    }

    public function kuitansi()
    {
        return $this->hasOne(Kuitansi::class, 'id_pembayaran', 'id_pembayaran');
    }
}
