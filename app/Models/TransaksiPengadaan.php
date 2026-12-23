<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class TransaksiPengadaan extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'transaksi_pengadaan';

    protected $primaryKey = 'id_transaksi';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_klien',
        'id_pengguna',
        'tanggal_transaksi',
        'nama_proyek',
        'jenis_pengadaan',
        'deskripsi',
        'skema_pembayaran',
        'persentase_dp',
        'tanggal_jatuh_tempo_dp',
        'tanggal_jatuh_tempo_pelunasan',
        'status_transaksi',
        'total_harga_beli',
        'total_harga_jual',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'tanggal_transaksi' => 'date',
        'skema_pembayaran' => 'string',
        'persentase_dp' => 'decimal:2',
        'tanggal_jatuh_tempo_dp' => 'date',
        'tanggal_jatuh_tempo_pelunasan' => 'date',
        // Legacy read-only value; pricing uses DetailPengadaan::persentase_markup.
        'persentase_markup' => 'decimal:2',
        'total_harga_beli' => 'decimal:2',
        'total_harga_jual' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $transaksi): void {
            if (blank($transaksi->getAttribute('created_at'))) {
                $transaksi->created_at = CarbonImmutable::now('Asia/Jakarta');
            }

            $missing = [];

            foreach (['nomor_transaksi', 'created_at', 'skema_pembayaran', 'tanggal_jatuh_tempo_pelunasan'] as $attribute) {
                if (blank($transaksi->getAttribute($attribute))) {
                    $missing[] = $attribute;
                }
            }

            if ($missing !== []) {
                throw new LogicException('Transaksi baru tidak lengkap: '.implode(', ', $missing).'.');
            }
        });

        static::updating(function (self $transaksi): void {
            if ($transaksi->isDirty('created_at')) {
                throw new LogicException('Waktu pembuatan transaksi tidak dapat diubah setelah transaksi dibuat.');
            }

            if ($transaksi->isDirty('nomor_transaksi')) {
                throw new LogicException('Nomor transaksi tidak dapat diubah setelah transaksi dibuat.');
            }

            foreach (['skema_pembayaran', 'tanggal_jatuh_tempo_pelunasan'] as $attribute) {
                if (blank($transaksi->getAttribute($attribute))) {
                    throw new LogicException("Kolom {$attribute} wajib diisi.");
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Transaksi pengadaan bernomor tidak dapat dihapus melalui aplikasi.');
        });
    }

    // Relations
    public function pengguna()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function klien()
    {
        return $this->belongsTo(Klien::class, 'id_klien', 'id_klien');
    }

    public function details()
    {
        return $this->hasMany(DetailPengadaan::class, 'id_transaksi', 'id_transaksi');
    }

    public function kontrak()
    {
        return $this->hasOne(Kontrak::class, 'id_transaksi', 'id_transaksi');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'id_transaksi', 'id_transaksi');
    }

    public function pks()
    {
        return $this->hasMany(Pks::class, 'id_transaksi', 'id_transaksi');
    }

    public static function calculateUnitSellingPrice(float $hargaBeli, float $persentaseMarkup): string
    {
        $hargaJual = round($hargaBeli + ($hargaBeli * $persentaseMarkup / 100), 2);

        return number_format($hargaJual, 2, '.', '');
    }

    public function margin(): float
    {
        return round((float) $this->total_harga_jual - (float) $this->total_harga_beli, 2);
    }

    public function recalculateTotals(): void
    {
        $details = $this->details()->get();

        $totalBeli = 0.0;
        $totalJual = 0.0;

        foreach ($details as $detail) {
            $qty = (int) $detail->jumlah;
            $totalBeli += round($qty * (float) $detail->harga_beli, 2);
            $totalJual += round($qty * (float) $detail->harga_jual, 2);
        }

        $this->forceFill([
            'total_harga_beli' => number_format(round($totalBeli, 2), 2, '.', ''),
            'total_harga_jual' => number_format(round($totalJual, 2), 2, '.', ''),
        ])->save();
    }

    public function hasOperationalRelations(): bool
    {
        return $this->details()->exists()
            || $this->kontrak()->exists()
            || $this->purchaseOrders()->exists()
            || $this->pks()->exists();
    }
}
