<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case DIREKTUR = 'direktur';
    case PENERIMA_LAPANGAN = 'penerima_lapangan';

    // Compatibility constants for legacy test expectations
    public const StafAdministrasi = self::ADMIN;
    public const Direktur = self::DIREKTUR;
    public const StafPenerimaLapangan = self::PENERIMA_LAPANGAN;

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::DIREKTUR => 'Direktur',
            self::PENERIMA_LAPANGAN => 'Staf Lapangan',
        };
    }

    public function homeRouteName(): string
    {
        return match ($this) {
            self::ADMIN => 'administrasi.index',
            self::DIREKTUR => 'direktur.index',
            self::PENERIMA_LAPANGAN => 'lapangan.index',
        };
    }
}
