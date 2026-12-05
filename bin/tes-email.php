<?php
/** Menguji pengaturan SMTP: php bin/tes-email.php alamat@tujuan.com */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
if (PHP_SAPI !== 'cli' || $argc !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL)) {
    exit("Pakai: php bin/tes-email.php alamat@tujuan.com\n");
}
try {
    $k = Surel::pengaturan();
    if ($k === null) {
        exit('SMTP belum diisi atau belum lengkap (' . Surel::berkasPengaturan() . "). Lihat config/smtp.contoh.php.\n");
    }
    if (Surel::alamatUji($argv[1])) {
        exit("Alamat berdomain uji selalu disimulasikan. Pakai alamat asli.\n");
    }
    (new PengirimSmtp($k))->kirim($argv[1], 'Uji email MenfessHub', 'Pengaturan SMTP MenfessHub sudah berfungsi.');
    echo "Terkirim ke {$argv[1]} lewat {$k['host']}.\n";
} catch (RuntimeException $ex) {
    fwrite(STDERR, 'Gagal: ' . $ex->getMessage() . "\n");
    exit(1);
}
