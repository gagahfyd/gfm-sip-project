<?php

namespace App\Enums;

enum UserRole: string
{
    case StafAdministrasi = 'staf_administrasi';
    case Direktur = 'direktur';
    case StafPenerimaLapangan = 'staf_penerima_lapangan';

    public function label(): string
    {
        return match ($this) {
            self::StafAdministrasi => 'Staf Administrasi',
            self::Direktur => 'Direktur',
            self::StafPenerimaLapangan => 'Staf Penerima Lapangan',
        };
    }

    public function homeRouteName(): string
    {
        return match ($this) {
            self::StafAdministrasi => 'administrasi.index',
            self::Direktur => 'direktur.index',
            self::StafPenerimaLapangan => 'lapangan.index',
        };
    }
}
