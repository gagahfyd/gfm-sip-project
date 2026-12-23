<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kontrak extends Model
{
    use HasFactory;

    public const LOCKED_STATUSES = ['diajukan', 'disetujui', 'valid', 'dibatalkan'];

    protected $table = 'kontrak';
    protected $primaryKey = 'id_kontrak';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_pengguna',
        'nomor_kontrak',
        'tanggal_pengajuan',
        'tanggal_persetujuan',
        'tanggal_validasi',
        'status_kontrak',
        'file_kontrak',
        'catatan_penolakan',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_persetujuan' => 'date',
        'tanggal_validasi' => 'date',
    ];

       public function isLocked(): bool
    {
        return in_array($this->status_kontrak, self::LOCKED_STATUSES, true);
    }

    public function hasPermanentPricingLock(): bool
    {
        return in_array($this->status_kontrak, ['disetujui', 'valid', 'dibatalkan'], true);
    }

    public function lockMessage(): string
    {
        return match ($this->status_kontrak) {
            'diajukan' => 'Kontrak sedang menunggu persetujuan Direktur. Perubahan data transaksi dikunci selama kontrak berstatus Diajukan.',
            'disetujui' => 'Kontrak telah disetujui Direktur. Harga, markup, dan jadwal pembayaran dikunci permanen.',
            'valid' => 'Kontrak telah Valid. Harga, markup, dan jadwal pembayaran dikunci permanen.',
            'dibatalkan' => 'Kontrak telah dibatalkan. Data transaksi dikunci.',
            default => 'Data transaksi ini sedang dikunci.',
        };
    }

 public function transaksi()
    {
        return $this->belongsTo(TransaksiPengadaan::class, 'id_transaksi', 'id_transaksi');
    }

    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'id_kontrak', 'id_kontrak');
    }
}
