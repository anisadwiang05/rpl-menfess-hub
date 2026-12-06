<?php
/**
 * Pengujian black box MenfessHub (equivalence partitioning dan boundary value analysis).
 * Setiap kasus dijalankan lewat HTTP terhadap aplikasi yang berjalan dengan basis data uji (menfesshub_uji).
 * Hasil yang diharapkan diturunkan dari SRS v1.8; hasil aktual dibentuk dari respons dan data yang benar-benar teramati.
 * Jalankan: php pengujian/blackbox.php
 */
declare(strict_types=1);

require __DIR__ . '/dasar.php';
siapkanBasisUji($akar, $penyimpanan);
muatAplikasi($akar, $penyimpanan);
require __DIR__ . '/klien.php';

$port = 8765;
if (@fsockopen('localhost', $port)) {
    exit("Port $port sedang dipakai. Hentikan server uji lain lebih dulu.\n");
}
$server = proc_open(['php', '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=10M', '-d', 'memory_limit=192M',
        '-d', 'display_errors=0', '-d', 'log_errors=1', '-S', "localhost:$port", '-t', "$akar/public", "$akar/public/index.php"],
    [1 => ['file', "$penyimpanan/server.log", 'w'], 2 => ['file', "$penyimpanan/server.log", 'a']], $pipa, $akar,
    getenv() + ['MENFESS_DB' => 'menfesshub_uji', 'MENFESS_STORAGE' => $penyimpanan, 'MENFESS_SMTP' => "$penyimpanan/smtp.php"]);
register_shutdown_function(static function () use ($server) { proc_terminate($server); });
for ($i = 0; $i < 50 && !@fsockopen('localhost', $port); $i++) {
    usleep(100000);
}

$dasarUrl = "http://localhost:$port";
$tamu = static fn () => new Klien($dasarUrl, $penyimpanan);
$masuk = static function (Pengguna|string $siapa, ?string $sandi = null) use ($tamu): Klien {
    $k = $tamu();
    $nim = $siapa instanceof Pengguna ? $siapa->nim() : $siapa;
    $k->kirim('/masuk', ['nim' => $nim, 'kataSandi' => $sandi ?? sandiUji()], '/masuk');
    return $k;
};

// ───────────────────────── berkas uji ─────────────────────────
$buatGambar = static function (string $jenis) use ($penyimpanan): string {
    $f = "$penyimpanan/uji.$jenis";
    $g = imagecreatetruecolor(40, 30);
    match ($jenis) { 'png' => imagepng($g, $f), 'jpg' => imagejpeg($g, $f), 'gif' => imagegif($g, $f) };
    return $f;
};
$png = $buatGambar('png');
$jpg = $buatGambar('jpg');
$gif = $buatGambar('gif');
$ganjal = static function (string $nama, int $byte) use ($png, $penyimpanan): string {
    $f = "$penyimpanan/$nama.png";
    file_put_contents($f, str_pad(file_get_contents($png), $byte, "\0"));
    return $f;
};
const DUA_MB = 2 * 1024 * 1024;
$pas = $ganjal('pas2mb', DUA_MB);
$lebih = $ganjal('lebih2mb', DUA_MB + 1);
$sembilan = $ganjal('sembilanmb', 9 * 1024 * 1024);
$sebelas = $ganjal('sebelasmb', 11 * 1024 * 1024);
$palsu = "$penyimpanan/palsu.jpg";
file_put_contents($palsu, '<?php echo 1; ?>');
$unggah = static fn (string $p) => new CURLFile($p, 'image/jpeg', basename($p));

$surel = static function (string $email) use ($penyimpanan): string {
    $hasil = '';
    $f = glob("$penyimpanan/surel/*.txt") ?: [];
    usort($f, static fn ($a, $b) => filemtime($a) <=> filemtime($b) ?: strcmp($a, $b));
    foreach ($f as $x) {
        if (str_contains($t = file_get_contents($x), "Kepada : $email")) {
            $hasil .= $t;
        }
    }
    return $hasil;
};

/** Pesan yang terlihat pada halaman: galat isian, kotak pesan, toast, dan halaman galat. */
function pesanHalaman(string $html, int $status): array
{
    $bersih = static fn (string $s) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $hasil = [];
    // Dialog yang tertutup dan keterangan tetap pada halaman profil bukan tanggapan atas aksi.
    $html = preg_replace('#<dialog(?![^>]*data-terbuka)[^>]*>.*?</dialog>#s', '', $html);
    $html = preg_replace('#<div class="bantalan"><div class="pesan info" role="alert">(?:(?!</div>).)*?<div><b>Postingan anonim tidak ditampilkan.*?</div>\s*</div>#s', '', $html);
    preg_match_all('#<em>(.*?)</em>#s', $html, $m);
    array_push($hasil, ...$m[1]);
    preg_match_all('#<div class="pesan [a-z]+" role="alert">.*?<div><b>(.*?)</b>(?:<p>(.*?)</p>)?#s', $html, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        $hasil[] = $x[1] . (empty($x[2]) ? '' : ': ' . $x[2]);
    }
    preg_match_all('#<div class="toast [a-z]+" role="status">(.*?)</div>#s', $html, $m);
    array_push($hasil, ...$m[1]);
    preg_match_all('#<p class="spanduk" role="alert">(.*?)</p>#s', $html, $m);
    array_push($hasil, ...$m[1]);
    if ($status >= 400 && preg_match('#<div class="kosong">.*?<h2>(.*?)</h2><p>(.*?)</p>#s', $html, $m)) {
        $hasil[] = "$m[1]: $m[2]";
    }
    return array_values(array_unique(array_filter(array_map($bersih, $hasil))));
}

/** Mengirim formulir lalu mengikuti pengalihan, mengembalikan pengamatan. */
function aksi(Klien $k, string $jalur, array $data = [], string $dari = '/'): object
{
    $k->kirim($jalur, $data, $dari);
    return amati($k);
}

function buka(Klien $k, string $jalur): object
{
    $k->buka($jalur);
    return amati($k);
}

function amati(Klien $k): object
{
    $st = $k->status;
    $lok = $k->lokasi();
    $k->ikuti()->ikuti();
    $pesan = pesanHalaman($k->isi, $k->status);
    $ringkas = "HTTP $st" . ($lok !== '' ? " ke $lok" : '') . ($pesan ? '; pesan “' . implode('” “', $pesan) . '”' : '');
    return (object) ['status' => $st, 'lokasi' => $lok, 'isi' => $k->isi, 'pesan' => $pesan, 'teks' => implode(' | ', $pesan), 'ringkas' => $ringkas];
}

function ya(bool $b): string
{
    return $b ? 'ya' : 'tidak';
}

function adaPesan(object $o, string $potongan): bool
{
    return str_contains($o->teks, $potongan);
}

// ───────────────────────── pencatat kasus ─────────────────────────
$kelompok = [];
$kini = null;
function modul(string $kode, string $nama): void
{
    global $kelompok, $kini;
    $kini = count($kelompok);
    $kelompok[] = ['kode' => $kode, 'nama' => $nama, 'kasus' => []];
}

function kasus(string $keb, string $skenario, string $teknik, string $data, string $langkah, string $harapan, callable $uji): void
{
    global $kelompok, $kini;
    $id = sprintf('BB-%s-%02d', $kelompok[$kini]['kode'], count($kelompok[$kini]['kasus']) + 1);
    Database::jalankan('DELETE FROM percobaan_login');
    try {
        [$ok, $aktual] = $uji();
        $status = $ok ? 'Lulus' : 'Gagal';
    } catch (Throwable $ex) {
        $status = 'Galat skrip';
        $aktual = get_class($ex) . ': ' . $ex->getMessage() . ' @' . basename($ex->getFile()) . ':' . $ex->getLine();
    }
    $kelompok[$kini]['kasus'][] = compact('id', 'keb', 'skenario', 'teknik', 'data', 'langkah', 'harapan', 'aktual', 'status');
    if ($status !== 'Lulus') {
        echo "$status $id $skenario\n    $aktual\n";
    }
}

require __DIR__ . '/kasus-blackbox.php';

// ───────────────────────── rekap ─────────────────────────
$rekap = [];
foreach ($kelompok as $g) {
    foreach ($g['kasus'] as $c) {
        $rekap[$c['status']] = ($rekap[$c['status']] ?? 0) + 1;
    }
}
$total = array_sum($rekap);
file_put_contents(__DIR__ . '/hasil/blackbox.json', json_encode([
    'waktu' => date('Y-m-d H:i'), 'php' => PHP_VERSION, 'mysql' => Database::nilai('SELECT VERSION()'),
    'commit' => trim((string) shell_exec('git -C ' . escapeshellarg($akar) . ' rev-parse --short HEAD')),
    'total' => $total, 'rekap' => $rekap, 'kelompok' => $kelompok,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
$galatServer = preg_grep('/PHP (Fatal|Warning|Notice|Deprecated)|Exception|Error:/', file("$penyimpanan/server.log"));
echo "\nTotal $total kasus: " . json_encode($rekap) . "\nBaris galat pada log server: " . count($galatServer) . "\n";
foreach (array_slice($galatServer, 0, 10) as $b) {
    echo $b;
}
