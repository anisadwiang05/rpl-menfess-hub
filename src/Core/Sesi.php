<?php
declare(strict_types=1);

/** Sesi dengan cookie aman (NFR-19) dan batas diam 30 menit (NFR-09). */
final class Sesi
{
    public const BATAS_DIAM = 1800;

    public static function mulai(): void
    {
        $dir = Konfigurasi::penyimpanan('sesi');
        session_save_path($dir);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::BATAS_DIAM);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_name('menfesshub');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => self::cookieSecure(),
            'samesite' => 'Lax',
        ]);
        session_start();

        if (isset($_SESSION['idPengguna'])) {
            if (time() - ($_SESSION['aktifTerakhir'] ?? 0) > self::BATAS_DIAM) {
                self::akhiri();
                self::kilas('info', 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan masuk kembali.');
                alihkan('/masuk');
            }
            $_SESSION['aktifTerakhir'] = time();
        }
    }

    /**
     * Atribut Secure selalu dipasang. Satu pengecualian: Safari menolak cookie Secure pada
     * http://localhost, jadi untuk pengembangan lokal di Safari tanpa HTTPS atribut itu dilepas.
     */
    private static function cookieSecure(): bool
    {
        if (Keamanan::https()) {
            return true;
        }
        $host = strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
        $loopback = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $safari = str_contains($ua, 'Safari/') && !preg_match('/Chrome|Chromium|CriOS|Edg/', $ua);
        return !($loopback && $safari);
    }

    public static function masuk(int $idPengguna): void
    {
        session_regenerate_id(true);
        $_SESSION = ['idPengguna' => $idPengguna, 'aktifTerakhir' => time()];
    }

    public static function akhiri(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function kilas(string $jenis, string $pesan): void
    {
        $_SESSION['kilas'] = [$jenis, $pesan];
    }

    public static function ambilKilas(): ?array
    {
        $k = $_SESSION['kilas'] ?? null;
        unset($_SESSION['kilas']);
        return $k;
    }
}
