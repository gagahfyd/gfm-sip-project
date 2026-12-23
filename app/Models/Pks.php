<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/**
 * Business rules for future workflow/service implementation:
 * - PKS hanya digunakan pada transaksi pengadaan jenis 'jasa'.
 * - Satu PKS terkait dengan satu transaksi pengadaan dan satu tenaga kerja.
 * - Satu tenaga kerja dapat memiliki beberapa PKS pada waktu/proyek berbeda.
 * - Satu PKS menjadi dasar untuk satu penempatan SDM (1:1).
 */
class Pks extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_MENUNGGU_TANDA_TANGAN = 'menunggu_tanda_tangan';

    public const STATUS_DITANDATANGANI = 'ditandatangani';

    public const STATUS_OPTIONS = [
        self::STATUS_DRAFT,
        self::STATUS_DIAJUKAN,
        self::STATUS_DITOLAK,
        self::STATUS_DISETUJUI,
        self::STATUS_MENUNGGU_TANDA_TANGAN,
        self::STATUS_DITANDATANGANI,
    ];

    protected $table = 'pks';
    protected $primaryKey = 'id_pks';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_tenaga_kerja',
        'id_pengguna',
        'nomor_pks',
        'tanggal_pembuatan',
        'tanggal_pengajuan',
        'tanggal_persetujuan',
        'tanggal_penandatanganan',
        'status_pks',
        'file_pks',
        'catatan_penolakan',
    ];

    protected $casts = [
        'tanggal_pembuatan' => 'date',
        'tanggal_pengajuan' => 'date',
        'tanggal_persetujuan' => 'date',
        'tanggal_penandatanganan' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $pks): void {
            $originalStatus = (string) ($pks->getOriginal('status_pks') ?? self::STATUS_DRAFT);

            if ($pks->isDirty(['id_transaksi', 'nomor_pks'])) {
                throw new LogicException('Transaksi dan nomor PKS tidak dapat diubah setelah dibuat.');
            }

            if ($originalStatus === self::STATUS_DITANDATANGANI) {
                throw new LogicException('PKS yang sudah ditandatangani bersifat permanen dan tidak dapat diubah.');
            }

            if ($originalStatus === self::STATUS_MENUNGGU_TANDA_TANGAN) {
                $dirty = array_keys($pks->getDirty());
                $allowed = ['status_pks', 'tanggal_penandatanganan', 'file_pks'];

                if (array_diff($dirty, $allowed) !== [] || $pks->status_pks !== self::STATUS_DITANDATANGANI) {
                    throw new LogicException('PKS dengan status Menunggu Tanda Tangan hanya dapat difinalisasi menjadi Ditandatangani.');
                }

                return;
            }

            if ($originalStatus === self::STATUS_DISETUJUI) {
                $dirty = array_keys($pks->getDirty());
                $allowed = ['status_pks', 'tanggal_penandatanganan', 'file_pks'];
                $targetStatus = (string) $pks->status_pks;

                if (array_diff($dirty, $allowed) !== [] || ! in_array($targetStatus, [self::STATUS_MENUNGGU_TANDA_TANGAN, self::STATUS_DITANDATANGANI], true)) {
                    throw new LogicException('PKS yang telah disetujui hanya dapat dilanjutkan ke Menunggu Tanda Tangan atau Ditandatangani.');
                }

                return;
            }

            if ($originalStatus === self::STATUS_DIAJUKAN) {
                $targetStatus = (string) $pks->status_pks;

                if (! in_array($targetStatus, [self::STATUS_DISETUJUI, self::STATUS_DITOLAK], true)) {
                    throw new LogicException('PKS berstatus Diajukan hanya dapat disetujui atau ditolak oleh Direktur.');
                }

                return;
            }

            if (in_array($originalStatus, [self::STATUS_DRAFT, self::STATUS_DITOLAK], true)) {
                if ($pks->penempatanSdm()->exists()) {
                    throw new LogicException('Draft PKS yang sudah memiliki penempatan tidak dapat diubah.');
                }

                $targetStatus = (string) ($pks->status_pks ?? $originalStatus);
                $allowedTargets = $originalStatus === self::STATUS_DRAFT
                    ? [self::STATUS_DRAFT, self::STATUS_DIAJUKAN, self::STATUS_MENUNGGU_TANDA_TANGAN]
                    : [self::STATUS_DITOLAK, self::STATUS_DIAJUKAN];

                if (! in_array($targetStatus, $allowedTargets, true)) {
                    throw new LogicException('Transisi status PKS tidak diizinkan.');
                }
            }
        });

        static::deleting(function (self $pks): void {
            $originalStatus = (string) ($pks->getOriginal('status_pks') ?? self::STATUS_DRAFT);

            if (! in_array($originalStatus, [self::STATUS_DRAFT, self::STATUS_DITOLAK], true)) {
                throw new LogicException('Hanya PKS berstatus Draft atau Ditolak yang dapat dihapus.');
            }

            if ($pks->penempatanSdm()->exists()) {
                throw new LogicException('Draft PKS yang sudah memiliki penempatan tidak dapat dihapus.');
            }
        });
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'id_pengguna', 'id_pengguna');
    }

    public function draftPdfPath(): string
    {
        return 'pks/drafts/pks-'.$this->id_pks.'.pdf';
    }

    public function stagedApprovedPdfPath(): string
    {
        return 'pks/staged/pks-'.$this->id_pks.'.pdf';
    }

    public function approvedPdfPath(): string
    {
        return 'pks/approved/pks-'.$this->id_pks.'.pdf';
    }

    public function transaksi()
    {
        return $this->belongsTo(TransaksiPengadaan::class, 'id_transaksi', 'id_transaksi');
    }

    public function tenagaKerja()
    {
        return $this->belongsTo(TenagaKerja::class, 'id_tenaga_kerja', 'id_tenaga_kerja');
    }

    public function penempatanSdm()
    {
        return $this->hasOne(PenempatanSdm::class, 'id_pks', 'id_pks');
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_DIAJUKAN => 'Diajukan',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_MENUNGGU_TANDA_TANGAN => 'Menunggu Tanda Tangan',
            self::STATUS_DITANDATANGANI => 'Ditandatangani',
        ];
    }

    public static function labelForStatus(?string $status): string
    {
        if ($status === null || trim($status) === '') {
            return '-';
        }

        return self::statusLabels()[$status] ?? Str::headline($status);
    }

    public static function toneForStatus(?string $status): string
    {
        return match ($status) {
            self::STATUS_DRAFT => 'neutral',
            self::STATUS_DIAJUKAN => 'info',
            self::STATUS_DITOLAK => 'danger',
            self::STATUS_DISETUJUI => 'info',
            self::STATUS_MENUNGGU_TANDA_TANGAN => 'warning',
            self::STATUS_DITANDATANGANI => 'success',
            default => 'neutral',
        };
    }

    public function statusLabel(): string
    {
        return self::labelForStatus($this->status_pks);
    }

    public function statusTone(): string
    {
        return self::toneForStatus($this->status_pks);
    }
}
