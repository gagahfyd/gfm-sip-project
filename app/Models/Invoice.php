<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Business rules for future workflow/service implementation:
 * - Satu kontrak hanya boleh memiliki satu invoice.
 * - Invoice hanya dapat dibuat ketika kontrak berstatus 'valid'.
 * - Satu invoice dapat memiliki banyak pembayaran.
 * - Akumulasi pembayaran tidak boleh melebihi total tagihan invoice.
 * - Status invoice ditentukan dari total pembayaran:
 *   - 0 -> 'belum_dibayar'
 *   - > 0 dan < total_tagihan -> 'dibayar_sebagian'
 *   - == total_tagihan -> 'lunas'
 */
class Invoice extends Model
{
    use HasFactory;

    protected $table = 'invoice';
    protected $primaryKey = 'id_invoice';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_kontrak',
        'nomor_invoice',
        'tanggal_terbit',
        'total_tagihan',
        'total_terbayar',
        'status_invoice',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'total_tagihan' => 'decimal:2',
        'total_terbayar' => 'decimal:2',
    ];

    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'id_kontrak', 'id_kontrak');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_invoice', 'id_invoice');
    }
}
