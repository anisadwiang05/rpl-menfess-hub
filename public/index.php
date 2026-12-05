<?php
declare(strict_types=1);

// Server bawaan PHP: biarkan berkas statis di folder publik dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $jalurStatis = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (in_array($jalurStatis, ['/assets/app.css', '/assets/app.js', '/assets/ikon.svg'], true)) {
        header('X-Content-Type-Options: nosniff');
        return false;
    }
}

require dirname(__DIR__) . '/src/bootstrap.php';

// [metode, pola, penangan, boleh saat wajib ganti sandi]
$rute = [
    ['GET', '/', [PostinganController::class, 'beranda']],
    ['GET', '/masuk', [AuthController::class, 'formMasuk'], 'tamu'],
    ['POST', '/masuk', [AuthController::class, 'masuk'], 'tamu'],
    ['POST', '/keluar', [AuthController::class, 'keluar'], 'bebas'],
    ['GET', '/daftar', [AuthController::class, 'formDaftar'], 'tamu'],
    ['POST', '/daftar', [AuthController::class, 'daftar'], 'tamu'],
    ['GET', '/daftar/berhasil', [AuthController::class, 'daftarBerhasil'], 'tamu'],
    ['GET', '/ajukan-ulang', [AuthController::class, 'formAjukanUlang'], 'tamu'],
    ['POST', '/ajukan-ulang', [AuthController::class, 'ajukanUlang'], 'tamu'],
    ['GET', '/lupa-sandi', [AuthController::class, 'formLupa'], 'tamu'],
    ['POST', '/lupa-sandi', [AuthController::class, 'lupa'], 'tamu'],
    ['GET', '/ganti-sandi', [AuthController::class, 'formGantiSandi'], 'bebas'],
    ['POST', '/ganti-sandi', [AuthController::class, 'gantiSandi'], 'bebas'],
    ['POST', '/postingan', [PostinganController::class, 'buat']],
    ['GET', '/postingan/(\d+)', [PostinganController::class, 'detail']],
    ['POST', '/postingan/(\d+)/edit', [PostinganController::class, 'edit']],
    ['POST', '/postingan/(\d+)/hapus', [PostinganController::class, 'hapus']],
    ['POST', '/postingan/(\d+)/komentar', [PostinganController::class, 'komentar']],
    ['POST', '/postingan/(\d+)/reaksi', [PostinganController::class, 'reaksi']],
    ['POST', '/postingan/(\d+)/lapor', [PostinganController::class, 'lapor']],
    ['POST', '/komentar/(\d+)/edit', [PostinganController::class, 'editKomentar']],
    ['POST', '/komentar/(\d+)/hapus', [PostinganController::class, 'hapusKomentar']],
    ['GET', '/komentar-saya', [PostinganController::class, 'komentarSaya']],
    ['GET', '/notifikasi', [NotifikasiController::class, 'daftar']],
    ['POST', '/notifikasi/(\d+)/buka', [NotifikasiController::class, 'buka']],
    ['POST', '/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua']],
    ['GET', '/profil', [ProfilController::class, 'tampil']],
    ['GET', '/profil/(\d+)', [ProfilController::class, 'tampil']],
    ['POST', '/profil/foto', [ProfilController::class, 'gantiFoto']],
    ['GET', '/media/foto/(\d+)', [MediaController::class, 'foto']],
    ['GET', '/media/profil/(\d+)', [MediaController::class, 'profil']],
    ['GET', '/admin', [AdminController::class, 'ringkasan']],
    ['GET', '/admin/verifikasi', [AdminController::class, 'verifikasi']],
    ['GET', '/admin/verifikasi/(\d+)', [AdminController::class, 'pendaftaran']],
    ['POST', '/admin/verifikasi/(\d+)', [AdminController::class, 'putuskanAkun']],
    ['GET', '/admin/ktm/(\d+)', [MediaController::class, 'ktm']],
    ['GET', '/admin/laporan', [AdminController::class, 'laporan']],
    ['GET', '/admin/laporan/(\d+)', [AdminController::class, 'detailLaporan']],
    ['POST', '/admin/laporan/(\d+)/keputusan', [AdminController::class, 'putuskanLaporan']],
    ['POST', '/admin/postingan/(\d+)/takedown', [AdminController::class, 'takedown']],
    ['GET', '/admin/identitas', [AdminController::class, 'tampilIdentitas']],
    ['POST', '/admin/postingan/(\d+)/pulihkan', [AdminController::class, 'batalTakedown']],
    ['POST', '/admin/komentar/(\d+)/takedown', [AdminController::class, 'takedownKomentar']],
    ['POST', '/admin/komentar/(\d+)/pulihkan', [AdminController::class, 'batalTakedownKomentar']],
    ['POST', '/admin/identitas', [AdminController::class, 'identitas']],
    ['GET', '/admin/akun', [AdminController::class, 'akunBersanksi']],
    ['POST', '/admin/akun/(\d+)/poin', [AdminController::class, 'tambahPoin']],
    ['POST', '/admin/akun/(\d+)/sanksi', [AdminController::class, 'sanksi']],
    ['POST', '/admin/akun/(\d+)/pulihkan', [AdminController::class, 'pulihkan']],
];

try {
    Keamanan::header();
    Sesi::mulai();
    $metode = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    $jalur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $jalur = $jalur === '/' ? '/' : rtrim($jalur, '/');
    foreach ($rute as $r) {
        [$m, $pola, $penangan] = $r;
        if ($m !== $metode || !preg_match('#^' . $pola . '$#D', $jalur, $cocok)) {
            continue;
        }
        if ($metode === 'POST') {
            Csrf::periksa();
        }
        $akses = $r[3] ?? 'masuk';
        $aku = Auth::pengguna();
        if ($akses === 'tamu' && $aku) {
            alihkan('/');
        }
        if ($akses === 'masuk') {
            if (!$aku) {
                alihkan('/masuk');
            }
            if ($aku->wajibGantiSandi()) {
                alihkan('/ganti-sandi');
            }
        }
        $penangan(...array_map('intval', array_slice($cocok, 1)));
        return;
    }
    throw new GalatHttp(404, 'Halaman tidak ditemukan.');
} catch (GalatHttp $ex) {
    tampilGalat($ex->status, $ex->getMessage());
} catch (Throwable $ex) {
    error_log((string) $ex);
    tampilGalat(500, 'Terjadi kesalahan pada server. Silakan coba lagi.');
}

function tampilGalat(int $status, string $pesan): void
{
    http_response_code($status);
    try {
        $aku = Auth::pengguna();
    } catch (Throwable) {
        $aku = null;
    }
    $data = ['judul' => $pesan === 'tidak-tersedia' ? 'Postingan' : 'Galat', 'status' => $status, 'pesan' => $pesan, 'aku' => $aku, 'menu' => ''];
    $data['aku'] = $aku;
    if ($aku && !$aku->wajibGantiSandi()) {
        Tampilan::tampil('bagian/galat', $data);
    } else {
        echo Tampilan::render('tata-auth', $data + ['isi' => Tampilan::render('bagian/galat', $data)]);
    }
}
