<?php
declare(strict_types=1);

/**
 * Layanan email (EI-04), disimulasikan untuk lingkungan lokal: setiap email ditulis sebagai berkas teks
 * di storage/surel/ dan tidak dikirim ke internet. Baca dengan: php bin/surel.php
 */
final class Surel
{
    public static function kirim(string $ke, string $subjek, string $isi): bool
    {
        $ke = str_replace(["\r", "\n"], '', $ke);
        $nama = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        $jalur = Konfigurasi::penyimpanan('surel') . "/$nama";
        $teks = "Kepada : $ke\nSubjek : $subjek\nWaktu  : " . sekarang() . "\n\n$isi\n";
        if (file_put_contents($jalur, $teks, LOCK_EX) === false) {
            return false;
        }
        chmod($jalur, 0600);
        return true;
    }
}
