<?php
/** Akun Admin dibuat pengelola sistem (BR-12): php bin/buat-admin.php <NIM> "<Nama>" <email> */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
if (PHP_SAPI !== 'cli' || $argc !== 4 || !preg_match('/^\d{6,20}$/D', $argv[1]) || !filter_var($argv[3], FILTER_VALIDATE_EMAIL)) {
    exit("Pakai: php bin/buat-admin.php <NIM> \"<Nama>\" <email>\n");
}
if (Pengguna::cariNim($argv[1])) {
    exit("NIM sudah terdaftar.\n");
}
echo 'Kata sandi (minimal 8 karakter): ';
shell_exec('stty -echo');
$sandi = rtrim((string) fgets(STDIN), "\r\n");
shell_exec('stty echo');
echo "\n";
if ($g = Pengguna::galatSandi($sandi)) {
    exit("$g\n");
}
Database::jalankan("INSERT INTO pengguna (peran, nim, namaLengkap, email, kataSandiHash, tanggalBergabung, statusAkun)
    VALUES ('Admin', ?, ?, ?, ?, ?, 'Terverifikasi')", [$argv[1], mb_substr(bersihkan($argv[2]), 0, 100), $argv[3], Pengguna::hash($sandi), sekarang()]);
echo "Akun Admin dibuat.\n";
