<?php
declare(strict_types=1);

/** Konfigurasi dari config/lokal.php (dibuat bin/siapkan.php), bisa ditimpa variabel lingkungan untuk pengujian. */
final class Konfigurasi
{
    private static ?array $data = null;

    public static function ambil(string $kunci): mixed
    {
        if (self::$data === null) {
            $berkas = AKAR . '/config/lokal.php';
            if (!is_file($berkas)) {
                throw new RuntimeException('config/lokal.php belum ada. Jalankan: php bin/siapkan.php --demo');
            }
            self::$data = require $berkas;
            foreach (['db_nama' => 'MENFESS_DB', 'penyimpanan' => 'MENFESS_STORAGE'] as $k => $env) {
                if (getenv($env)) {
                    self::$data[$k] = getenv($env);
                }
            }
        }
        return self::$data[$kunci] ?? null;
    }

    public static function penyimpanan(string $sub): string
    {
        $dir = rtrim((string) self::ambil('penyimpanan'), '/') . "/$sub";
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        return $dir;
    }
}
