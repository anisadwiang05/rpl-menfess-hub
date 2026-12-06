<?php
/**
 * Pengujian white box (basis path). Setiap jalur dijalankan pada proses phpdbg tersendiri sehingga baris yang
 * benar-benar dieksekusi dapat dicocokkan dengan simpul pada jalur. Memakai basis data uji (menfesshub_uji).
 * Jalankan: php pengujian/whitebox.php
 */
declare(strict_types=1);

require __DIR__ . '/dasar.php';
$graf = require __DIR__ . '/graf-whitebox.php';

if (PHP_SAPI === 'phpdbg' || getenv('JEJAK_WB')) {
    require __DIR__ . '/jejak.php';
    return;
}

siapkanBasisUji($akar, $penyimpanan);
muatAplikasi($akar, $penyimpanan);
require __DIR__ . '/klien.php';

/** Peringkat matriks sisi-jalur: banyaknya jalur yang benar-benar independen secara linear. */
function peringkat(array $m): int
{
    $r = 0;
    $kolom = $m ? count($m[0]) : 0;
    for ($c = 0; $c < $kolom && $r < count($m); $c++) {
        $pivot = null;
        for ($i = $r; $i < count($m); $i++) {
            if (abs($m[$i][$c]) > 1e-9) { $pivot = $i; break; }
        }
        if ($pivot === null) { continue; }
        [$m[$r], $m[$pivot]] = [$m[$pivot], $m[$r]];
        for ($i = $r + 1; $i < count($m); $i++) {
            $f = $m[$i][$c] / $m[$r][$c];
            for ($j = $c; $j < $kolom; $j++) { $m[$i][$j] -= $f * $m[$r][$j]; }
        }
        $r++;
    }
    return $r;
}

/** Jalur "foto sah" memerlukan unggahan HTTP sungguhan karena is_uploaded_file() selalu salah di baris perintah. */
function jalankanFotoSah(string $akar, string $penyimpanan): array
{
    $port = 8765;
    $server = proc_open(['php', '-S', "localhost:$port", '-t', "$akar/public", "$akar/public/index.php"],
        [1 => ['file', "$penyimpanan/server.log", 'w'], 2 => ['file', "$penyimpanan/server.log", 'a']], $pipa, $akar,
        getenv() + ['MENFESS_DB' => 'menfesshub_uji', 'MENFESS_STORAGE' => $penyimpanan, 'MENFESS_SMTP' => "$penyimpanan/smtp.php"]);
    for ($i = 0; $i < 50 && !@fsockopen('localhost', $port); $i++) { usleep(100000); }
    $png = "$penyimpanan/wb.png";
    imagepng(imagecreatetruecolor(20, 20), $png);
    $k = new Klien("http://localhost:$port", $penyimpanan);
    $k->kirim('/masuk', ['nim' => '202112345', 'kataSandi' => sandiUji()], '/masuk');
    $k->kirim('/postingan', ['teks' => 'WB-FOTO', 'kategori' => '', 'foto' => new CURLFile($png, 'image/png', 'a.png')]);
    $foto = Database::nilai("SELECT foto FROM postingan WHERE teks = 'WB-FOTO'");
    proc_terminate($server);
    proc_close($server);
    return [$k->status === 303 && $foto, "HTTP {$k->status}; postingan tersimpan, foto " . ($foto ?: 'tidak ada'), null];
}

$hasil = [];
$total = $lulus = 0;
foreach ($graf as $kode => $g) {
    $sisi = array_map(static fn ($s) => "{$s[0]}>{$s[1]}", $g['sisi']);
    $N = count($g['simpul']);
    $E = count($sisi);
    $keluar = array_count_values(array_column($g['sisi'], 0));
    $P = count(array_filter($keluar, static fn ($n) => $n === 2));
    $V = $E - $N + 2;
    $V === $P + 1 || exit("$kode: V(G) $V tidak sama dengan P+1 " . ($P + 1) . "\n");
    $matriks = [];
    $kasus = [];
    foreach ($g['jalur'] as $i => [$jalur, $skenario, $data, $harapan, $kunci]) {
        $simpul = array_map('intval', explode('-', $jalur));
        $baris = array_fill(0, $E, 0);
        for ($j = 0; $j < count($simpul) - 1; $j++) {
            $x = array_search("{$simpul[$j]}>{$simpul[$j + 1]}", $sisi, true);
            $x !== false || exit("$kode jalur " . ($i + 1) . ": sisi {$simpul[$j]}>{$simpul[$j + 1]} tidak ada\n");
            $baris[$x]++;
        }
        $matriks[] = $baris;
        if ($kunci === 'foto-sah') {
            [$ok, $aktual] = jalankanFotoSah($akar, $penyimpanan);
            $jejak = 'Diverifikasi lewat HTTP (unggahan nyata)';
            $cocok = true;
        } else {
            $keluaran = "$penyimpanan/jejak.json";
            @unlink($keluaran);
            shell_exec('phpdbg -qrr ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($kode) . ' ' . escapeshellarg($kunci)
                . ' ' . escapeshellarg($keluaran) . ' </dev/null 2>&1');
            $d = is_file($keluaran) ? json_decode(file_get_contents($keluaran), true) : null;
            $d || exit("$kode/$kunci: tidak ada hasil dari phpdbg\n");
            [$ok, $aktual] = [$d['ok'], $d['aktual']];
            // Penanda: baris milik simpul. Harus tereksekusi bila simpul ada pada jalur, dan tidak bila di luar jalur.
            $diperiksa = $salah = [];
            foreach ($g['simpul'] as $no => $s) {
                foreach ($s[4] ?? [] as $tanda) {
                    [$berkas, $br] = is_int($tanda) ? [$g['berkas'], $tanda] : explode(':', $tanda);
                    if ($br === 'ADMIN') {
                        $br = 1 + array_key_first(preg_grep('/return \$this instanceof Admin;/', file("$akar/$berkas")));
                    }
                    $kena = in_array((int) $br, $d['baris'][$berkas] ?? [], true);
                    $diperiksa[] = $no;
                    if ($kena !== in_array($no, $simpul, true)) {
                        $salah[] = "simpul $no (" . basename($berkas) . ":$br " . ($kena ? 'tereksekusi di luar jalur' : 'tidak tereksekusi') . ')';
                    }
                }
            }
            $cocok = !$salah;
            $jejak = $salah ? 'Tidak cocok: ' . implode(', ', $salah) : ($diperiksa ? 'Sesuai (penanda baris simpul ' . implode(', ', array_unique($diperiksa)) . ')' : 'Dipastikan dari nilai kembalian');
        }
        $status = $ok && $cocok ? 'Lulus' : 'Gagal';
        $total++;
        $lulus += (int) ($status === 'Lulus');
        $id = sprintf('%s-%02d', $kode, $i + 1);
        if ($status !== 'Lulus') {
            echo "Gagal $id $skenario: $aktual | $jejak\n";
        }
        $kasus[] = ['id' => $id, 'jalur' => $jalur, 'skenario' => $skenario, 'data' => $data, 'harapan' => $harapan, 'aktual' => $aktual, 'jejak' => $jejak, 'status' => $status];
    }
    $rank = peringkat($matriks);
    $kode4 = file("$akar/{$g['berkas']}");
    $sumber = [];
    foreach (array_merge([[$g['dari'], $g['sampai']]], $g['tambahan'] ?? []) as [$a, $b]) {
        for ($n = $a; $n <= $b; $n++) { $sumber[] = [$n, rtrim($kode4[$n - 1])]; }
        $sumber[] = null;
    }
    array_pop($sumber);
    $hasil[$kode] = array_diff_key($g, ['jalur' => 1]) + ['N' => $N, 'E' => $E, 'P' => $P, 'V' => $V, 'peringkat' => $rank, 'sumber' => $sumber, 'kasus' => $kasus];
    echo "$kode N=$N E=$E P=$P V(G)=$V jalur=" . count($kasus) . " independen=$rank\n";
}
file_put_contents(__DIR__ . '/hasil/whitebox.json', json_encode(['waktu' => date('Y-m-d H:i'), 'php' => PHP_VERSION,
    'commit' => trim((string) shell_exec('git -C ' . escapeshellarg($akar) . ' rev-parse --short HEAD')),
    'total' => $total, 'lulus' => $lulus, 'fungsi' => $hasil], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo "Total $total kasus, lulus $lulus, gagal " . ($total - $lulus) . "\n";
