<?php
declare(strict_types=1);

enum JenisNotifikasi: string
{
    case KomentarBaru = 'KomentarBaru';
    case HasilVerifikasi = 'HasilVerifikasi';
    case Sanksi = 'Sanksi';
    case Takedown = 'Takedown';
    case KeputusanLaporan = 'KeputusanLaporan';

    public function label(): string
    {
        return match ($this) {
            self::KomentarBaru => 'Komentar baru',
            self::HasilVerifikasi => 'Hasil verifikasi',
            self::Sanksi => 'Sanksi',
            self::Takedown => 'Takedown',
            self::KeputusanLaporan => 'Keputusan laporan',
        };
    }
}
