<?php
declare(strict_types=1);

final class Keamanan
{
    public static function https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    }

    /** Header keamanan (NFR-22). */
    public static function header(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; "
            . "connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cache-Control: no-store');
        if (self::https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
