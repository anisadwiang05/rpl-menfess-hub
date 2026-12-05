<?php
declare(strict_types=1);

/** Pemeriksaan sesi dan peran di sisi server pada setiap permintaan (NFR-06). */
final class Auth
{
    private static ?Anggota $pengguna = null;

    public static function pengguna(): ?Anggota
    {
        if (self::$pengguna === null && isset($_SESSION['idPengguna'])) {
            $p = Pengguna::cari((int) $_SESSION['idPengguna']);
            if (!$p || !$p->bisaLogin() || !hash_equals($_SESSION['sidik'] ?? '', $p->sidikSandi())) {
                Sesi::akhiri();
                Sesi::kilas('galat', 'Sesi Anda diakhiri. Silakan masuk kembali.');
                return null;
            }
            self::$pengguna = $p;
        }
        return self::$pengguna;
    }

    public static function masuk(Anggota $p): void
    {
        Sesi::masuk($p->idPengguna());
        $_SESSION['sidik'] = $p->sidikSandi();
        self::$pengguna = $p;
    }

    public static function wajib(): Anggota
    {
        return self::pengguna() ?? alihkan('/masuk');
    }

    public static function admin(): Admin
    {
        $p = self::wajib();
        if (!$p instanceof Admin) {
            throw new GalatHttp(403, 'Halaman ini khusus Admin.');
        }
        return $p;
    }
}
