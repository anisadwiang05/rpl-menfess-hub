<?php
/** Menampilkan email simulasi terbaru: php bin/surel.php [jumlah] */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$berkas = glob(Konfigurasi::penyimpanan('surel') . '/*.txt') ?: [];
usort($berkas, static fn ($a, $b) => filemtime($a) <=> filemtime($b));
if (!$berkas) {
    exit("Belum ada email.\n");
}
foreach (array_slice($berkas, -max(1, (int) ($argv[1] ?? 3))) as $f) {
    echo str_repeat('-', 60), "\n", file_get_contents($f);
}
