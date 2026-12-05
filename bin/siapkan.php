<?php
/**
 * Menyiapkan basis data MySQL lokal:
 *   php bin/siapkan.php --demo          buat database, akun aplikasi, tabel, dan data contoh
 *   php bin/siapkan.php --demo --ulang  hapus database aplikasi lalu buat ulang dari nol
 * Akun administrator MySQL diambil dari MYSQL_ADMIN_USER (bawaan: root) dan MYSQL_ADMIN_PASSWORD (bawaan: kosong).
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$opsi = getopt('', ['demo', 'ulang', 'nama::', 'penyimpanan::']);
$berkas = AKAR . '/config/lokal.php';
$lama = is_file($berkas) ? require $berkas : null;
$nama = $opsi['nama'] ?? 'menfesshub';
if (!preg_match('/^menfesshub[a-z_]*$/D', $nama)) {
    exit("Nama database harus diawali 'menfesshub'.\n");
}
$konf = $lama ?? [
    'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_nama' => 'menfesshub',
    'db_pengguna' => 'menfesshub_app', 'db_sandi' => bin2hex(random_bytes(18)),
    'penyimpanan' => AKAR . '/storage',
];

$akar = new PDO("mysql:host={$konf['db_host']};port={$konf['db_port']};charset=utf8mb4",
    getenv('MYSQL_ADMIN_USER') ?: 'root', getenv('MYSQL_ADMIN_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

if (isset($opsi['ulang'])) {
    $akar->exec("DROP DATABASE IF EXISTS `$nama`");
}
$akar->exec("CREATE DATABASE IF NOT EXISTS `$nama` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$akar->exec("USE `$nama`");
// Semua perintah memakai IF NOT EXISTS: tabel baru ditambahkan tanpa menghapus data lama.
$skema = preg_replace('/--[^\n]*/', '', file_get_contents(AKAR . '/database/skema.sql'));
foreach (array_filter(array_map('trim', explode(';', $skema))) as $sql) {
    $akar->exec($sql);
}

// Pembaruan database lama: kolom balasan komentar, tanpa menghapus data.
$cek = static fn (string $sql) => (int) $akar->query($sql)->fetchColumn() > 0;
$dari = 'FROM information_schema.%s WHERE table_schema = ' . $akar->quote($nama) . " AND table_name = 'komentar' AND ";
$adaKolom = static fn (string $k) => $cek('SELECT COUNT(*) ' . sprintf($dari, 'columns') . "column_name = '$k'");
if (!$adaKolom('idInduk')) {
    $akar->exec('ALTER TABLE komentar ADD COLUMN idInduk INT UNSIGNED NULL,
        ADD CONSTRAINT fk_komentar_induk FOREIGN KEY (idInduk) REFERENCES komentar(idKomentar) ON DELETE CASCADE');
    echo "Kolom komentar.idInduk ditambahkan.\n";
}
if (!$adaKolom('idDibalas')) {
    $akar->exec('ALTER TABLE komentar ADD COLUMN idDibalas INT UNSIGNED NULL, ADD INDEX (idDibalas)');
    echo "Kolom komentar.idDibalas ditambahkan.\n";
}
// Versi sebelumnya sempat memberi idDibalas sebuah foreign key yang membuat penghapusan ditolak MySQL.
if ($cek('SELECT COUNT(*) ' . sprintf($dari, 'table_constraints') . "constraint_name = 'fk_komentar_dibalas'")) {
    $akar->exec('ALTER TABLE komentar DROP FOREIGN KEY fk_komentar_dibalas');
    echo "Foreign key komentar.idDibalas dilepas.\n";
}

// Pembaruan database lama: takedown yang menyembunyikan (bukan menghapus) beserta alasannya.
$kolom = static fn (string $tabel, string $k) => (string) $akar->query('SELECT column_type FROM information_schema.columns WHERE table_schema = '
    . $akar->quote($nama) . " AND table_name = '$tabel' AND column_name = '$k'")->fetchColumn();
foreach ([['postingan', 'ditakedown', 'TINYINT(1) NOT NULL DEFAULT 0'], ['komentar', 'ditakedown', 'TINYINT(1) NOT NULL DEFAULT 0'],
    ['postingan', 'alasanTakedown', 'VARCHAR(255) NULL'], ['komentar', 'alasanTakedown', 'VARCHAR(255) NULL'],
    ['log_akses', 'bukti', 'VARCHAR(1000) NULL']] as [$tabel, $k, $tipe]) {
    if ($kolom($tabel, $k) === '') {
        $akar->exec("ALTER TABLE $tabel ADD COLUMN $k $tipe");
        echo "Kolom $tabel.$k ditambahkan.\n";
    }
}
if (!str_contains($kolom('log_akses', 'jenisAksi'), "'BatalTakedown'")) {
    $akar->exec('ALTER TABLE log_akses MODIFY jenisAksi ENUM(' . implode(',', array_map(static fn (JenisAksi $j) => $akar->quote($j->value), JenisAksi::cases())) . ') NOT NULL');
    echo "Jenis log BatalTakedown ditambahkan.\n";
}

// Pembaruan database lama: pilihan reaksi tambahan. Nilai baru ditambahkan di belakang sehingga data lama tetap.
$jenisKolom = (string) $akar->query('SELECT column_type FROM information_schema.columns WHERE table_schema = ' . $akar->quote($nama) . " AND table_name = 'reaksi' AND column_name = 'jenis'")->fetchColumn();
$semuaJenis = array_map(static fn (JenisReaksi $j) => $akar->quote($j->value), JenisReaksi::cases());
if (array_filter($semuaJenis, static fn (string $v) => !str_contains($jenisKolom, $v))) {
    preg_match_all("/'([A-Za-z]+)'/", $jenisKolom, $m);
    $urut = array_unique(array_merge(array_map($akar->quote(...), $m[1]), $semuaJenis));
    $akar->exec('ALTER TABLE reaksi MODIFY jenis ENUM(' . implode(',', $urut) . ') NOT NULL');
    echo "Pilihan reaksi baru ditambahkan.\n";
}

// Akun aplikasi dengan hak seperlunya. log_akses hanya boleh dibaca dan ditambah (NFR-11).
$pengguna = $akar->quote($konf['db_pengguna']);
foreach (['localhost', '127.0.0.1'] as $h) {
    $akar->exec("CREATE USER IF NOT EXISTS $pengguna@'$h' IDENTIFIED BY " . $akar->quote($konf['db_sandi']));
    $akar->exec("ALTER USER $pengguna@'$h' IDENTIFIED BY " . $akar->quote($konf['db_sandi']));
    foreach (['pengguna', 'postingan', 'komentar', 'laporan', 'sanksi', 'percobaan_login', 'notifikasi', 'dilihat', 'reaksi'] as $t) {
        $akar->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `$nama`.`$t` TO $pengguna@'$h'");
    }
    $akar->exec("GRANT SELECT, INSERT ON `$nama`.`log_akses` TO $pengguna@'$h'");
}

if (!$lama) {
    file_put_contents($berkas, "<?php\n// Dibuat oleh bin/siapkan.php. Jangan di-commit.\nreturn " . var_export($konf, true) . ";\n");
    chmod($berkas, 0600);
}
$smtp = AKAR . '/config/smtp.php';
if (!is_file($smtp) && copy(AKAR . '/config/smtp.contoh.php', $smtp)) {
    chmod($smtp, 0600);
}
echo "Database '$nama' siap.\n";

if (isset($opsi['demo'])) {
    putenv("MENFESS_DB=$nama");
    if (isset($opsi['penyimpanan'])) {
        putenv("MENFESS_STORAGE={$opsi['penyimpanan']}");
    }
    require AKAR . '/database/contoh.php';
}
