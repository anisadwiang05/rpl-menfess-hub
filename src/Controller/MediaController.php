<?php
declare(strict_types=1);

/** Semua foto berada di luar folder publik dan dikirim setelah pemeriksaan hak akses. */
final class MediaController
{
    public static function foto(int $idPostingan): void
    {
        $aku = Auth::wajib();
        $p = Postingan::cari($idPostingan);
        if (!$p || ($p->ditakedown() && !$aku->adalahAdmin())) {
            throw new GalatHttp(404);
        }
        self::kirim('foto', $p->foto());
    }

    public static function profil(int $id): void
    {
        Auth::wajib();
        self::kirim('profil', Pengguna::cari($id)?->fotoProfil());
    }

    /** NFR-08: khusus Admin. */
    public static function ktm(int $id): void
    {
        Auth::admin();
        self::kirim('ktm', Pengguna::cari($id)?->fotoKtm());
    }

    private static function kirim(string $sub, ?string $nama): void
    {
        $jalur = $nama === null ? null : Unggahan::jalur($sub, $nama);
        if ($jalur === null) {
            throw new GalatHttp(404);
        }
        header('Content-Type: ' . (str_ends_with($jalur, '.png') ? 'image/png' : 'image/jpeg'));
        header('Content-Length: ' . filesize($jalur));
        header('Content-Disposition: inline');
        readfile($jalur);
    }
}
