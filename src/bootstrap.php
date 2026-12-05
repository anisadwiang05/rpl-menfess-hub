<?php
declare(strict_types=1);

define('AKAR', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

spl_autoload_register(static function (string $kelas): void {
    foreach (['Core', 'Model', 'Controller'] as $dir) {
        $berkas = AKAR . "/src/$dir/$kelas.php";
        if (is_file($berkas)) {
            require $berkas;
            return;
        }
    }
});

require AKAR . '/src/Core/fungsi.php';
