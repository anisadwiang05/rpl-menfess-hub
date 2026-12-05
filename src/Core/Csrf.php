<?php
declare(strict_types=1);

/** Token CSRF untuk setiap permintaan POST (NFR-18). */
final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function bidang(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function periksa(): void
    {
        $kirim = $_POST['_token'] ?? '';
        if (!is_string($kirim) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $kirim)) {
            throw new GalatHttp(419, 'Formulir sudah kedaluwarsa atau tidak sah. Muat ulang halaman lalu coba lagi. '
                . 'Bila mengunggah foto, pastikan ukurannya maksimal 2 MB.');
        }
    }
}
