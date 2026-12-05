<?php
declare(strict_types=1);

/** Catatan akses identitas anonim dan keputusan Admin. Hanya bisa ditambah (NFR-11). */
final class LogAkses
{
    private function __construct(public readonly int $idLog)
    {
    }

    public static function catat(Admin $admin, JenisAksi $jenisAksi, string $objekJenis, int $objekId, ?string $keterangan = null, ?string $bukti = null): self
    {
        Database::jalankan('INSERT INTO log_akses (idAdmin, jenisAksi, waktu, objekJenis, objekId, keterangan, bukti) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$admin->idPengguna(), $jenisAksi->value, sekarang(), $objekJenis, $objekId,
                $keterangan === null ? null : mb_substr($keterangan, 0, 500), $bukti]);
        return new self(Database::idTerakhir());
    }

    public static function terbaru(int $batas = 20): array
    {
        return Database::semua('SELECT l.*, u.namaLengkap AS namaAdmin FROM log_akses l
            JOIN pengguna u ON u.idPengguna = l.idAdmin ORDER BY l.idLog DESC LIMIT ?', [$batas]);
    }
}
