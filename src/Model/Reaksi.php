<?php
declare(strict_types=1);

/** Reaksi pada postingan. Keluar dari kelas ini hanya jumlah per jenis, tidak pernah daftar pemberinya. */
final class Reaksi
{
    /** @return array{jumlah: array<string,int>, milikSaya: ?string} */
    public static function ringkasan(int $idPostingan, int $idPengamat): array
    {
        $jumlah = [];
        $milikSaya = null;
        foreach (Database::semua('SELECT jenis, COUNT(*) AS n, MAX(idPengguna = ?) AS saya FROM reaksi WHERE idPostingan = ? GROUP BY jenis',
            [$idPengamat, $idPostingan]) as $b) {
            $jumlah[$b['jenis']] = (int) $b['n'];
            if ($b['saya']) {
                $milikSaya = $b['jenis'];
            }
        }
        return ['jumlah' => $jumlah, 'milikSaya' => $milikSaya];
    }

    /** Memilih reaksi yang sedang dipakai mencabutnya; memilih yang lain menggantinya. */
    public static function pilih(int $idPostingan, int $idPengguna, JenisReaksi $jenis): void
    {
        $dicabut = Database::jalankan('DELETE FROM reaksi WHERE idPostingan = ? AND idPengguna = ? AND jenis = ?',
            [$idPostingan, $idPengguna, $jenis->value])->rowCount() === 1;
        if (!$dicabut) {
            $kini = sekarang();
            Database::jalankan('INSERT INTO reaksi (idPostingan, idPengguna, jenis, waktuDibuat) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE jenis = ?, waktuDibuat = ?', [$idPostingan, $idPengguna, $jenis->value, $kini, $jenis->value, $kini]);
        }
    }
}
