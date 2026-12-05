<?php
/**
 * Pengaturan email SMTP. Salin berkas ini menjadi config/smtp.php lalu isi. config/smtp.php tidak masuk Git.
 * Selama config/smtp.php belum ada atau 'host' kosong, email hanya disimulasikan di storage/surel/.
 * Uji pengiriman: php bin/tes-email.php alamat@tujuan.com
 *
 * Contoh Gmail: aktifkan Verifikasi 2 Langkah, buat App Password, lalu isi host smtp.gmail.com, port 587,
 * enkripsi 'tls', pengguna alamat Gmail, dan sandi berupa App Password (bukan kata sandi akun Google).
 */
return [
    'host'       => '',              // mis. smtp.gmail.com
    'port'       => 587,             // 587 untuk 'tls' (STARTTLS), 465 untuk 'ssl'
    'enkripsi'   => 'tls',           // 'tls' atau 'ssl'
    'pengguna'   => '',              // mis. nama@gmail.com
    'sandi'      => '',              // App Password
    'dari_email' => '',              // kosong berarti sama dengan 'pengguna'
    'dari_nama'  => 'MenfessHub',
];
