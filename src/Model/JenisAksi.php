<?php
declare(strict_types=1);

enum JenisAksi: string
{
    case LihatIdentitasAnonim = 'LihatIdentitasAnonim';
    case KeputusanLaporan = 'KeputusanLaporan';
    case Takedown = 'Takedown';
    case TambahPoin = 'TambahPoin';
    case SanksiLangsung = 'SanksiLangsung';
    case PulihkanAkun = 'PulihkanAkun';
    case HapusKomentar = 'HapusKomentar';

    public function label(): string
    {
        return match ($this) {
            self::LihatIdentitasAnonim => 'Lihat identitas anonim',
            self::KeputusanLaporan => 'Keputusan laporan',
            self::Takedown => 'Takedown',
            self::TambahPoin => 'Tambah poin',
            self::SanksiLangsung => 'Sanksi langsung',
            self::PulihkanAkun => 'Pulihkan akun',
            self::HapusKomentar => 'Hapus komentar',
        };
    }
}
