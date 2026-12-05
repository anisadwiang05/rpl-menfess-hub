<?php
declare(strict_types=1);

/**
 * Layanan email (EI-04). Bila config/smtp.php diisi, email dikirim lewat SMTP. Bila belum, email disimulasikan
 * sebagai berkas teks di storage/surel/ (baca dengan: php bin/surel.php).
 * Alamat berdomain khusus uji (.test, .example, .invalid, .localhost) selalu disimulasikan.
 */
final class Surel
{
    private static bool $gagal = false;

    public static function kirim(string $ke, string $subjek, string $isi): bool
    {
        $ke = str_replace(["\r", "\n"], '', $ke);
        try {
            $smtp = self::pengaturan();
            if ($smtp === null || self::alamatUji($ke)) {
                $ok = self::simpanBerkas($ke, $subjek, $isi);
            } else {
                (new PengirimSmtp($smtp))->kirim($ke, $subjek, $isi);
                $ok = true;
            }
        } catch (RuntimeException $ex) {
            // Isi email sengaja tidak dicatat karena dapat memuat kata sandi sementara.
            error_log('Email gagal dikirim: ' . $ex->getMessage());
            $ok = false;
        }
        self::$gagal = self::$gagal || !$ok;
        return $ok;
    }

    /** True bila ada email yang gagal dikirim selama permintaan ini. */
    public static function adaGagal(): bool
    {
        return self::$gagal;
    }

    public static function berkasPengaturan(): string
    {
        return getenv('MENFESS_SMTP') ?: AKAR . '/config/smtp.php';
    }

    /** null berarti SMTP belum diisi atau belum lengkap, sehingga email disimulasikan (FR-47). */
    public static function pengaturan(): ?array
    {
        $berkas = self::berkasPengaturan();
        if (!is_file($berkas)) {
            return null;
        }
        $k = require $berkas;
        if (!is_array($k)) {
            return null;
        }
        $k += ['host' => '', 'port' => 587, 'enkripsi' => 'tls', 'pengguna' => '', 'sandi' => '', 'dari_email' => '', 'dari_nama' => 'MenfessHub'];
        $k['dari_email'] = $k['dari_email'] ?: $k['pengguna'];
        $lengkap = $k['host'] !== '' && (int) $k['port'] > 0 && filter_var($k['dari_email'], FILTER_VALIDATE_EMAIL)
            && ($k['pengguna'] === '') === ($k['sandi'] === '');
        return $lengkap ? $k : null;
    }

    public static function alamatUji(string $email): bool
    {
        return preg_match('/[@.](test|example|invalid|localhost)$/i', $email) === 1;
    }

    private static function simpanBerkas(string $ke, string $subjek, string $isi): bool
    {
        $jalur = Konfigurasi::penyimpanan('surel') . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        $teks = "Kepada : $ke\nSubjek : $subjek\nWaktu  : " . sekarang() . "\n\n$isi\n";
        if (file_put_contents($jalur, $teks, LOCK_EX) === false) {
            return false;
        }
        chmod($jalur, 0600);
        return true;
    }
}
