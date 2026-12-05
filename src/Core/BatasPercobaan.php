<?php
declare(strict_types=1);

/** Batas percobaan login dan reset per NIM dan per alamat IP (NFR-20). */
final class BatasPercobaan
{
    private const JENDELA = 900; // 15 menit
    private const BATAS = ['login' => ['nim' => 5, 'ip' => 20], 'reset' => ['nim' => 3, 'ip' => 10]];

    public static function terlampaui(string $jenis, string $nim): bool
    {
        $sejak = date('Y-m-d H:i:s', time() - self::JENDELA);
        foreach (['nim' => mb_substr($nim, 0, 20), 'ip' => self::ip()] as $kolom => $nilai) {
            $n = (int) Database::nilai(
                // $kolom berasal dari daftar tetap di atas, bukan dari masukan pengguna
                "SELECT COUNT(*) FROM percobaan_login WHERE jenis = ? AND $kolom = ? AND waktu > ?",
                [$jenis, $nilai, $sejak]
            );
            if ($n >= self::BATAS[$jenis][$kolom]) {
                return true;
            }
        }
        return false;
    }

    public static function catat(string $jenis, string $nim): void
    {
        Database::jalankan('INSERT INTO percobaan_login (jenis, nim, ip, waktu) VALUES (?, ?, ?, ?)',
            [$jenis, mb_substr($nim, 0, 20), self::ip(), sekarang()]);
        Database::jalankan('DELETE FROM percobaan_login WHERE waktu < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }

    public static function bersihkanNim(string $nim): void
    {
        Database::jalankan("DELETE FROM percobaan_login WHERE jenis = 'login' AND nim = ?", [$nim]);
    }

    private static function ip(): string
    {
        return substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45);
    }
}
