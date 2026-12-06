<?php
/** Dasar bersama pengujian: menyiapkan basis data uji terpisah (menfesshub_uji). Data aplikasi tidak disentuh. */
declare(strict_types=1);

$akar = dirname(__DIR__);
$penyimpanan = "$akar/storage/uji";

function siapkanBasisUji(string $akar, string $penyimpanan): void
{
    passthru('rm -rf ' . escapeshellarg($penyimpanan));
    mkdir($penyimpanan, 0700, true);
    passthru('php ' . escapeshellarg("$akar/bin/siapkan.php") . ' --demo --ulang --nama=menfesshub_uji --penyimpanan='
        . escapeshellarg($penyimpanan) . ' >/dev/null', $kode);
    $kode === 0 || exit("Gagal menyiapkan basis data uji.\n");
}

function muatAplikasi(string $akar, string $penyimpanan): void
{
    putenv('MENFESS_DB=menfesshub_uji');
    putenv("MENFESS_STORAGE=$penyimpanan");
    putenv("MENFESS_SMTP=$penyimpanan/smtp.php"); // pengujian tidak pernah memakai pengaturan SMTP asli
    require_once "$akar/src/bootstrap.php";
}

/** Membuat akun uji langsung di basis data sebagai prakondisi. */
function akunBaru(string $status = 'Terverifikasi', int $poin = 0, ?string $nim = null): Anggota
{
    static $n = 0;
    static $hash = null;
    $hash ??= Pengguna::hash(sandiUji());
    $n++;
    $nim ??= sprintf('2099%05d', $n);
    Database::jalankan('INSERT INTO pengguna (nim, namaLengkap, email, kataSandiHash, tanggalBergabung, statusAkun, poinPelanggaran)
        VALUES (?, ?, ?, ?, ?, ?, ?)', [$nim, "Penguji Nomor $n", "penguji$n@contoh.test", $hash, sekarang(), $status, $poin]);
    return Pengguna::cari(Database::idTerakhir());
}

function sandiUji(): string
{
    return (require AKAR . '/database/akun-contoh.php')['kata_sandi'];
}

function admin(): Admin
{
    return Pengguna::cariNim('201911001');
}

function hitung(string $sql, array $p = []): int
{
    return (int) Database::nilai($sql, $p);
}
