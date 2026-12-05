<?php
declare(strict_types=1);

enum StatusAkun: string
{
    case MenungguVerifikasi = 'MenungguVerifikasi';
    case Terverifikasi = 'Terverifikasi';
    case Ditolak = 'Ditolak';
    case Suspend = 'Suspend';
    case Nonaktif = 'Nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Terverifikasi => 'Aktif',
            self::Ditolak => 'Ditolak',
            self::Suspend => 'Suspend',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
