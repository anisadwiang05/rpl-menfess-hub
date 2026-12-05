<?php
/** Server SMTP tiruan untuk uji: menerima satu sambungan lalu menulis seluruh perintah ke berkas. */
declare(strict_types=1);
[, $port, $catatan] = $argv;
$server = stream_socket_server("tcp://127.0.0.1:$port");
file_put_contents("$catatan.siap", '1');
$c = stream_socket_accept($server, 20);
fwrite($c, "220 tiruan\r\n");
$data = false;
while ($c && ($baris = fgets($c)) !== false) {
    file_put_contents($catatan, $baris, FILE_APPEND);
    if ($data) {
        if ($baris === ".\r\n") {
            $data = false;
            fwrite($c, "250 OK\r\n");
        }
        continue;
    }
    $p = strtoupper(substr($baris, 0, 4));
    if ($p === 'QUIT') {
        break;
    }
    $data = $p === 'DATA';
    fwrite($c, match ($p) {
        'EHLO' => "250-tiruan\r\n250 AUTH PLAIN\r\n",
        'AUTH' => "235 OK\r\n",
        'DATA' => "354 lanjut\r\n",
        default => "250 OK\r\n",
    });
}
