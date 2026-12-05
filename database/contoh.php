<?php
/** Data contoh untuk mencoba aplikasi secara lokal. Dipanggil oleh bin/siapkan.php --demo. */
declare(strict_types=1);

if ((int) Database::nilai('SELECT COUNT(*) FROM pengguna') > 0) {
    echo "Data sudah ada, data contoh tidak ditambahkan. Pakai --ulang untuk memulai dari nol.\n";
    return;
}
$akun = require AKAR . '/database/akun-contoh.php';
$waktu = static fn (string $s) => date('Y-m-d H:i:s', strtotime($s));
$hash = Pengguna::hash($akun['kata_sandi']);

/** Gambar tiruan yang jelas bertanda contoh, bukan kartu atau foto asli. */
$gambar = static function (string $sub, string $baris1, string $baris2): string {
    $g = imagecreatetruecolor(640, 400);
    imagefill($g, 0, 0, imagecolorallocate($g, 232, 237, 240));
    $tinta = imagecolorallocate($g, 83, 100, 113);
    imagestring($g, 5, 40, 180, $baris1, $tinta);
    imagestring($g, 5, 40, 210, $baris2, $tinta);
    $nama = bin2hex(random_bytes(16)) . '.png';
    $jalur = Konfigurasi::penyimpanan($sub) . "/$nama";
    imagepng($g, $jalur);
    chmod($jalur, 0600);
    return $nama;
};

$id = [];
foreach ($akun['daftar'] as $kunci => $a) {
    $ktm = $a['status'] === 'MenungguVerifikasi' ? $gambar('ktm', 'DATA UJI - BUKAN KTM ASLI', "{$a['nim']} {$a['nama']}") : null;
    Database::jalankan('INSERT INTO pengguna (peran, nim, namaLengkap, email, kataSandiHash, fotoKtm, tanggalBergabung, statusAkun,
            alasanPenolakan, poinPelanggaran, suspendSampai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$a['peran'], $a['nim'], $a['nama'], $a['email'], $hash, $ktm, $waktu($a['bergabung']), $a['status'],
            $a['alasan'] ?? null, $a['poin'] ?? 0, isset($a['suspend']) ? $waktu($a['suspend']) : null]);
    $id[$kunci] = Database::idTerakhir();
}
foreach (['rizky' => ['Suspend', 3, 3, 'Melanggar ketentuan komunitas (poin pelanggaran 3)'], 'fajar' => ['NonaktifPermanen', 5, null, 'Spam berulang']] as $k => [$jenis, $poin, $hari, $alasan]) {
    Database::jalankan('INSERT INTO sanksi (idAkun, idAdmin, jenis, poinSaatDiberikan, jumlahHari, alasan, waktuMulai, waktuBerakhir) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id[$k], $id['admin'], $jenis, $poin, $hari, $alasan, sekarang(), $hari ? $waktu("+$hari days") : null]);
}

$pos = static function (string $oleh, string $teks, ?string $kat, bool $anonim, string $kapan, ?string $foto = null) use (&$id, $waktu): int {
    Database::jalankan('INSERT INTO postingan (idPembuat, teks, kategori, foto, anonim, waktuDibuat) VALUES (?, ?, ?, ?, ?, ?)',
        [$id[$oleh], $teks, $kat, $foto, $anonim, $waktu($kapan)]);
    return Database::idTerakhir();
};
$wifi = $pos('budi', 'Wifi kampus di perpustakaan sering terputus saat jam siang. Mohon ditindaklanjuti.', null, false, '-2 days');
$kunci = $pos('dimas', 'Menemukan kunci motor Honda di parkiran Gedung C. Hubungi saya kalau itu milikmu.', 'Kehilangan', true, '-5 hours');
$ac = $pos('rizky', 'AC di ruang B.204 sudah dua minggu tidak dingin. Mohon segera diperbaiki.', null, true, '-3 hours');
$kkn = $pos('admin', 'Pendaftaran Kuliah Kerja Nyata dibuka mulai 10 Desember 2026. Informasi lengkap ada di papan pengumuman fakultas.', 'InfoKampus', false, '-1 hour');
$dompet = $pos('rina', 'Kehilangan dompet hitam di sekitar Gedung A lantai 2. Di dalamnya ada KTM dan KTP. Mohon info jika ada yang menemukan.', 'Kehilangan', false, '-10 minutes', $gambar('foto', 'FOTO CONTOH', 'dompet hitam'));

foreach ([[$dompet, 'dimas', 'Tadi saya lihat ada dompet hitam di meja satpam Gedung A.', false, '-8 minutes'],
    [$dompet, 'sari', 'Coba tanyakan ke bagian kemahasiswaan juga.', true, '-6 minutes'],
    [$dompet, 'budi', 'Terima kasih infonya, saya cek sekarang.', false, '-2 minutes'],
    [$ac, 'budi', 'Setuju, ruang B.205 juga sama.', true, '-1 hour'],
    [$kkn, 'budi', 'Apakah ada syarat minimal SKS?', false, '-30 minutes']] as [$p, $oleh, $isi, $anonim, $kapan]) {
    Database::jalankan('INSERT INTO komentar (idPostingan, idPenulis, isi, anonim, waktuDibuat) VALUES (?, ?, ?, ?, ?)',
        [$p, $id[$oleh], $isi, $anonim, $waktu($kapan)]);
}
foreach ([[$ac, 'rina', 'Hoaks', 'Informasi tidak benar, AC sudah diperbaiki.'], [$ac, 'dimas', 'Lainnya', null], [$kunci, 'rina', 'Spam', null]] as [$p, $oleh, $alasan, $ket]) {
    Database::jalankan('INSERT INTO laporan (idPostingan, idPelapor, alasan, keterangan, waktuDilapor) VALUES (?, ?, ?, ?, ?)',
        [$p, $id[$oleh], $alasan, $ket, sekarang()]);
}
Database::jalankan('INSERT INTO komentar (idPostingan, idPenulis, isi, anonim, waktuDibuat, idInduk)
    SELECT idPostingan, ?, ?, 0, ?, idKomentar FROM komentar WHERE idPostingan = ? ORDER BY idKomentar LIMIT 1',
    [$id['rina'], 'Sudah saya cek, benar dompet saya. Terima kasih!', $waktu('-1 minute'), $dompet]);
Database::jalankan('INSERT INTO komentar (idPostingan, idPenulis, isi, anonim, waktuDibuat, idInduk, idDibalas)
    SELECT idPostingan, ?, ?, 0, ?, idInduk, idKomentar FROM komentar WHERE idInduk IS NOT NULL ORDER BY idKomentar LIMIT 1',
    [$id['dimas'], 'Syukurlah sudah ketemu.', sekarang()]);
foreach (Database::semua('SELECT k.idKomentar, k.idPostingan, p.idPembuat FROM komentar k JOIN postingan p ON p.idPostingan = k.idPostingan
    WHERE k.idPenulis <> p.idPembuat ORDER BY k.waktuDibuat') as $k) {
    Notifikasi::buat(JenisNotifikasi::KomentarBaru, (int) $k['idPembuat'], null, (int) $k['idPostingan'], (int) $k['idKomentar']);
}
foreach ([[$dompet, ['dimas' => 'Sedih', 'sari' => 'Sedih', 'budi' => 'Suka']], [$wifi, ['rina' => 'Marah', 'dimas' => 'Suka']], [$kkn, ['sari' => 'Suka']]] as [$p, $reaksi]) {
    foreach ($reaksi as $oleh => $jenis) {
        Database::jalankan('INSERT INTO dilihat (idPostingan, idPengguna, waktuDilihat) VALUES (?, ?, ?)', [$p, $id[$oleh], sekarang()]);
        Reaksi::pilih($p, $id[$oleh], JenisReaksi::from($jenis));
    }
}
echo "Data contoh ditambahkan. Akun contoh ada di database/akun-contoh.php\n";
