<?php
/** Daftar test case black box. Dimuat oleh blackbox.php. */
declare(strict_types=1);

$a = static fn (int $n, string $c = 'a') => str_repeat($c, $n);

// ═════════════════════════ UC-01, UC-02: Pendaftaran ═════════════════════════
modul('REG', 'Pendaftaran dan Pengajuan Ulang (UC-01, UC-02)');
$urutNim = 0;
$daftar = static function (array $ubah = [], ?string $berkas = '') use ($tamu, $unggah, $png, &$urutNim): array {
    $urutNim++;
    $data = $ubah + ['nim' => sprintf('2088%05d', $urutNim), 'namaLengkap' => "Calon Nomor $urutNim", 'email' => "calon$urutNim@contoh.test", 'kataSandi' => 'rahasia-123'];
    if ($berkas !== null) {
        $data['fotoKtm'] = $unggah($berkas === '' ? $png : $berkas);
    }
    $sebelum = hitung('SELECT COUNT(*) FROM pengguna');
    $o = aksi($tamu(), '/daftar', $data, '/daftar');
    $d = hitung('SELECT COUNT(*) FROM pengguna') - $sebelum;
    return [$o, $d, $data, Pengguna::cariNim($data['nim'])];
};
$ditolakDaftar = static function (array $ubah, string $pesan, ?string $berkas = '') use ($daftar): Closure {
    return static function () use ($daftar, $ubah, $pesan, $berkas) {
        [$o, $d] = $daftar($ubah, $berkas);
        return [$o->status === 422 && $d === 0 && adaPesan($o, $pesan), "{$o->ringkas}; akun baru: $d"];
    };
};
$diterimaDaftar = static function (array $ubah, ?string $berkas = '') use ($daftar): Closure {
    return static function () use ($daftar, $ubah, $berkas) {
        [$o, $d, , $p] = $daftar($ubah, $berkas);
        $s = $p?->statusAkun()->value ?? '-';
        return [$o->lokasi === '/daftar/berhasil' && $d === 1 && $s === 'MenungguVerifikasi', "{$o->ringkas}; akun baru: $d, status $s"];
    };
};
$lk = 'Buka halaman Daftar, isi formulir sesuai data uji, tekan Daftar.';
$okD = 'Pendaftaran diterima; akun baru berstatus "Menunggu verifikasi".';
$tolakD = static fn (string $p) => "Ditolak (HTTP 422) dengan pesan \"$p\"; tidak ada akun baru.";

kasus('FR-01, FR-02, FR-04', 'Pendaftaran dengan seluruh isian valid', 'EP valid', 'NIM 9 angka, nama, email valid, kata sandi 11 karakter, KTM PNG', $lk, $okD, $diterimaDaftar([]));
kasus('FR-02, NFR-04', 'NIM dikosongkan', 'EP tidak valid', 'NIM = ""', $lk, $tolakD('NIM wajib diisi.'), $ditolakDaftar(['nim' => ''], 'NIM wajib diisi'));
kasus('FR-02, NFR-04', 'NIM mengandung huruf', 'EP tidak valid', 'NIM = "20A112345"', $lk, $tolakD('NIM berupa 6 sampai 20 angka.'), $ditolakDaftar(['nim' => '20A112345'], 'NIM berupa 6 sampai 20 angka'));
kasus('FR-02, BR-02', 'NIM sudah terdaftar', 'EP tidak valid', 'NIM = 202112345 (milik akun contoh)', $lk, $tolakD('NIM sudah terdaftar.'), $ditolakDaftar(['nim' => '202112345'], 'NIM sudah terdaftar'));
foreach ([5 => false, 6 => true, 20 => true, 21 => false] as $n => $ok) {
    $nim = substr(str_repeat('7', 30), 0, $n);
    kasus('FR-02, NFR-04', "Panjang NIM $n angka", 'BVA', "NIM = angka 7 sebanyak $n", $lk, $ok ? $okD : $tolakD('NIM berupa 6 sampai 20 angka.'),
        $ok ? $diterimaDaftar(['nim' => $nim]) : $ditolakDaftar(['nim' => $nim], 'NIM berupa 6 sampai 20 angka'));
}
kasus('FR-02', 'Nama lengkap dikosongkan', 'EP tidak valid', 'Nama = ""', $lk, $tolakD('Nama lengkap wajib diisi.'), $ditolakDaftar(['namaLengkap' => ''], 'Nama lengkap wajib diisi'));
kasus('FR-02, NFR-04', 'Nama lengkap 100 karakter', 'BVA', 'Nama = "a" × 100', $lk, $okD, $diterimaDaftar(['namaLengkap' => $a(100)]));
kasus('FR-02, NFR-04', 'Nama lengkap 101 karakter', 'BVA', 'Nama = "a" × 101', $lk, $tolakD('Nama lengkap maksimal 100 karakter dalam satu baris.'), $ditolakDaftar(['namaLengkap' => $a(101)], 'maksimal 100 karakter'));
kasus('FR-02', 'Email dikosongkan', 'EP tidak valid', 'Email = ""', $lk, $tolakD('Email wajib diisi.'), $ditolakDaftar(['email' => ''], 'Email wajib diisi'));
kasus('FR-02', 'Format email salah', 'EP tidak valid', 'Email = "budi.contoh.test"', $lk, $tolakD('Format email tidak valid.'), $ditolakDaftar(['email' => 'budi.contoh.test'], 'Format email tidak valid'));
foreach ([7 => false, 8 => true, 72 => true, 73 => false] as $n => $ok) {
    $pesan = $n < 8 ? 'Kata sandi minimal 8 karakter.' : 'Kata sandi maksimal 72 karakter.';
    kasus('FR-02, NFR-05', "Panjang kata sandi $n karakter", 'BVA', "Kata sandi = \"k\" × $n", $lk, $ok ? $okD : $tolakD($pesan),
        $ok ? $diterimaDaftar(['kataSandi' => $a($n, 'k')]) : $ditolakDaftar(['kataSandi' => $a($n, 'k')], rtrim($pesan, '.')));
}
kasus('FR-02', 'Foto KTM tidak diunggah', 'EP tidak valid', 'Tanpa berkas KTM', $lk, $tolakD('Foto KTM wajib diunggah (JPG atau PNG, maksimal 2 MB).'), $ditolakDaftar([], 'Foto KTM wajib', null));
kasus('FR-02, NFR-23', 'Foto KTM berformat JPG', 'EP valid', 'Berkas JPG', $lk, $okD, $diterimaDaftar([], $jpg));
kasus('FR-02, NFR-23', 'Foto KTM berformat GIF', 'EP tidak valid', 'Berkas GIF', $lk, $tolakD('Foto KTM harus JPG atau PNG, maksimal 2 MB.'), $ditolakDaftar([], 'Foto KTM harus JPG atau PNG', $gif));
kasus('FR-02, NFR-23', 'Berkas bukan gambar berekstensi .jpg', 'EP tidak valid', 'Berkas teks berisi kode PHP bernama palsu.jpg', $lk, $tolakD('Foto KTM harus JPG atau PNG, maksimal 2 MB.'), $ditolakDaftar([], 'Foto KTM harus JPG atau PNG', $palsu));
kasus('FR-02, NFR-23', 'Ukuran KTM tepat 2 MB', 'BVA', 'PNG 2.097.152 byte', $lk, $okD, $diterimaDaftar([], $pas));
kasus('FR-02, NFR-23', 'Ukuran KTM 2 MB lebih 1 byte', 'BVA', 'PNG 2.097.153 byte', $lk, $tolakD('Foto KTM harus JPG atau PNG, maksimal 2 MB.'), $ditolakDaftar([], 'maksimal 2 MB', $lebih));
kasus('FR-01, NFR-05, NFR-08', 'Penyimpanan kata sandi dan foto KTM', 'EP valid', 'Pendaftaran valid', 'Daftar, lalu periksa basis data dan folder penyimpanan.', 'Kata sandi tersimpan sebagai hash; KTM tersimpan di luar folder publik dengan nama acak.', static function () use ($daftar, $akar, $penyimpanan) {
    [, , $d, $p] = $daftar();
    $hash = (string) Database::nilai('SELECT kataSandiHash FROM pengguna WHERE nim = ?', [$d['nim']]);
    $f = (string) $p->fotoKtm();
    $luar = is_file("$penyimpanan/ktm/$f") && !is_file("$akar/public/ktm/$f");
    return [str_starts_with($hash, '$argon2id$') && !str_contains($hash, 'rahasia-123') && $luar && preg_match('/^[a-f0-9]{32}\.png$/', $f) === 1,
        'Hash berawalan ' . substr($hash, 0, 10) . "; nama berkas KTM $f; berada di folder penyimpanan di luar public: " . ya($luar)];
});

$ajukan = static function (array $ubah = [], bool $denganKtm = true) use ($masuk, $unggah, $png): array {
    $c = akunBaru('Ditolak');
    Database::jalankan("UPDATE pengguna SET alasanPenolakan = 'Foto KTM tidak terbaca' WHERE idPengguna = ?", [$c->idPengguna()]);
    $k = $masuk($c);
    $masukIsi = $k->isi;
    $data = $ubah + ['namaLengkap' => $c->namaLengkap(), 'email' => $c->email(), 'kataSandi' => ''];
    if ($denganKtm) {
        $data['fotoKtm'] = $unggah($png);
    }
    $o = aksi($k, '/ajukan-ulang', $data, '/ajukan-ulang');
    return [$o, Pengguna::cari($c->idPengguna()), $masukIsi, $c];
};
kasus('FR-05, FR-06', 'Akun ditolak mengajukan ulang dengan KTM baru', 'EP valid', 'Akun berstatus Ditolak, KTM PNG', 'Login, baca alasan penolakan, tekan Ajukan Ulang, unggah KTM, kirim.', 'Alasan penolakan tampil; pengajuan diterima pada akun yang sama dengan status "Menunggu verifikasi".', static function () use ($ajukan) {
    $jml = hitung('SELECT COUNT(*) FROM pengguna');
    [$o, $p, $isi] = $ajukan();
    $tambah = hitung('SELECT COUNT(*) FROM pengguna') - $jml - 1;
    return [str_contains($isi, 'Foto KTM tidak terbaca') && $o->lokasi === '/daftar/berhasil' && $p->statusAkun() === StatusAkun::MenungguVerifikasi && $tambah === 0,
        'Alasan tampil saat login: ' . ya(str_contains($isi, 'Foto KTM tidak terbaca')) . "; {$o->ringkas}; status {$p->statusAkun()->value}; akun tambahan: $tambah"];
});
kasus('FR-05, FR-02', 'Pengajuan ulang tanpa foto KTM', 'EP tidak valid', 'Akun Ditolak, tanpa berkas', 'Buka Ajukan Ulang, kirim tanpa foto KTM.', 'Ditolak dengan pesan foto KTM wajib; status tetap "Ditolak".', static function () use ($ajukan) {
    [$o, $p] = $ajukan([], false);
    return [$o->status === 422 && adaPesan($o, 'Foto KTM wajib') && $p->statusAkun() === StatusAkun::Ditolak, "{$o->ringkas}; status {$p->statusAkun()->value}"];
});
kasus('FR-05', 'Akun yang tidak ditolak membuka Ajukan Ulang', 'EP tidak valid', 'Tamu tanpa sesi penolakan', 'Buka alamat /ajukan-ulang secara langsung.', 'Dialihkan ke halaman Masuk.', static function () use ($tamu) {
    $o = buka($tamu(), '/ajukan-ulang');
    return [$o->status === 303 && $o->lokasi === '/masuk', $o->ringkas];
});

// ═════════════════════════ UC-03: Verifikasi ═════════════════════════
modul('VER', 'Verifikasi Akun (UC-03)');
$calonBaru = static function () use ($daftar): Anggota {
    return $daftar()[3];
};
$putus = static function (Anggota $c, string $keputusan, string $alasan = '') use ($masuk): array {
    $o = aksi($masuk('201911001'), "/admin/verifikasi/{$c->idPengguna()}", ['keputusan' => $keputusan, 'alasan' => $alasan]);
    return [$o, Pengguna::cari($c->idPengguna())];
};
kasus('FR-03, NFR-08', 'Admin melihat daftar akun menunggu beserta foto KTM', 'EP valid', 'Satu pendaftaran baru', 'Login Admin, buka Panel Admin tab Verifikasi, buka foto KTM.', 'Pendaftar tampil pada daftar dan foto KTM dapat dibuka Admin.', static function () use ($calonBaru, $masuk) {
    $c = $calonBaru();
    $k = $masuk('201911001');
    $d = buka($k, '/admin/verifikasi');
    $ada = str_contains($d->isi, $c->namaLengkap());
    $k->buka("/admin/ktm/{$c->idPengguna()}");
    return [$ada && $k->status === 200, 'Nama pendaftar tampil: ' . ya($ada) . "; buka KTM: HTTP {$k->status}"];
});
kasus('NFR-06, NFR-08', 'Anggota mencoba membuka foto KTM dan daftar verifikasi', 'EP tidak valid', 'Sesi Anggota', 'Login Anggota, buka /admin/ktm/{id} dan /admin/verifikasi.', 'Keduanya ditolak (HTTP 403).', static function () use ($calonBaru, $masuk) {
    $c = $calonBaru();
    $k = $masuk('202112345');
    $x = $k->buka("/admin/ktm/{$c->idPengguna()}")->status;
    $y = $k->buka('/admin/verifikasi')->status;
    return [$x === 403 && $y === 403, "KTM: HTTP $x; daftar verifikasi: HTTP $y"];
});
kasus('FR-03, FR-04, FR-39', 'Admin menyetujui akun', 'EP valid', 'Keputusan = setuju', 'Pada detail pendaftaran, tekan Setujui.', 'Status "Terverifikasi", foto KTM dihapus, email hasil dan notifikasi HasilVerifikasi dibuat.', static function () use ($calonBaru, $putus, $surel, $penyimpanan) {
    $c = $calonBaru();
    $f = "$penyimpanan/ktm/{$c->fotoKtm()}";
    [$o, $p] = $putus($c, 'setuju');
    clearstatcache();
    $hapus = !is_file($f) && $p->fotoKtm() === null;
    $em = str_contains($surel($c->email()), 'sudah disetujui');
    $n = hitung("SELECT COUNT(*) FROM notifikasi WHERE idPenerima = ? AND jenis = 'HasilVerifikasi'", [$c->idPengguna()]);
    return [$p->statusAkun() === StatusAkun::Terverifikasi && $hapus && $em && $n === 1, "{$o->ringkas}; status {$p->statusAkun()->value}; KTM terhapus: " . ya($hapus) . '; email persetujuan: ' . ya($em) . "; notifikasi: $n"];
});
kasus('FR-03', 'Penolakan tanpa alasan', 'BVA (0 karakter)', 'Keputusan = tolak, alasan = ""', 'Tekan Tolak tanpa mengisi alasan.', 'Ditolak dengan pesan alasan wajib; status tetap menunggu.', static function () use ($calonBaru, $putus) {
    [$o, $p] = $putus($calonBaru(), 'tolak', '');
    return [$o->status === 422 && adaPesan($o, 'Alasan penolakan wajib diisi') && $p->statusAkun() === StatusAkun::MenungguVerifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}"];
});
kasus('FR-03, NFR-10', 'Penolakan dengan alasan hanya spasi', 'EP tidak valid', 'Alasan = "     "', 'Tolak dengan alasan berisi spasi.', 'Spasi dipangkas sehingga ditolak sebagai alasan kosong.', static function () use ($calonBaru, $putus) {
    [$o, $p] = $putus($calonBaru(), 'tolak', '     ');
    return [$o->status === 422 && $p->statusAkun() === StatusAkun::MenungguVerifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}"];
});
foreach ([1 => true, 500 => true, 501 => false] as $n => $ok) {
    kasus('FR-03, FR-04', "Alasan penolakan $n karakter", 'BVA', "Alasan = \"x\" × $n", 'Tolak pendaftaran dengan alasan tersebut.',
        $ok ? 'Status "Ditolak"; foto KTM dihapus; email memuat alasan.' : 'Ditolak: alasan maksimal 500 karakter; status tetap menunggu.',
        static function () use ($calonBaru, $putus, $surel, $a, $n, $ok) {
            $c = $calonBaru();
            [$o, $p] = $putus($c, 'tolak', $a($n, 'x'));
            if ($ok) {
                $em = str_contains($surel($c->email()), 'Alasan: ' . $a($n, 'x'));
                return [$p->statusAkun() === StatusAkun::Ditolak && $p->fotoKtm() === null && $em, "{$o->ringkas}; status {$p->statusAkun()->value}; fotoKtm kosong: " . ya($p->fotoKtm() === null) . '; email memuat alasan: ' . ya($em)];
            }
            return [$o->status === 422 && adaPesan($o, 'maksimal 500') && $p->statusAkun() === StatusAkun::MenungguVerifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}"];
        });
}
kasus('FR-03', 'Akun yang sudah diputuskan diputuskan lagi', 'EP tidak valid', 'Akun sudah Terverifikasi', 'Setujui akun, lalu kirim keputusan Tolak untuk akun yang sama.', 'Keputusan kedua tidak diterapkan.', static function () use ($calonBaru, $putus) {
    $c = $calonBaru();
    $putus($c, 'setuju');
    [$o, $p] = $putus($c, 'tolak', 'berubah pikiran');
    return [$p->statusAkun() === StatusAkun::Terverifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}"];
});

// ═════════════════════════ UC-04, UC-05: Login dan Logout ═════════════════════════
modul('LOG', 'Login, Logout, dan Sesi (UC-04, UC-05)');
$coba = static function (string $nim, string $sandi) use ($tamu): object {
    $k = $tamu();
    $o = aksi($k, '/masuk', ['nim' => $nim, 'kataSandi' => $sandi], '/masuk');
    $o->klien = $k;
    return $o;
};
$netral = 'NIM atau kata sandi salah';
$ll = 'Buka halaman Masuk, isi NIM dan kata sandi, tekan Masuk.';
foreach ([['202112345', 'Anggota'], ['201911001', 'Admin']] as [$nim, $peran]) {
    kasus('FR-06', "Login $peran terverifikasi dengan data benar", 'EP valid', "NIM $nim, kata sandi benar", $ll, 'Berhasil masuk dan dialihkan ke Beranda.', static function () use ($coba, $nim) {
        $o = $coba($nim, sandiUji());
        return [$o->status === 303 && $o->lokasi === '/', $o->ringkas];
    });
}
foreach ([['NIM benar, kata sandi salah', '202112345', 'salah-sekali'], ['NIM tidak terdaftar', '999999999', 'rahasia-123'], ['NIM kosong', '', 'rahasia-123'], ['Kata sandi kosong', '202112345', ''], ['Upaya injeksi SQL pada NIM', "' OR '1'='1", 'x']] as [$s, $nim, $sandi]) {
    kasus(str_contains($s, 'injeksi') ? 'FR-06, NFR-10, NFR-21' : 'FR-06, NFR-20', $s, 'EP tidak valid', 'NIM = "' . $nim . '"; kata sandi ' . ($sandi === '' ? 'kosong' : 'sesuai skenario'), $ll, "Tidak masuk; pesan netral \"$netral\".", static function () use ($coba, $nim, $sandi, $netral) {
        $o = $coba($nim, $sandi);
        return [$o->status === 200 && adaPesan($o, $netral), $o->ringkas];
    });
}
foreach ([['MenungguVerifikasi', '202112888', 'Menunggu verifikasi'], ['Ditolak', '202314220', 'Pendaftaran Anda ditolak'], ['Suspend', '202011455', 'Akun ditangguhkan sampai'], ['Nonaktif', '202010777', 'Akun dinonaktifkan']] as [$st, $nim, $pesan]) {
    kasus('FR-06, BR-01', "Login akun berstatus $st", 'EP (kelas status akun)', "NIM $nim, kata sandi benar", $ll, "Tidak masuk; pesan memuat \"$pesan\".", static function () use ($coba, $nim, $pesan) {
        $o = $coba($nim, sandiUji());
        $dalam = $o->klien->buka('/')->status;
        return [adaPesan($o, $pesan) && $dalam === 303, "{$o->ringkas}; akses Beranda sesudahnya: HTTP $dalam"];
    });
}
kasus('FR-06, NFR-20', 'Status akun tidak diungkap bila kata sandi salah', 'EP tidak valid', 'NIM akun nonaktif, kata sandi salah', $ll, "Hanya pesan netral \"$netral\".", static function () use ($coba, $netral) {
    $o = $coba('202010777', 'salah-sekali');
    return [adaPesan($o, $netral) && !adaPesan($o, 'dinonaktifkan'), $o->ringkas];
});
kasus('FR-06, FR-32', 'Suspend yang masa berlakunya sudah habis', 'BVA (waktu berakhir terlewat)', 'Akun Suspend, suspendSampai = sekarang − 5 detik', $ll, 'Dapat masuk; status kembali "Terverifikasi".', static function () use ($coba) {
    $p = akunBaru('Suspend');
    Database::jalankan('UPDATE pengguna SET suspendSampai = ? WHERE idPengguna = ?', [date('Y-m-d H:i:s', time() - 5), $p->idPengguna()]);
    $o = $coba($p->nim(), sandiUji());
    $s = Pengguna::cari($p->idPengguna())->statusAkun()->value;
    return [$o->lokasi === '/' && $s === 'Terverifikasi', "{$o->ringkas}; status $s"];
});
kasus('NFR-20', 'Percobaan login ke-5 pada satu NIM', 'BVA', '4 kali sandi salah, lalu percobaan ke-5 dengan sandi salah', 'Ulangi login salah pada NIM yang sama.', 'Percobaan ke-5 masih diproses (pesan netral).', static function () use ($coba, $netral) {
    $p = akunBaru();
    for ($i = 0; $i < 4; $i++) { $coba($p->nim(), 'salah-sekali'); }
    $o = $coba($p->nim(), 'salah-sekali');
    return [$o->status === 200 && adaPesan($o, $netral), $o->ringkas];
});
kasus('NFR-20', 'Percobaan login ke-6 pada satu NIM', 'BVA', '5 kali sandi salah, lalu percobaan ke-6 dengan sandi benar', 'Ulangi login salah 5 kali, lalu login dengan sandi benar.', 'Diblokir sementara (HTTP 429).', static function () use ($coba) {
    $p = akunBaru();
    for ($i = 0; $i < 5; $i++) { $coba($p->nim(), 'salah-sekali'); }
    $o = $coba($p->nim(), sandiUji());
    return [$o->status === 429, $o->ringkas];
});
kasus('NFR-20', 'Percobaan login ke-21 dari satu alamat IP', 'BVA', '20 percobaan dengan NIM berbeda, lalu percobaan ke-21', 'Login salah dengan NIM berganti-ganti.', 'Percobaan ke-20 diproses, percobaan ke-21 diblokir (HTTP 429).', static function () use ($coba) {
    for ($i = 1; $i <= 19; $i++) { $coba("6000000$i", 'x'); }
    $x = $coba('600000020', 'x')->status;
    $y = $coba('600000021', 'x')->status;
    return [$x === 200 && $y === 429, "Percobaan ke-20: HTTP $x; ke-21: HTTP $y"];
});
kasus('FR-06', 'NIM lebih panjang satu karakter daripada NIM 20 angka yang terdaftar', 'BVA', 'Akun ber-NIM 20 angka; login dengan 20 angka tersebut + "9" dan sandi benar', $ll, "Ditolak dengan pesan \"$netral\" karena NIM tidak sama.", static function () use ($coba, $netral) {
    $p = akunBaru('Terverifikasi', 0, '55555555555555555555');
    $o = $coba($p->nim() . '9', sandiUji());
    return [$o->status === 200 && adaPesan($o, $netral), "NIM 21 karakter dengan sandi benar: {$o->ringkas}"];
});
kasus('FR-07', 'Logout mengakhiri sesi', 'EP valid', 'Sesi Anggota aktif', 'Tekan Keluar, konfirmasi, lalu buka Beranda.', 'Sesi berakhir; Beranda mengalihkan ke halaman Masuk.', static function () use ($masuk) {
    $k = $masuk(akunBaru());
    $o = aksi($k, '/keluar');
    $s = $k->buka('/')->status;
    return [adaPesan($o, 'Anda sudah keluar') && $s === 303 && $k->lokasi() === '/masuk', "{$o->ringkas}; buka Beranda: HTTP $s ke {$k->lokasi()}"];
});
kasus('NFR-19', 'Atribut cookie dan pembaruan ID sesi', 'EP valid', 'Login Anggota', 'Periksa header Set-Cookie; bandingkan ID sesi sebelum login, sesudah login, dan sesudah logout.', 'Cookie HttpOnly, Secure, SameSite=Lax; ID sesi berganti saat login dan logout.', static function () use ($tamu) {
    $k = $tamu();
    $k->buka('/masuk');
    $ck = preg_match('/Set-Cookie: menfesshub=.*secure.*httponly.*samesite=lax/i', $k->kepala) === 1;
    $s1 = $k->idSesi();
    $k->kirim('/masuk', ['nim' => '202112345', 'kataSandi' => sandiUji()], '/masuk');
    $s2 = $k->idSesi();
    $k->kirim('/keluar');
    $s3 = $k->idSesi();
    return [$ck && $s1 !== $s2 && $s2 !== $s3, 'Atribut lengkap: ' . ya($ck) . '; ID berganti saat login: ' . ya($s1 !== $s2) . ', saat logout: ' . ya($s2 !== $s3)];
});
foreach ([1790 => true, 1810 => false] as $detik => $aktif) {
    kasus('NFR-09', "Sesi diam selama $detik detik", 'BVA (batas 30 menit)', "aktifTerakhir = sekarang − $detik detik", 'Login, mundurkan waktu aktivitas terakhir pada berkas sesi, buka Beranda.', $aktif ? 'Sesi masih berlaku (HTTP 200).' : 'Sesi berakhir; dialihkan ke Masuk.', static function () use ($masuk, $penyimpanan, $detik, $aktif) {
        $k = $masuk(akunBaru());
        $f = "$penyimpanan/sesi/sess_" . $k->idSesi();
        file_put_contents($f, preg_replace('/aktifTerakhir\|i:\d+;/', 'aktifTerakhir|i:' . (time() - $detik) . ';', file_get_contents($f)));
        $o = buka($k, '/');
        return [$aktif ? $o->status === 200 : ($o->status === 303 && $o->lokasi === '/masuk'), $o->ringkas];
    });
}

// ═════════════════════════ UC-06: Reset kata sandi ═════════════════════════
modul('RST', 'Reset Kata Sandi (UC-06)');
$minta = static fn (string $nim) => aksi($tamu(), '/lupa-sandi', ['nim' => $nim], '/lupa-sandi');
$sementara = static function (Anggota $p) use ($minta, $surel): string {
    $minta($p->nim());
    preg_match_all('/sementara Anda: (\S+)/', $surel($p->email()), $m);
    return end($m[1]) ?: '';
};
kasus('FR-08, NFR-20', 'Permintaan reset untuk NIM terdaftar', 'EP valid', 'NIM akun aktif', 'Buka Lupa Kata Sandi, isi NIM, kirim.', 'Pesan netral; kata sandi sementara dikirim lewat email dan disimpan sebagai hash.', static function () use ($minta, $surel) {
    $p = akunBaru();
    $o = $minta($p->nim());
    preg_match('/sementara Anda: (\S+)/', $surel($p->email()), $m);
    $h = (string) Database::nilai('SELECT sandiSementaraHash FROM pengguna WHERE idPengguna = ?', [$p->idPengguna()]);
    $ok = isset($m[1]) && $h !== '' && !str_contains($h, $m[1]);
    return [adaPesan($o, 'Jika NIM terdaftar') && $ok, "{$o->ringkas}; email berisi sandi sementara " . ya(isset($m[1])) . ' (panjang ' . strlen($m[1] ?? '') . '), disimpan sebagai hash ' . ya($ok)];
});
kasus('FR-08, NFR-20', 'Permintaan reset untuk NIM tidak terdaftar', 'EP tidak valid', 'NIM = 777777777', 'Kirim permintaan reset.', 'Pesan sama dengan NIM terdaftar; tidak ada email.', static function () use ($minta, $penyimpanan) {
    $n = count(glob("$penyimpanan/surel/*.txt") ?: []);
    $o = $minta('777777777');
    $d = count(glob("$penyimpanan/surel/*.txt") ?: []) - $n;
    return [adaPesan($o, 'Jika NIM terdaftar') && $d === 0, "{$o->ringkas}; email baru: $d"];
});
kasus('FR-08', 'NIM dikosongkan', 'EP tidak valid', 'NIM = ""', 'Kirim formulir kosong.', 'Pesan "NIM wajib diisi."', static function () use ($minta) {
    $o = $minta('');
    return [adaPesan($o, 'NIM wajib diisi'), $o->ringkas];
});
kasus('NFR-20', 'Permintaan reset ke-4 untuk satu NIM dalam 15 menit', 'BVA', '4 permintaan beruntun', 'Kirim permintaan reset empat kali.', 'Permintaan ke-3 diterima, ke-4 diblokir (HTTP 429).', static function () use ($minta) {
    $p = akunBaru();
    $minta($p->nim()); $minta($p->nim());
    $x = $minta($p->nim())->status;
    $y = $minta($p->nim())->status;
    return [$x === 200 && $y === 429, "Ke-3: HTTP $x; ke-4: HTTP $y"];
});
kasus('FR-08', 'Login dengan sandi sementara wajib mengganti sandi', 'EP valid', 'Sandi sementara yang baru dikirim', 'Login dengan sandi sementara, lalu coba buka Beranda dan Komentar Saya.', 'Dialihkan ke halaman Ganti Kata Sandi; halaman lain tidak dapat dibuka.', static function () use ($sementara, $masuk) {
    $p = akunBaru();
    $k = $masuk($p, $sementara($p));
    $l = $k->lokasi();
    $x = $k->buka('/')->lokasi();
    $y = $k->buka('/komentar-saya')->lokasi();
    return [$l === '/ganti-sandi' && $x === '/ganti-sandi' && $y === '/ganti-sandi', "Setelah login ke $l; Beranda ke $x; Komentar Saya ke $y"];
});
$ganti = static function (callable $isi) use ($sementara, $masuk): array {
    $p = akunBaru();
    $s = $sementara($p);
    $k = $masuk($p, $s);
    $data = $isi($s) + ['kataSementara' => $s];
    $data += ['ulangi' => $data['kataBaru']];
    return [aksi($k, '/ganti-sandi', $data, '/ganti-sandi'), $p, $s];
};
foreach ([7 => false, 8 => true] as $n => $ok) {
    kasus('FR-08, FR-02', "Kata sandi baru $n karakter", 'BVA', "Kata sandi baru = \"n\" × $n", 'Pada halaman Ganti Kata Sandi, isi dan simpan.', $ok ? 'Berhasil diganti; sandi baru dapat dipakai login.' : 'Ditolak: minimal 8 karakter.', static function () use ($ganti, $masuk, $a, $n, $ok) {
        [$o, $p] = $ganti(static fn () => ['kataBaru' => $a($n, 'n')]);
        if ($ok) {
            $l = $masuk($p, $a($n, 'n'))->lokasi();
            return [$o->lokasi === '/' && $l === '/', "{$o->ringkas}; login dengan sandi baru ke $l"];
        }
        return [$o->status === 422 && adaPesan($o, 'minimal 8'), $o->ringkas];
    });
}
kasus('FR-08', 'Kata sandi baru sama dengan sandi sementara', 'EP tidak valid', 'Kata sandi baru = sandi sementara', 'Simpan sandi baru yang sama.', 'Ditolak: harus berbeda.', static function () use ($ganti) {
    [$o] = $ganti(static fn (string $s) => ['kataBaru' => $s]);
    return [$o->status === 422 && adaPesan($o, 'harus berbeda'), $o->ringkas];
});
kasus('FR-08', 'Ulangan kata sandi tidak sama', 'EP tidak valid', 'Kata sandi baru dan ulangan berbeda', 'Simpan.', 'Ditolak: ulangan tidak sama.', static function () use ($ganti) {
    [$o] = $ganti(static fn () => ['kataBaru' => 'sandi-baru-1', 'ulangi' => 'sandi-baru-2']);
    return [$o->status === 422 && adaPesan($o, 'tidak sama'), $o->ringkas];
});
kasus('FR-08, NFR-20', 'Sandi sementara kedaluwarsa', 'BVA (masa berlaku terlewat)', 'Masa berlaku dimundurkan menjadi sekarang − 1 detik', 'Login dengan sandi sementara tersebut.', 'Tidak dapat masuk.', static function () use ($sementara, $coba, $netral) {
    $p = akunBaru();
    $s = $sementara($p);
    Database::jalankan('UPDATE pengguna SET sandiSementaraBerlakuSampai = ? WHERE idPengguna = ?', [date('Y-m-d H:i:s', time() - 1), $p->idPengguna()]);
    $o = $coba($p->nim(), $s);
    return [$o->status === 200 && adaPesan($o, $netral), $o->ringkas];
});

kasus('FR-08', 'Permintaan reset dengan NIM lebih panjang satu karakter daripada NIM 20 angka yang terdaftar', 'BVA', 'Akun ber-NIM 20 angka; minta reset dengan 20 angka tersebut + "9"', 'Buka Lupa Kata Sandi, isi NIM, kirim.', 'Pesan netral; tidak ada email dan tidak ada sandi sementara untuk akun 20 angka tersebut.', static function () use ($minta, $penyimpanan) {
    $p = akunBaru(nim: str_repeat('6', 20));
    $n = count(glob("$penyimpanan/surel/*.txt") ?: []);
    $o = $minta($p->nim() . '9');
    $d = count(glob("$penyimpanan/surel/*.txt") ?: []) - $n;
    $h = Database::nilai('SELECT sandiSementaraHash FROM pengguna WHERE idPengguna = ?', [$p->idPengguna()]);
    return [adaPesan($o, 'Jika NIM terdaftar') && $d === 0 && !$h, "{$o->ringkas}; email baru: $d; sandi sementara dibuat: " . ya((bool) $h)];
});

// ═════════════════════════ UC-07, UC-08: Feed ═════════════════════════
modul('FED', 'Feed dan Filter Kategori (UC-07, UC-08)');
Database::jalankan('DELETE FROM postingan');
$penulis = akunBaru();
$pembaca = akunBaru();
$pos = static function (Anggota $oleh, string $teks, bool $anonim = false, string $kat = '') : Postingan {
    return $oleh->buatPostingan($teks, $kat, null, $anonim);
};
$artikel = static fn (string $html) => substr_count($html, '<article class="pos ');
kasus('FR-09', 'Urutan feed terbaru di atas', 'EP valid', 'Dua postingan berurutan', 'Buat postingan A lalu B, buka Beranda.', 'B tampil di atas A.', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $pos($penulis, 'URUTAN-LAMA'); $pos($penulis, 'URUTAN-BARU');
    $h = $masuk($pembaca)->buka('/')->isi;
    $x = strpos($h, 'URUTAN-BARU'); $y = strpos($h, 'URUTAN-LAMA');
    return [$x !== false && $y !== false && $x < $y, 'Postingan terbaru tampil lebih dulu: ' . ya($x < $y)];
});
$pos($penulis, 'ISI-HILANG', false, 'Kehilangan');
$pos($penulis, 'ISI-INFO', false, 'InfoKampus');
$pos($penulis, 'ISI-UMUM');
foreach ([['', 'Semua', [1, 1, 1]], ['Kehilangan', 'Kehilangan', [1, 0, 0]], ['InfoKampus', 'Info Kampus', [0, 1, 0]], ['TidakAda', 'nilai filter tidak dikenal', [1, 1, 1]]] as [$q, $nama, $h]) {
    kasus('FR-11', "Filter kategori: $nama", $q === 'TidakAda' ? 'EP tidak valid' : 'EP valid', 'Parameter kategori = "' . $q . '"', 'Pilih tab filter pada Beranda.', $q === 'TidakAda' ? 'Diperlakukan sebagai Semua tanpa galat.' : "Hanya postingan yang sesuai tab $nama yang tampil.", static function () use ($masuk, $pembaca, $q, $h) {
        $k = $masuk($pembaca)->buka('/' . ($q === '' ? '' : "?kategori=$q"));
        $ada = array_map(static fn ($t) => (int) str_contains($k->isi, $t), ['ISI-HILANG', 'ISI-INFO', 'ISI-UMUM']);
        return [$k->status === 200 && $ada === $h, "HTTP {$k->status}; tampil Kehilangan=$ada[0], Info Kampus=$ada[1], tanpa kategori=$ada[2]"];
    });
}
kasus('FR-10, FR-18, FR-56', 'Informasi pada kartu postingan di feed', 'EP valid', 'Postingan Admin tidak anonim berkategori Info Kampus dengan 1 komentar', 'Buka Beranda.', 'Kartu memuat nama, lencana "Admin", kategori, waktu, teks, jumlah komentar, dan jumlah dilihat.', static function () use ($pos, $penulis, $masuk, $pembaca) {
    $p = $pos(admin(), 'KARTU-ADMIN', false, 'InfoKampus');
    $penulis->tambahKomentar($p, 'satu', false);
    preg_match('#<article class="pos .*?KARTU-ADMIN.*?</article>#s', $masuk($pembaca)->buka('/')->isi, $m);
    $t = $m[0] ?? '';
    $c = ['nama' => str_contains($t, 'Nadia Pratama'), 'lencana Admin' => str_contains($t, 'lencana admin'), 'kategori' => str_contains($t, 'Info Kampus'), 'waktu' => str_contains($t, 'baru saja'), 'jumlah komentar 1' => (bool) preg_match('#aria-label="Komentar">.*?1</a>#s', $t), 'jumlah dilihat' => str_contains($t, 'Dilihat 0 orang')];
    $kurang = array_keys(array_filter($c, static fn ($v) => !$v));
    return [!$kurang, $kurang ? 'Tidak tampil: ' . implode(', ', $kurang) : 'Seluruh unsur kartu tampil: ' . implode(', ', array_keys($c))];
});
kasus('FR-12, NFR-06', 'Menu sidebar Anggota dan Admin', 'EP (kelas peran)', 'Sesi Anggota dan sesi Admin', 'Buka Beranda dengan masing-masing akun.', 'Menu Beranda, Notifikasi, Komentar Saya, Profil tampil; Panel Admin hanya bagi Admin.', static function () use ($masuk, $pembaca) {
    $nav = static function (string $h): array { preg_match('#<nav aria-label="Menu utama">(.*?)</nav>#s', $h, $m); preg_match_all('#<a href="([^"]+)"#', $m[1] ?? '', $x); return $x[1]; };
    $u = $nav($masuk($pembaca)->buka('/')->isi); $d = $nav($masuk('201911001')->buka('/')->isi);
    return [$u === ['/', '/notifikasi', '/komentar-saya', '/profil'] && $d === ['/', '/notifikasi', '/komentar-saya', '/profil', '/admin'], 'Anggota: ' . implode(' ', $u) . '; Admin: ' . implode(' ', $d)];
});
foreach ([20 => false, 21 => true] as $n => $lanjut) {
    kasus('NFR-01', "Pemuatan feed dengan $n postingan", 'BVA (20 per muatan)', "$n postingan pada basis data", 'Buka Beranda dan hitung kartu pada muatan pertama.', $lanjut ? '20 kartu tampil dan tersedia muatan berikutnya yang memuat 1 kartu.' : '20 kartu tampil tanpa muatan berikutnya.', static function () use ($penulis, $pembaca, $masuk, $artikel, $n, $lanjut) {
        Database::jalankan('DELETE FROM postingan');
        for ($i = 0; $i < $n; $i++) { $penulis->buatPostingan("muat $i", '', null, false); }
        $k = $masuk($pembaca);
        $t = microtime(true); $h = $k->buka('/')->isi; $ms = (int) round((microtime(true) - $t) * 1000);
        $c = $artikel($h);
        preg_match('#href="(/\?sebelum=\d+)"#', $h, $m);
        $sisa = isset($m[1]) ? $artikel($k->buka($m[1] . '&parsial=1')->isi) : 0;
        return [$c === 20 && isset($m[1]) === $lanjut && $sisa === ($lanjut ? 1 : 0), "Muatan pertama $c kartu ($ms ms di komputer lokal); tautan muat lanjut: " . ya(isset($m[1])) . "; kartu muatan kedua: $sisa"];
    });
}

// ═════════════════════════ UC-09: Buat postingan ═════════════════════════
modul('POS', 'Buat, Edit, dan Hapus Postingan (UC-09, UC-10, UC-11)');
Database::jalankan('DELETE FROM postingan');
$kirimPos = static function (array $data, ?Anggota $oleh = null) use ($masuk, $penulis): array {
    $n = hitung('SELECT COUNT(*) FROM postingan');
    $o = aksi($masuk($oleh ?? $penulis), '/postingan', $data + ['kategori' => '']);
    $d = hitung('SELECT COUNT(*) FROM postingan') - $n;
    $p = $d ? Postingan::cari(hitung('SELECT MAX(idPostingan) FROM postingan')) : null;
    return [$o, $d, $p];
};
$lp = 'Login Anggota, tekan Buat Postingan, isi sesuai data uji, kirim.';
$posOk = static fn (array $data, ?callable $lagi = null) => static function () use ($kirimPos, $data, $lagi) {
    [$o, $d, $p] = $kirimPos($data);
    $x = $lagi && $p ? $lagi($p) : [true, ''];
    return [$d === 1 && $o->status === 303 && $x[0], "{$o->ringkas}; postingan baru: $d" . $x[1]];
};
$posTolak = static fn (array $data, string $pesan) => static function () use ($kirimPos, $data, $pesan) {
    [$o, $d] = $kirimPos($data);
    return [$d === 0 && $o->status >= 400 && adaPesan($o, $pesan), "{$o->ringkas}; postingan baru: $d"];
};
$pTeks = 'Isi postingan wajib diisi (1 sampai 1.000 karakter).';
foreach ([0 => false, 1 => true, 1000 => true, 1001 => false] as $n => $ok) {
    kasus('FR-13, FR-15, NFR-04', "Teks postingan $n karakter", 'BVA', "Teks = \"a\" × $n", $lp, $ok ? 'Postingan tersimpan dan langsung tayang.' : "Ditolak: \"$pTeks\"", $ok ? $posOk(['teks' => $a($n)]) : $posTolak(['teks' => $a($n)], $pTeks));
}
kasus('FR-13, NFR-10', 'Teks hanya spasi dan baris baru', 'EP tidak valid', 'Teks = "   \n   "', $lp, 'Ditolak sebagai teks kosong.', $posTolak(['teks' => "   \r\n   "], $pTeks));
kasus('FR-13', 'Teks 1.000 emoji (karakter multibita)', 'BVA', 'Teks = "😀" × 1000', $lp, 'Diterima; dihitung per karakter, bukan per byte.', $posOk(['teks' => $a(1000, '😀')], static fn (Postingan $p) => [mb_strlen($p->teks()) === 1000, '; panjang tersimpan ' . mb_strlen($p->teks())]));
foreach (['' => 'tanpa kategori', 'Kehilangan' => 'Kehilangan', 'InfoKampus' => 'Info Kampus'] as $v => $nama) {
    kasus('FR-13, BR-05', "Postingan $nama", 'EP valid', "Kategori = \"$v\"", $lp, 'Tersimpan dengan kategori sesuai pilihan.', $posOk(['teks' => "kategori $nama", 'kategori' => $v], static fn (Postingan $p) => [($p->kategori()?->value ?? '') === $v, '; kategori tersimpan "' . ($p->kategori()?->value ?? '') . '"']));
}
kasus('FR-13, NFR-04', 'Kategori di luar pilihan', 'EP tidak valid', 'Kategori = "Keluhan"', $lp, 'Ditolak: kategori tidak dikenal.', $posTolak(['teks' => 'x', 'kategori' => 'Keluhan'], 'Kategori tidak dikenal'));
foreach ([['PNG', $png, true, 'EP valid'], ['JPG', $jpg, true, 'EP valid'], ['GIF', $gif, false, 'EP tidak valid'], ['bukan gambar berekstensi .jpg', $palsu, false, 'EP tidak valid'], ['PNG tepat 2 MB', $pas, true, 'BVA'], ['PNG 2 MB lebih 1 byte', $lebih, false, 'BVA'], ['9 MB (melebihi upload_max_filesize 8 MB)', $sembilan, false, 'BVA'], ['11 MB (melebihi post_max_size 10 MB)', $sebelas, false, 'BVA']] as [$nama, $berkas, $ok, $tek]) {
    kasus('FR-14, NFR-23', "Foto postingan $nama", $tek, "Berkas $nama", $lp, $ok ? 'Postingan tersimpan beserta foto.' : 'Ditolak dengan pesan bahwa foto harus JPG atau PNG maksimal 2 MB; tidak ada postingan baru.',
        $ok ? $posOk(['teks' => "foto $nama", 'foto' => $unggah($berkas)], static fn (Postingan $p) => [$p->foto() !== null, '; foto tersimpan: ' . ya($p->foto() !== null)]) : $posTolak(['teks' => "foto $nama", 'foto' => $unggah($berkas)], 'maksimal 2 MB'));
}
kasus('FR-16, NFR-07, BR-06', 'Postingan anonim tidak membuka identitas pembuat', 'EP valid', 'Anonim aktif', 'Buat postingan anonim; Anggota lain membuka Beranda dan detail.', 'Tampil "Anonim"; HTML tidak memuat nama, NIM, atau tautan profil pembuat.', static function () use ($kirimPos, $masuk, $pembaca) {
    $x = akunBaru();
    [, , $p] = $kirimPos(['teks' => 'RAHASIA-ANON', 'anonim' => 'on'], $x);
    $k = $masuk($pembaca);
    $h = $k->buka('/')->isi . $k->buka("/postingan/{$p->idPostingan()}")->isi;
    $bocor = array_keys(array_filter(['nama' => str_contains($h, $x->namaLengkap()), 'NIM' => str_contains($h, $x->nim()), 'tautan profil' => (bool) preg_match('#(profil|media/profil)/' . $x->idPengguna() . '\b#', $h)]));
    return [$p->anonim() && !$bocor && str_contains($h, '>Anonim<'), 'Label "Anonim" tampil: ' . ya(str_contains($h, '>Anonim<')) . '; data pembuat yang bocor: ' . ($bocor ? implode(', ', $bocor) : 'tidak ada')];
});
kasus('FR-18, FR-16', 'Postingan anonim milik Admin', 'EP valid', 'Admin, anonim aktif', 'Admin membuat postingan anonim; Anggota membuka detail.', 'Tanpa lencana "Admin" dan tanpa nama.', static function () use ($kirimPos, $masuk, $pembaca) {
    [, , $p] = $kirimPos(['teks' => 'ADMIN-ANON', 'anonim' => 'on'], admin());
    preg_match('#<article class="pos rinci.*?</article>#s', $masuk($pembaca)->buka("/postingan/{$p->idPostingan()}")->isi, $m);
    $l = str_contains($m[0] ?? '', 'lencana admin'); $n = str_contains($m[0] ?? '', 'Nadia');
    return [!$l && !$n, 'Lencana Admin tampil: ' . ya($l) . '; nama tampil: ' . ya($n)];
});
kasus('NFR-10, NFR-22', 'Teks berisi skrip HTML', 'EP tidak valid', 'Teks = "<script>alert(1)</script>"', $lp, 'Teks ditampilkan sebagai teks biasa (di-escape), tidak dijalankan.', static function () use ($kirimPos, $masuk, $pembaca) {
    [, , $p] = $kirimPos(['teks' => '<script>alert(1)</script>']);
    $h = $masuk($pembaca)->buka("/postingan/{$p->idPostingan()}")->isi;
    $mentah = str_contains($h, '<script>alert(1)'); $aman = str_contains($h, '&lt;script&gt;alert(1)');
    return [!$mentah && $aman, 'Tag mentah pada HTML: ' . ya($mentah) . '; tampil ter-escape: ' . ya($aman)];
});
$ubah = static function (Anggota $oleh, Postingan $p, array $data) use ($masuk): array {
    $o = aksi($masuk($oleh), "/postingan/{$p->idPostingan()}/edit", $data + ['kategori' => '']);
    return [$o, Postingan::cari($p->idPostingan())];
};
kasus('FR-17, BR-07', 'Pembuat mengedit postingannya', 'EP valid', 'Teks baru, kategori Kehilangan; mencoba menyertakan anonim', 'Buka menu postingan, pilih Edit, simpan.', 'Teks dan kategori berubah, penanda "diedit" tampil, pilihan anonim tidak berubah.', static function () use ($pos, $penulis, $ubah) {
    [$o, $p] = $ubah($penulis, $pos($penulis, 'sebelum edit'), ['teks' => 'sesudah edit', 'kategori' => 'Kehilangan', 'anonim' => 'on']);
    $tanda = str_contains($o->isi, '· diedit');
    return [$p->teks() === 'sesudah edit' && $p->diedit() && $tanda && !$p->anonim(), "{$o->ringkas}; teks \"{$p->teks()}\"; penanda diedit: " . ya($tanda) . '; anonim: ' . ya($p->anonim())];
});
foreach ([0, 1001] as $n) {
    kasus('FR-17, FR-13', "Edit postingan menjadi $n karakter", 'BVA', "Teks = \"a\" × $n", 'Edit postingan lalu simpan.', 'Ditolak; teks lama tetap.', static function () use ($pos, $penulis, $ubah, $a, $n, $pTeks) {
        [$o, $p] = $ubah($penulis, $pos($penulis, 'tetap'), ['teks' => $a($n)]);
        return [$o->status === 422 && adaPesan($o, $pTeks) && $p->teks() === 'tetap', "{$o->ringkas}; teks tersimpan \"{$p->teks()}\""];
    });
}
kasus('FR-17, BR-08, NFR-06', 'Anggota lain mengedit atau menghapus postingan', 'EP tidak valid', 'Sesi bukan pembuat', 'Kirim permintaan edit dan hapus atas postingan orang lain.', 'Keduanya ditolak (HTTP 403); postingan tidak berubah.', static function () use ($pos, $penulis, $pembaca, $masuk, $ubah) {
    $p = $pos($penulis, 'milik penulis');
    [$o, $q] = $ubah($pembaca, $p, ['teks' => 'diretas']);
    $h = aksi($masuk($pembaca), "/postingan/{$p->idPostingan()}/hapus")->status;
    $q = Postingan::cari($p->idPostingan());
    return [$o->status === 403 && $h === 403 && $q?->teks() === 'milik penulis', "Edit: HTTP {$o->status}; hapus: HTTP $h; teks tersimpan \"{$q?->teks()}\""];
});
kasus('FR-17, FR-61', 'Pembuat menghapus postingannya', 'EP valid', 'Postingan dengan komentar, reaksi, dan tampilan', 'Pilih Hapus Postingan lalu konfirmasi.', 'Postingan beserta komentar, reaksi, dan catatan dilihat terhapus; detail tidak tersedia (HTTP 404).', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $p = $pos($penulis, 'akan dihapus'); $id = $p->idPostingan();
    $pembaca->tambahKomentar($p, 'komentar', false); $pembaca->beriReaksi($p, 'Suka'); $p->catatDilihat($pembaca);
    $k = $masuk($penulis);
    $o = aksi($k, "/postingan/$id/hapus");
    $sisa = hitung('SELECT (SELECT COUNT(*) FROM komentar WHERE idPostingan = ?) + (SELECT COUNT(*) FROM reaksi WHERE idPostingan = ?) + (SELECT COUNT(*) FROM dilihat WHERE idPostingan = ?)', [$id, $id, $id]);
    $s = $k->buka("/postingan/$id")->status;
    return [Postingan::cari($id) === null && $sisa === 0 && $s === 404, "{$o->ringkas}; data turunan tersisa: $sisa; buka detail: HTTP $s"];
});

// ═════════════════════════ UC-12 sampai UC-16: Komentar ═════════════════════════
modul('KOM', 'Detail Postingan dan Komentar (UC-12 sampai UC-16)');
$kirimKom = static function (Postingan $p, array $data, ?Anggota $oleh = null) use ($masuk, $pembaca): array {
    $n = hitung('SELECT COUNT(*) FROM komentar');
    $o = aksi($masuk($oleh ?? $pembaca), "/postingan/{$p->idPostingan()}/komentar", $data);
    $d = hitung('SELECT COUNT(*) FROM komentar') - $n;
    $k = $d > 0 ? Komentar::cari(hitung('SELECT MAX(idKomentar) FROM komentar')) : null;
    return [$o, $d, $k];
};
$dasar = $pos($penulis, 'postingan untuk komentar');
$pKom = 'Komentar wajib diisi (1 sampai 500 karakter).';
kasus('FR-19', 'Membuka detail postingan', 'EP valid', 'Postingan tersedia', 'Pilih postingan pada Beranda.', 'Detail memuat isi lengkap, pembuat, waktu, dan daftar komentar.', static function () use ($pos, $penulis, $pembaca, $masuk, $a) {
    $p = $pos($penulis, $a(600, 'z') . ' UJUNG'); $pembaca->tambahKomentar($p, 'KOMENTAR-DETAIL', false);
    $o = buka($masuk($pembaca), "/postingan/{$p->idPostingan()}");
    $c = [str_contains($o->isi, 'UJUNG'), str_contains($o->isi, $penulis->namaLengkap()), str_contains($o->isi, 'KOMENTAR-DETAIL')];
    return [$o->status === 200 && !in_array(false, $c, true), "HTTP {$o->status}; isi lengkap: " . ya($c[0]) . '; pembuat: ' . ya($c[1]) . '; komentar: ' . ya($c[2])];
});
kasus('FR-19', 'Membuka detail postingan yang tidak ada', 'EP tidak valid', 'ID postingan 999999', 'Buka /postingan/999999.', 'HTTP 404 "Postingan tidak tersedia".', static function () use ($masuk, $pembaca) {
    $o = buka($masuk($pembaca), '/postingan/999999');
    return [$o->status === 404 && adaPesan($o, 'Postingan tidak tersedia'), $o->ringkas];
});
foreach ([0 => false, 1 => true, 500 => true, 501 => false] as $n => $ok) {
    kasus('FR-20, NFR-04', "Komentar $n karakter", 'BVA', "Isi = \"a\" × $n", 'Pada detail postingan, tulis komentar lalu kirim.', $ok ? 'Komentar tersimpan.' : "Ditolak: \"$pKom\"", static function () use ($kirimKom, $dasar, $a, $n, $ok, $pKom) {
        [$o, $d] = $kirimKom($dasar, ['isi' => $a($n)]);
        return [$ok ? ($d === 1 && $o->status === 303) : ($d === 0 && $o->status === 422 && adaPesan($o, $pKom)), "{$o->ringkas}; komentar baru: $d"];
    });
}
kasus('FR-20, FR-21, NFR-07', 'Komentar anonim', 'EP valid', 'Anonim aktif', 'Kirim komentar anonim; pemilik postingan membuka detail.', 'Tampil "Anonim" tanpa nama maupun tautan profil penulis.', static function () use ($kirimKom, $pos, $penulis, $masuk) {
    $x = akunBaru(); $p = $pos($penulis, 'untuk komentar anonim');
    [, , $k] = $kirimKom($p, ['isi' => 'KOM-ANON', 'anonim' => 'on'], $x);
    $h = $masuk($penulis)->buka("/postingan/{$p->idPostingan()}")->isi;
    $bocor = str_contains($h, $x->namaLengkap()) || preg_match('#(profil|media/profil)/' . $x->idPengguna() . '\b#', $h) || str_contains($h, $x->nim());
    return [$k->anonim() && !$bocor && str_contains($h, '>Anonim<'), 'Label "Anonim" tampil: ' . ya(str_contains($h, '>Anonim<')) . '; identitas penulis bocor: ' . ya((bool) $bocor)];
});
kasus('FR-21', 'Urutan komentar dan lencana Admin', 'EP valid', 'Komentar Anggota lalu komentar Admin', 'Buka detail postingan.', 'Komentar berurutan menurut waktu; komentar Admin berlencana "Admin".', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $p = $pos($penulis, 'urutan komentar'); $pembaca->tambahKomentar($p, 'URUT-SATU', false); admin()->tambahKomentar($p, 'URUT-DUA', false);
    $h = $masuk($penulis)->buka("/postingan/{$p->idPostingan()}")->isi;
    $urut = strpos($h, 'URUT-SATU') < strpos($h, 'URUT-DUA');
    preg_match_all('#<article class="pos komentar.*?</article>#s', $h, $m);
    $l = count($m[0]) === 2 && !str_contains($m[0][0], 'lencana admin') && str_contains($m[0][1], 'lencana admin');
    return [$urut && $l, 'Urutan waktu benar: ' . ya($urut) . '; lencana Admin hanya pada komentar Admin: ' . ya($l)];
});
kasus('FR-22', 'Penulis mengedit komentarnya', 'EP valid', 'Isi baru', 'Pilih Edit Komentar, simpan.', 'Isi berubah dan berpenanda "diedit".', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $p = $pos($penulis, 'edit komentar'); $k = $pembaca->tambahKomentar($p, 'isi lama', false);
    $o = aksi($masuk($pembaca), "/komentar/{$k->idKomentar()}/edit", ['isi' => 'isi baru']);
    $q = Komentar::cari($k->idKomentar()); $t = str_contains($o->isi, 'diedit');
    return [$q->isi() === 'isi baru' && $t, "{$o->ringkas}; isi \"{$q->isi()}\"; penanda diedit: " . ya($t)];
});
kasus('FR-22', 'Edit komentar menjadi 501 karakter', 'BVA', 'Isi = "a" × 501', 'Edit komentar lalu simpan.', 'Ditolak; isi lama tetap.', static function () use ($pos, $penulis, $pembaca, $masuk, $a, $pKom) {
    $p = $pos($penulis, 'edit 501'); $k = $pembaca->tambahKomentar($p, 'tetap', false);
    $o = aksi($masuk($pembaca), "/komentar/{$k->idKomentar()}/edit", ['isi' => $a(501)]);
    $q = Komentar::cari($k->idKomentar());
    return [$o->status === 422 && adaPesan($o, $pKom) && $q->isi() === 'tetap', "{$o->ringkas}; isi tersimpan \"{$q->isi()}\""];
});
kasus('FR-22, BR-08, NFR-06', 'Pengguna lain mengedit atau menghapus komentar', 'EP tidak valid', 'Sesi pemilik postingan, komentar milik orang lain', 'Kirim permintaan edit dan hapus.', 'Ditolak (HTTP 403); komentar tidak berubah.', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $p = $pos($penulis, 'komentar orang'); $k = $pembaca->tambahKomentar($p, 'punya pembaca', false);
    $x = aksi($masuk($penulis), "/komentar/{$k->idKomentar()}/edit", ['isi' => 'diubah'])->status;
    $y = aksi($masuk($penulis), "/komentar/{$k->idKomentar()}/hapus")->status;
    $q = Komentar::cari($k->idKomentar());
    return [$x === 403 && $y === 403 && $q?->isi() === 'punya pembaca', "Edit: HTTP $x; hapus: HTTP $y; isi \"{$q?->isi()}\""];
});
kasus('FR-23, FR-30', 'Halaman Komentar Saya', 'EP valid', 'Satu komentar anonim dan satu balasan', 'Buka menu Komentar Saya.', 'Kedua komentar milik sendiri tampil; balasan berlabel "Balasan pada postingan".', static function () use ($pos, $penulis, $masuk) {
    $x = akunBaru(); $p = $pos($penulis, 'daftar komentar saya');
    $k = $x->tambahKomentar($p, 'SAYA-ANON', true); $x->tambahKomentar($p, 'SAYA-BALAS', false, $k); $penulis->tambahKomentar($p, 'PUNYA-LAIN', false);
    $h = $masuk($x)->buka('/komentar-saya')->isi;
    $c = [str_contains($h, 'SAYA-ANON'), str_contains($h, 'SAYA-BALAS'), str_contains($h, 'Balasan pada postingan'), !str_contains($h, 'PUNYA-LAIN')];
    return [!in_array(false, $c, true), 'Komentar anonim tampil: ' . ya($c[0]) . '; balasan tampil: ' . ya($c[1]) . '; label balasan: ' . ya($c[2]) . '; komentar orang lain tidak ikut: ' . ya($c[3])];
});

// ═════════════════════════ UC-28: Balasan ═════════════════════════
modul('BLS', 'Balasan Komentar (UC-28)');
$utas = static function (bool $anonim = false) use ($pos, $penulis): array {
    $p = $pos($penulis, 'utas balasan'); $x = akunBaru();
    return [$p, $x->tambahKomentar($p, 'komentar utama', $anonim), $x];
};
foreach ([0 => false, 1 => true, 500 => true, 501 => false] as $n => $ok) {
    kasus('FR-48, NFR-04', "Balasan $n karakter", 'BVA', "Isi balasan = \"b\" × $n", 'Tekan Balas pada komentar, tulis, kirim.', $ok ? 'Balasan tersimpan di bawah komentar utama.' : "Ditolak: \"$pKom\"", static function () use ($utas, $kirimKom, $a, $n, $ok, $pKom) {
        [$p, $k] = $utas();
        [$o, $d, $b] = $kirimKom($p, ['isi' => $a($n, 'b'), 'idDibalas' => $k->idKomentar()]);
        return [$ok ? ($d === 1 && $b->idInduk() === $k->idKomentar()) : ($d === 0 && $o->status === 422 && adaPesan($o, $pKom)), "{$o->ringkas}; balasan baru: $d" . ($b ? "; idInduk = komentar utama: " . ya($b->idInduk() === $k->idKomentar()) : '')];
    });
}
foreach ([false => 'bernama', true => 'anonim'] as $anon => $jenis) {
    $anon = (bool) $anon;
    kasus('FR-49, FR-50, BR-15', "Membalas sebuah balasan $jenis", 'EP valid', 'Balasan atas balasan, panjang 500 karakter', 'Tekan Balas pada balasan, kirim.', 'idInduk menunjuk komentar utama, idDibalas menunjuk balasan; penanda ' . ($anon ? '@Anonim tanpa membuka identitas.' : '@nama tampil.'), static function () use ($utas, $kirimKom, $masuk, $penulis, $anon, $a) {
        [$p, $k] = $utas(); $x = akunBaru();
        $b = $x->tambahKomentar($p, 'balasan pertama', $anon, $k);
        [$o, , $c] = $kirimKom($p, ['isi' => $a(500, 'c'), 'idDibalas' => $b->idKomentar()]);
        $h = $masuk($penulis)->buka("/postingan/{$p->idPostingan()}")->isi;
        $rel = $c && $c->idInduk() === $k->idKomentar() && $c->idDibalas() === $b->idKomentar();
        $tanda = str_contains($h, $anon ? '@Anonim' : '@' . $x->namaLengkap());
        $bocor = $anon && str_contains($h, $x->namaLengkap());
        return [$rel && $tanda && !$bocor, "{$o->ringkas}; relasi benar: " . ya($rel) . '; penanda ' . ($anon ? '@Anonim' : '@nama') . ' tampil: ' . ya($tanda) . ($anon ? '; nama asli bocor: ' . ya($bocor) : '')];
    });
}
kasus('FR-49', 'Membalas komentar milik postingan lain', 'EP tidak valid', 'idDibalas dari postingan berbeda', 'Kirim balasan dengan idDibalas yang tidak sesuai.', 'Ditolak server (HTTP 404).', static function () use ($utas, $kirimKom) {
    [, $k] = $utas(); [$p2] = $utas();
    [$o, $d] = $kirimKom($p2, ['isi' => 'nyasar', 'idDibalas' => $k->idKomentar()]);
    return [$o->status === 404 && $d === 0, "{$o->ringkas}; balasan baru: $d"];
});
kasus('FR-49', 'Membalas komentar yang tidak ada', 'EP tidak valid', 'idDibalas = 999999', 'Kirim balasan.', 'Ditolak (HTTP 404); tidak menjadi komentar biasa.', static function () use ($utas, $kirimKom) {
    [$p] = $utas();
    [$o, $d] = $kirimKom($p, ['isi' => 'nyasar', 'idDibalas' => 999999]);
    return [$o->status === 404 && $d === 0, "{$o->ringkas}; komentar baru: $d"];
});
foreach ([2 => 0, 3 => 1, 5 => 3] as $n => $sembunyi) {
    kasus('FR-53, BR-17', "Komentar utama dengan $n balasan", 'BVA (2 balasan tampil)', "$n balasan", 'Buka detail postingan.', $sembunyi ? "2 balasan tampil dan tautan \"Lihat $sembunyi balasan lainnya\"." : 'Seluruh balasan tampil tanpa tautan.', static function () use ($utas, $pembaca, $masuk, $n, $sembunyi) {
        [$p, $k] = $utas();
        for ($i = 0; $i < $n; $i++) { $pembaca->tambahKomentar($p, "balas $i", false, $k); }
        $h = $masuk($pembaca)->buka("/postingan/{$p->idPostingan()}")->isi;
        preg_match('#Lihat (\d+) balasan lainnya#', $h, $m);
        $got = (int) ($m[1] ?? 0);
        return [$got === $sembunyi, $got ? "Tautan \"Lihat $got balasan lainnya\" tampil" : 'Tidak ada tautan balasan lainnya'];
    });
}
kasus('FR-51, BR-16', 'Menghapus komentar utama beserta balasannya', 'EP valid', 'Komentar utama dengan 2 balasan', 'Pilih Hapus Komentar, baca dialog, konfirmasi.', 'Dialog menyebut 2 balasan; komentar utama dan balasannya terhapus.', static function () use ($utas, $pembaca, $masuk) {
    [$p, $k, $x] = $utas(); $pembaca->tambahKomentar($p, 'b1', false, $k); $pembaca->tambahKomentar($p, 'b2', false, $k);
    $c = $masuk($x);
    $dialog = str_contains($c->buka("/postingan/{$p->idPostingan()}")->isi, 'beserta 2 balasannya');
    aksi($c, "/komentar/{$k->idKomentar()}/hapus");
    $sisa = hitung('SELECT COUNT(*) FROM komentar WHERE idPostingan = ?', [$p->idPostingan()]);
    return [$dialog && $sisa === 0, 'Dialog menyebut jumlah balasan: ' . ya($dialog) . "; komentar tersisa: $sisa"];
});
kasus('FR-51, BR-16', 'Menghapus balasan yang dibalas', 'EP valid', 'Balasan A dibalas balasan B', 'Pemilik A menghapus A.', 'B tetap ada; penanda ke A tidak tampil lagi.', static function () use ($utas, $pembaca, $masuk) {
    [$p, $k] = $utas(); $x = akunBaru();
    $b1 = $x->tambahKomentar($p, 'balasan A', false, $k); $b2 = $pembaca->tambahKomentar($p, 'balasan B', false, $b1);
    aksi($masuk($x), "/komentar/{$b1->idKomentar()}/hapus");
    $q = Komentar::cari($b2->idKomentar());
    $h = $masuk($pembaca)->buka("/postingan/{$p->idPostingan()}")->isi;
    $tanda = str_contains($h, '@' . $x->namaLengkap() . '</a>');
    return [$q !== null && $q->idDibalas() === null && !$tanda, 'Balasan B tetap ada: ' . ya($q !== null) . '; idDibalas kosong: ' . ya($q?->idDibalas() === null) . '; penanda masih tampil: ' . ya($tanda)];
});

// ═════════════════════════ UC-29, UC-30: Dilihat dan reaksi ═════════════════════════
modul('REA', 'Jumlah Dilihat dan Reaksi (UC-12, UC-29, UC-30)');
$lihat = static fn (Postingan $p) => hitung('SELECT COUNT(*) FROM dilihat WHERE idPostingan = ?', [$p->idPostingan()]);
$reaksi = static function (Anggota $oleh, Postingan $p, string $jenis, array $lagi = []) use ($masuk): object {
    return aksi($masuk($oleh), "/postingan/{$p->idPostingan()}/reaksi", ['jenis' => $jenis] + $lagi);
};
$milik = static fn (Anggota $x, Postingan $p) => Database::nilai('SELECT jenis FROM reaksi WHERE idPostingan = ? AND idPengguna = ?', [$p->idPostingan(), $x->idPengguna()]) ?: '-';
kasus('FR-54, BR-18', 'Dilihat pertama dan kunjungan ulang', 'EP valid', 'Satu Anggota membuka detail dua kali, lalu Anggota kedua sekali', 'Buka detail postingan sesuai urutan.', 'Hitungan 1, tetap 1, lalu 2.', static function () use ($pos, $penulis, $pembaca, $masuk, $lihat) {
    $p = $pos($penulis, 'dihitung'); $k = $masuk($pembaca);
    $k->buka("/postingan/{$p->idPostingan()}"); $x = $lihat($p);
    $k->buka("/postingan/{$p->idPostingan()}"); $y = $lihat($p);
    $h = $masuk(akunBaru())->buka("/postingan/{$p->idPostingan()}")->isi; $z = $lihat($p);
    $teks = str_contains($h, "Dilihat $z orang");
    return [$x === 1 && $y === 1 && $z === 2 && $teks, "Hitungan: $x, $y, $z; angka pada halaman sesuai: " . ya($teks)];
});
kasus('FR-55, FR-54', 'Pembuat membuka postingannya; pemuatan feed', 'EP tidak valid (tidak dihitung)', 'Pembuat membuka detail; Anggota lain hanya membuka Beranda', 'Buka sesuai skenario.', 'Hitungan tetap 0.', static function () use ($pos, $penulis, $pembaca, $masuk, $lihat) {
    $p = $pos($penulis, 'tidak dihitung');
    $masuk($penulis)->buka("/postingan/{$p->idPostingan()}"); $masuk($pembaca)->buka('/');
    return [$lihat($p) === 0, 'Hitungan: ' . $lihat($p)];
});
kasus('FR-57, FR-58', 'Memberi, mengganti, dan mencabut reaksi', 'EP valid', 'Suka, lalu Tawa, lalu Tawa lagi', 'Pilih emoji sesuai urutan.', 'Tersimpan Suka, berganti Tawa, lalu tercabut; selalu paling banyak satu reaksi.', static function () use ($pos, $penulis, $pembaca, $reaksi, $milik) {
    $p = $pos($penulis, 'reaksi'); $h = [];
    foreach (['Suka', 'Tawa', 'Tawa'] as $j) { $reaksi($pembaca, $p, $j); $h[] = $milik($pembaca, $p); }
    return [$h === ['Suka', 'Tawa', '-'], 'Reaksi tersimpan berturut-turut: ' . implode(', ', $h) . ' (- berarti tidak ada)'];
});
kasus('FR-57, FR-60', 'Seluruh 12 jenis reaksi', 'EP valid', implode(', ', array_column(JenisReaksi::cases(), 'value')), 'Pilih tiap jenis bergantian.', 'Setiap jenis diterima.', static function () use ($pos, $penulis, $pembaca, $reaksi, $milik) {
    $p = $pos($penulis, 'dua belas'); $ok = 0;
    foreach (JenisReaksi::cases() as $j) { $reaksi($pembaca, $p, $j->value); $ok += (int) ($milik($pembaca, $p) === $j->value); }
    return [$ok === 12, "Jenis diterima: $ok dari " . count(JenisReaksi::cases())];
});
foreach (['Benci' => 'jenis di luar pilihan', '' => 'jenis kosong'] as $j => $nama) {
    kasus('FR-60, NFR-04', "Reaksi dengan $nama", 'EP tidak valid', "jenis = \"$j\"", 'Kirim permintaan reaksi.', 'Ditolak (HTTP 400); tidak tersimpan.', static function () use ($pos, $penulis, $pembaca, $reaksi, $milik, $j) {
        $p = $pos($penulis, 'reaksi salah'); $o = $reaksi($pembaca, $p, (string) $j);
        return [$o->status === 400 && $milik($pembaca, $p) === '-', "{$o->ringkas}; reaksi tersimpan: " . $milik($pembaca, $p)];
    });
}
kasus('FR-58', 'Bereaksi pada postingan sendiri', 'EP valid', 'Pembuat memilih Suka', 'Pilih emoji pada postingan sendiri.', 'Diterima.', static function () use ($pos, $penulis, $reaksi, $milik) {
    $p = $pos($penulis, 'reaksi sendiri'); $reaksi($penulis, $p, 'Suka');
    return [$milik($penulis, $p) === 'Suka', 'Reaksi tersimpan: ' . $milik($penulis, $p)];
});
kasus('FR-59, BR-20, NFR-27', 'Ringkasan reaksi dan kerahasiaan pemberi reaksi', 'EP valid', '1 Suka dan 2 Tawa dari tiga Anggota', 'Anggota keempat membuka detail.', 'Tawa (2) tampil sebelum Suka (1); tidak ada identitas pemberi reaksi.', static function () use ($pos, $penulis, $masuk) {
    $p = $pos($penulis, 'ringkasan'); $r = [akunBaru(), akunBaru(), akunBaru()];
    $r[0]->beriReaksi($p, 'Suka'); $r[1]->beriReaksi($p, 'Tawa'); $r[2]->beriReaksi($p, 'Tawa');
    $h = $masuk(akunBaru())->buka("/postingan/{$p->idPostingan()}")->isi;
    $urut = strpos($h, 'aria-label="Tawa, 2 reaksi"'); $urut2 = strpos($h, 'aria-label="Suka, 1 reaksi"');
    $bocor = array_filter($r, static fn ($x) => str_contains($h, $x->namaLengkap()) || str_contains($h, $x->nim()));
    return [$urut !== false && $urut2 !== false && $urut < $urut2 && !$bocor, 'Urutan pada halaman: ' . ($urut < $urut2 ? 'Tawa (2) lalu Suka (1)' : 'Suka (1) lalu Tawa (2)') . '; identitas pemberi reaksi bocor: ' . ya((bool) $bocor)];
});

// ═════════════════════════ UC-17: Laporan ═════════════════════════
modul('LAP', 'Laporkan dan Tinjau Postingan (UC-17, UC-18)');
$lapor = static function (Anggota $oleh, Postingan $p, array $data) use ($masuk): array {
    $o = aksi($masuk($oleh), "/postingan/{$p->idPostingan()}/lapor", $data);
    return [$o, hitung('SELECT COUNT(*) FROM laporan WHERE idPostingan = ? AND idPelapor = ?', [$p->idPostingan(), $oleh->idPengguna()])];
};
foreach (AlasanLaporan::cases() as $al) {
    kasus('FR-24, FR-26', "Melaporkan dengan alasan {$al->value}", 'EP valid', "Alasan = {$al->value}, tanpa keterangan", 'Tekan Laporkan pada postingan orang lain, pilih alasan, kirim.', 'Laporan tersimpan berstatus "Belum ditinjau"; postingan tetap tayang.', static function () use ($pos, $penulis, $lapor, $al) {
        $p = $pos($penulis, 'dilaporkan');
        [$o, $n] = $lapor(akunBaru(), $p, ['alasan' => $al->value, 'keterangan' => '']);
        $s = Database::nilai('SELECT status FROM laporan WHERE idPostingan = ?', [$p->idPostingan()]);
        $tayang = !Postingan::cari($p->idPostingan())->ditakedown();
        return [$n === 1 && $s === 'BelumDitinjau' && $tayang, "{$o->ringkas}; laporan: $n; status $s; tetap tayang: " . ya($tayang)];
    });
}
foreach (['' => 'tidak dipilih', 'Bohong' => 'di luar pilihan'] as $v => $nama) {
    kasus('FR-24, NFR-04', "Alasan laporan $nama", 'EP tidak valid', "Alasan = \"$v\"", 'Kirim laporan.', 'Ditolak: "Pilih alasan pelaporan."', static function () use ($pos, $penulis, $lapor, $v) {
        [$o, $n] = $lapor(akunBaru(), $pos($penulis, 'alasan salah'), ['alasan' => (string) $v, 'keterangan' => '']);
        return [$o->status === 422 && adaPesan($o, 'Pilih alasan pelaporan') && $n === 0, "{$o->ringkas}; laporan: $n"];
    });
}
foreach ([500 => true, 501 => false] as $n => $ok) {
    kasus('FR-24, NFR-04', "Keterangan laporan $n karakter", 'BVA', "Keterangan = \"k\" × $n", 'Kirim laporan dengan keterangan.', $ok ? 'Laporan tersimpan.' : 'Ditolak: keterangan maksimal 500 karakter.', static function () use ($pos, $penulis, $lapor, $a, $n, $ok) {
        [$o, $j] = $lapor(akunBaru(), $pos($penulis, 'keterangan'), ['alasan' => 'Spam', 'keterangan' => $a($n, 'k')]);
        return [$ok ? $j === 1 : ($j === 0 && adaPesan($o, 'maksimal 500')), "{$o->ringkas}; laporan: $j"];
    });
}
kasus('FR-25, BR-09', 'Melaporkan postingan yang sama dua kali', 'EP tidak valid', 'Pelapor sama', 'Kirim laporan kedua.', 'Ditolak dengan pesan sudah pernah melaporkan; tetap satu laporan.', static function () use ($pos, $penulis, $lapor) {
    $p = $pos($penulis, 'dobel'); $x = akunBaru();
    $lapor($x, $p, ['alasan' => 'Spam', 'keterangan' => '']);
    [$o, $n] = $lapor($x, $p, ['alasan' => 'Hoaks', 'keterangan' => '']);
    return [$n === 1 && adaPesan($o, 'sudah pernah melaporkan'), "{$o->ringkas}; jumlah laporan: $n"];
});
kasus('FR-25, BR-09', 'Melaporkan postingan sendiri', 'EP tidak valid', 'Pelapor = pembuat', 'Kirim permintaan laporan atas postingan sendiri.', 'Ditolak (HTTP 403).', static function () use ($pos, $penulis, $lapor) {
    [$o, $n] = $lapor($penulis, $pos($penulis, 'sendiri'), ['alasan' => 'Spam', 'keterangan' => '']);
    return [$o->status === 403 && $n === 0, "{$o->ringkas}; laporan: $n"];
});
kasus('FR-24', 'Admin mengirim laporan', 'EP (kelas peran)', 'Sesi Admin', 'Kirim permintaan laporan sebagai Admin.', 'Ditolak (HTTP 403): pelaporan dilakukan Anggota, Admin menindak lewat takedown.', static function () use ($pos, $penulis, $lapor) {
    [$o, $n] = $lapor(admin(), $pos($penulis, 'admin lapor'), ['alasan' => 'Spam', 'keterangan' => '']);
    return [$o->status === 403 && $n === 0, "{$o->ringkas}; laporan: $n"];
});
kasus('FR-27, NFR-07', 'Daftar laporan masuk pada Panel Admin', 'EP valid', 'Postingan anonim dilaporkan 2 Anggota', 'Admin membuka tab Laporan.', 'Postingan tampil dengan alasan dan jumlah pelapor 2; nama pembuat anonim tidak ditampilkan pada daftar.', static function () use ($pos, $masuk) {
    Database::jalankan('DELETE FROM laporan');
    $x = akunBaru(); $p = $pos($x, 'LAPORAN-ANON', true);
    akunBaru()->laporkanPostingan($p, 'Spam', ''); akunBaru()->laporkanPostingan($p, 'Hoaks', '');
    $h = $masuk('201911001')->buka('/admin/laporan')->isi;
    $c = [str_contains($h, 'LAPORAN-ANON'), str_contains($h, 'Spam') && str_contains($h, 'Hoaks'), (bool) preg_match('/2\s*pelapor/i', strip_tags($h)), str_contains($h, $x->namaLengkap())];
    return [$c[0] && $c[1] && $c[2] && !$c[3], 'Postingan tampil: ' . ya($c[0]) . '; alasan: ' . ya($c[1]) . '; jumlah 2 pelapor: ' . ya($c[2]) . '; nama pembuat tampil: ' . ya($c[3])];
});
kasus('NFR-06', 'Anggota membuka Panel Admin dan daftar laporan', 'EP tidak valid', 'Sesi Anggota', 'Buka /admin, /admin/laporan, /admin/laporan/1, /admin/akun.', 'Semua ditolak (HTTP 403).', static function () use ($masuk, $pembaca) {
    $k = $masuk($pembaca); $h = [];
    foreach (['/admin', '/admin/laporan', '/admin/laporan/1', '/admin/akun'] as $u) { $h[] = "$u: " . $k->buka($u)->status; }
    return [count(preg_grep('/ 403$/', $h)) === 4, implode('; ', $h)];
});

// ═════════════════════════ UC-19, UC-31: Takedown ═════════════════════════
modul('TKD', 'Takedown dan Pembatalan (UC-18, UC-19, UC-31)');
$takedown = static function (Postingan $p, string $alasan) use ($masuk): array {
    $o = aksi($masuk('201911001'), "/admin/postingan/{$p->idPostingan()}/takedown", ['alasan' => $alasan]);
    return [$o, Postingan::cari($p->idPostingan())];
};
$pAlasan = 'Alasan takedown wajib diisi (5 sampai 255 karakter).';
foreach ([['0 karakter', '', false, 'BVA'], ['4 karakter', $a(4, 'r'), false, 'BVA'], ['5 karakter', $a(5, 'r'), true, 'BVA'], ['255 karakter', $a(255, 'r'), true, 'BVA'], ['256 karakter', $a(256, 'r'), false, 'BVA'], ['5 spasi', '     ', false, 'EP tidak valid'], ['4 huruf diapit spasi', '  abcd  ', false, 'BVA'], ['5 huruf diapit spasi', '  abcde  ', true, 'BVA']] as [$nama, $al, $ok, $tek]) {
    kasus('FR-29, FR-64', "Alasan takedown $nama", $tek, 'Alasan = ' . (strlen($al) > 20 ? '"r" × ' . strlen($al) : "\"$al\""), 'Admin membuka detail postingan, pilih Takedown, isi alasan, konfirmasi.', $ok ? 'Takedown diterapkan; alasan tersimpan tanpa spasi tepi.' : "Ditolak: \"$pAlasan\"; data tidak berubah.", static function () use ($pos, $penulis, $takedown, $al, $ok, $pAlasan) {
        [$o, $p] = $takedown($pos($penulis, 'alasan takedown'), $al);
        $t = $p->ditakedown();
        return [$ok ? ($t && $p->alasanTakedown() === trim($al)) : (!$t && adaPesan($o, $pAlasan)), "{$o->ringkas}; ditakedown: " . ya($t) . ($t ? '; panjang alasan tersimpan ' . mb_strlen($p->alasanTakedown()) : '')];
    });
}
$laporkanDua = static function () use ($pos, $penulis): array {
    $p = $pos($penulis, 'DUA-LAPORAN'); $x = akunBaru(); $y = akunBaru();
    return [$p, $x->laporkanPostingan($p, 'Spam', ''), $y->laporkanPostingan($p, 'SARA', ''), $x, $y];
};
kasus('FR-28, FR-64', 'Keputusan laporan dengan alasan 4 karakter', 'BVA', 'Alasan = "abcd"', 'Pada Detail Laporan pilih Takedown, isi alasan, konfirmasi.', 'Ditolak; laporan tetap "Belum ditinjau" dan postingan tetap tayang.', static function () use ($laporkanDua, $masuk, $pAlasan) {
    [$p, $l] = $laporkanDua();
    $o = aksi($masuk('201911001'), "/admin/laporan/{$l->idLaporan()}/takedown", ['alasan' => 'abcd']);
    $s = Laporan::cari($l->idLaporan())->status()->value; $t = Postingan::cari($p->idPostingan())->ditakedown();
    return [adaPesan($o, $pAlasan) && $s === 'BelumDitinjau' && !$t, "{$o->ringkas}; status laporan $s; ditakedown: " . ya($t)];
});
kasus('FR-28, FR-42, FR-68, NFR-11', 'Keputusan laporan berupa takedown', 'EP valid', '2 laporan pada satu postingan, alasan valid', 'Pada Detail Laporan pilih Takedown, isi alasan, konfirmasi.', 'Postingan di-takedown; kedua laporan "Sudah diputuskan" beserta Admin dan waktu; kedua pelapor diberi notifikasi tanpa identitas pembuat; tercatat pada log.', static function () use ($laporkanDua, $masuk, $penulis) {
    [$p, $l, , $x, $y] = $laporkanDua();
    $o = aksi($masuk('201911001'), "/admin/laporan/{$l->idLaporan()}/takedown", ['alasan' => 'melanggar aturan']);
    $putus = hitung("SELECT COUNT(*) FROM laporan WHERE idPostingan = ? AND status = 'SudahDiputuskan' AND keputusan = 'Takedown' AND idAdmin IS NOT NULL AND waktuKeputusan IS NOT NULL", [$p->idPostingan()]);
    $n = Database::semua("SELECT pesan FROM notifikasi WHERE jenis = 'KeputusanLaporan' AND idPostingan = ? AND idPenerima IN (?, ?)", [$p->idPostingan(), $x->idPengguna(), $y->idPengguna()]);
    $bocor = str_contains(implode(' ', array_column($n, 'pesan')), $penulis->namaLengkap());
    $log = hitung("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'Takedown' AND objekJenis = 'Postingan' AND objekId = ?", [$p->idPostingan()]);
    return [Postingan::cari($p->idPostingan())->ditakedown() && $putus === 2 && count($n) === 2 && !$bocor && $log === 1, "{$o->ringkas}; laporan diputuskan: $putus; notifikasi pelapor: " . count($n) . '; identitas pembuat pada notifikasi: ' . ya($bocor) . "; catatan log: $log"];
});
kasus('FR-28', 'Tidak ada pilihan menolak laporan', 'EP tidak valid', 'Permintaan tolak laporan', 'Periksa Detail Laporan; kirim POST /admin/laporan/{id}/tolak.', 'Tombol tolak tidak ada; permintaan tidak dikenali (HTTP 404); laporan tetap "Belum ditinjau".', static function () use ($laporkanDua, $masuk) {
    [$p, $l] = $laporkanDua(); $k = $masuk('201911001');
    $tombol = stripos($k->buka("/admin/laporan/{$p->idPostingan()}")->isi, 'Tolak') !== false;
    $s = aksi($k, "/admin/laporan/{$l->idLaporan()}/tolak")->status;
    $st = Laporan::cari($l->idLaporan())->status()->value;
    return [!$tombol && $s === 404 && $st === 'BelumDitinjau', 'Tombol Tolak tampil: ' . ya($tombol) . "; permintaan tolak: HTTP $s; status $st"];
});
kasus('FR-28', 'Memutuskan laporan yang sudah diputuskan', 'EP tidak valid', 'Laporan berstatus Sudah diputuskan', 'Kirim takedown lewat laporan yang sama dua kali.', 'Permintaan kedua ditolak (HTTP 409).', static function () use ($laporkanDua, $masuk) {
    [, $l] = $laporkanDua(); $k = $masuk('201911001');
    aksi($k, "/admin/laporan/{$l->idLaporan()}/takedown", ['alasan' => 'pertama']);
    $o = aksi($k, "/admin/laporan/{$l->idLaporan()}/takedown", ['alasan' => 'kedua kali']);
    return [$o->status === 409, $o->ringkas];
});
$sudahTakedown = static function (bool $anonim = false) use ($pos): array {
    $x = akunBaru(); $p = $pos($x, 'ISI-TKD-' . $x->idPengguna(), $anonim);
    admin()->takedownPostingan($p, 'ALASAN-UJI-TKD');
    return [Postingan::cari($p->idPostingan()), $x];
};
kasus('FR-65, BR-22', 'Pembuat melihat postingannya yang di-takedown', 'EP (kelas pengamat: pembuat)', 'Sesi pembuat', 'Buka Beranda, detail, dan Profil.', 'Isi tampil disertai catatan takedown dan "Alasan: ...".', static function () use ($sudahTakedown, $masuk) {
    [$p, $x] = $sudahTakedown(); $k = $masuk($x); $h = [];
    foreach (['Beranda' => '/', 'detail' => "/postingan/{$p->idPostingan()}", 'Profil' => '/profil'] as $n => $u) {
        $i = $k->buka($u)->isi;
        $h[$n] = str_contains($i, $p->teks()) && str_contains($i, Postingan::CATATAN_TAKEDOWN) && str_contains($i, 'ALASAN-UJI-TKD');
    }
    return [!in_array(false, $h, true), 'Isi, catatan, dan alasan tampil di ' . implode(', ', array_map(static fn ($n, $v) => "$n: " . ya($v), array_keys($h), $h))];
});
kasus('FR-29, FR-65, BR-22', 'Anggota lain terhadap postingan yang di-takedown', 'EP (kelas pengamat: Anggota lain)', 'Sesi Anggota lain', 'Buka Beranda, detail, dan Profil pembuat.', 'Tidak tampil di feed dan profil; detail HTTP 404; alasan tidak terlihat.', static function () use ($sudahTakedown, $masuk) {
    [$p, $x] = $sudahTakedown(); $k = $masuk(akunBaru());
    $f = $k->buka('/')->isi . $k->buka("/profil/{$x->idPengguna()}")->isi;
    $s = $k->buka("/postingan/{$p->idPostingan()}")->status;
    $ada = str_contains($f, $p->teks()) || str_contains($f . $k->isi, 'ALASAN-UJI-TKD');
    return [!$ada && $s === 404, 'Tampil di feed atau profil: ' . ya($ada) . "; detail: HTTP $s"];
});
kasus('FR-65', 'Admin melihat postingan yang di-takedown', 'EP (kelas pengamat: Admin)', 'Sesi Admin', 'Buka Beranda dan detail.', 'Tetap tampil beserta catatan dan alasan.', static function () use ($sudahTakedown, $masuk) {
    [$p] = $sudahTakedown(); $k = $masuk('201911001');
    $f = str_contains($k->buka('/')->isi, $p->teks());
    $d = $k->buka("/postingan/{$p->idPostingan()}");
    $c = $d->status === 200 && str_contains($d->isi, 'ALASAN-UJI-TKD');
    return [$f && $c, 'Tampil di feed Admin: ' . ya($f) . "; detail HTTP {$d->status}, alasan tampil: " . ya($c)];
});
kasus('FR-66', 'Konten yang di-takedown dibekukan', 'EP tidak valid', 'Edit dan hapus oleh pembuat; komentar, reaksi, laporan oleh Anggota lain', 'Kirim kelima permintaan ke postingan yang di-takedown.', 'Semua ditolak di server; tidak ada data berubah.', static function () use ($sudahTakedown, $masuk) {
    [$p, $x] = $sudahTakedown(); $id = $p->idPostingan(); $y = akunBaru();
    $h = [
        'edit' => aksi($masuk($x), "/postingan/$id/edit", ['teks' => 'ubah', 'kategori' => ''])->status,
        'hapus' => aksi($masuk($x), "/postingan/$id/hapus")->status,
        'komentar' => aksi($masuk($y), "/postingan/$id/komentar", ['isi' => 'halo'])->status,
        'reaksi' => aksi($masuk($y), "/postingan/$id/reaksi", ['jenis' => 'Suka'])->status,
        'lapor' => aksi($masuk($y), "/postingan/$id/lapor", ['alasan' => 'Spam', 'keterangan' => ''])->status,
    ];
    $utuh = Postingan::cari($id)?->teks() === $p->teks() && hitung('SELECT (SELECT COUNT(*) FROM komentar WHERE idPostingan = ?) + (SELECT COUNT(*) FROM reaksi WHERE idPostingan = ?) + (SELECT COUNT(*) FROM laporan WHERE idPostingan = ?)', [$id, $id, $id]) === 0;
    return [min($h) >= 400 && $utuh, implode('; ', array_map(static fn ($n, $s) => "$n: HTTP $s", array_keys($h), $h)) . '; data utuh: ' . ya($utuh)];
});
kasus('FR-67, FR-68, FR-41', 'Membatalkan takedown postingan', 'EP valid', 'Postingan yang di-takedown', 'Admin memilih Batalkan Takedown lalu konfirmasi.', 'Tampil kembali bagi semua; alasan dikosongkan; tercatat BatalTakedown; pembuat diberi notifikasi.', static function () use ($sudahTakedown, $masuk) {
    [$p, $x] = $sudahTakedown(); $id = $p->idPostingan();
    $o = aksi($masuk('201911001'), "/admin/postingan/$id/pulihkan");
    $q = Postingan::cari($id); $s = $masuk(akunBaru())->buka("/postingan/$id")->status;
    $log = hitung("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'BatalTakedown' AND objekJenis = 'Postingan' AND objekId = ?", [$id]);
    $n = hitung("SELECT COUNT(*) FROM notifikasi WHERE jenis = 'Takedown' AND idPenerima = ? AND pesan LIKE '%dibatalkan%'", [$x->idPengguna()]);
    return [!$q->ditakedown() && $q->alasanTakedown() === null && $s === 200 && $log === 1 && $n === 1, "{$o->ringkas}; detail bagi Anggota lain: HTTP $s; alasan kosong: " . ya($q->alasanTakedown() === null) . "; log: $log; notifikasi: $n"];
});
foreach (['takedown' => 'Takedown ganda', 'pulihkan' => 'Batal takedown pada postingan yang tayang'] as $aksiUrl => $nama) {
    kasus('FR-29, FR-67', $nama, 'EP tidak valid', $aksiUrl === 'takedown' ? 'Postingan sudah di-takedown' : 'Postingan tidak di-takedown', 'Kirim permintaan sebagai Admin.', 'Ditolak (HTTP 409).', static function () use ($sudahTakedown, $pos, $penulis, $masuk, $aksiUrl) {
        $p = $aksiUrl === 'takedown' ? $sudahTakedown()[0] : $pos($penulis, 'tayang');
        $o = aksi($masuk('201911001'), "/admin/postingan/{$p->idPostingan()}/$aksiUrl", ['alasan' => 'sekali lagi']);
        $s = $o->status;
        return [$s === 409 || ($aksiUrl === 'takedown' && adaPesan($o, 'sudah di-takedown')), $o->ringkas];
    });
}
kasus('NFR-06, BR-21', 'Anggota mencoba takedown dan pembatalan', 'EP tidak valid', 'Sesi Anggota', 'Kirim permintaan takedown postingan, takedown komentar, dan pembatalan.', 'Semua ditolak (HTTP 403); data tidak berubah.', static function () use ($pos, $penulis, $pembaca, $masuk) {
    $p = $pos($penulis, 'tak boleh'); $k = $penulis->tambahKomentar($p, 'komentar', false); $h = [];
    foreach (["/admin/postingan/{$p->idPostingan()}/takedown", "/admin/komentar/{$k->idKomentar()}/takedown", "/admin/postingan/{$p->idPostingan()}/pulihkan"] as $u) {
        $h[] = aksi($masuk($pembaca), $u, ['alasan' => 'iseng saja'])->status;
    }
    $utuh = !Postingan::cari($p->idPostingan())->ditakedown() && !Komentar::cari($k->idKomentar())->ditakedown();
    return [$h === [403, 403, 403] && $utuh, 'HTTP ' . implode(', ', $h) . '; data utuh: ' . ya($utuh)];
});
$tdKom = static function (Komentar $k, string $alasan) use ($masuk): array {
    $o = aksi($masuk('201911001'), "/admin/komentar/{$k->idKomentar()}/takedown", ['alasan' => $alasan]);
    return [$o, Komentar::cari($k->idKomentar())];
};
foreach ([4 => false, 5 => true, 255 => true, 256 => false] as $n => $ok) {
    kasus('FR-63, FR-64', "Alasan takedown komentar $n karakter", 'BVA', "Alasan = \"s\" × $n", 'Admin memilih titik tiga pada komentar, Takedown Komentar, isi alasan.', $ok ? 'Takedown diterapkan.' : "Ditolak: \"$pAlasan\"", static function () use ($pos, $penulis, $tdKom, $a, $n, $ok, $pAlasan) {
        $k = akunBaru()->tambahKomentar($pos($penulis, 'tkd komentar'), 'target', false);
        [$o, $q] = $tdKom($k, $a($n, 's'));
        return [$ok ? $q->ditakedown() : (!$q->ditakedown() && adaPesan($o, $pAlasan)), "{$o->ringkas}; ditakedown: " . ya($q->ditakedown())];
    });
}
$komTkd = static function (bool $anonim = false) use ($pos, $penulis): array {
    $p = $pos($penulis, 'utas takedown'); $x = akunBaru();
    $k = $x->tambahKomentar($p, 'ISI-KOM-TKD', $anonim); $b = $penulis->tambahKomentar($p, 'BALASAN-TETAP', false, $k);
    admin()->takedownKomentar($k, 'ALASAN-KOM');
    return [$p, Komentar::cari($k->idKomentar()), $x, $b];
};
kasus('FR-63, FR-66', 'Pengguna lain melihat komentar yang di-takedown', 'EP (kelas pengamat: Anggota lain)', 'Komentar utama dengan satu balasan', 'Anggota lain membuka detail.', 'Hanya teks "Komentar ini telah di-takedown oleh admin." tanpa nama, isi, alasan; balasan tetap tampil; tidak dihitung pada jumlah komentar.', static function () use ($komTkd, $masuk) {
    [$p, , $x] = $komTkd(); $h = $masuk(akunBaru())->buka("/postingan/{$p->idPostingan()}")->isi;
    $c = [str_contains($h, Komentar::TANDA_TAKEDOWN), str_contains($h, 'ISI-KOM-TKD') || str_contains($h, 'ALASAN-KOM') || str_contains($h, $x->namaLengkap()), str_contains($h, 'BALASAN-TETAP'), Postingan::cari($p->idPostingan())->jumlahKomentar()];
    return [$c[0] && !$c[1] && $c[2] && $c[3] === 1, 'Tanda takedown tampil: ' . ya($c[0]) . '; nama/isi/alasan bocor: ' . ya($c[1]) . '; balasan tampil: ' . ya($c[2]) . "; jumlah komentar: $c[3]"];
});
kasus('FR-65', 'Penulis melihat komentarnya yang di-takedown', 'EP (kelas pengamat: pembuat)', 'Sesi penulis', 'Buka detail dan Komentar Saya.', 'Isi tetap tampil dengan catatan dan alasan.', static function () use ($komTkd, $masuk) {
    [$p, , $x] = $komTkd(); $k = $masuk($x); $h = [];
    foreach (["/postingan/{$p->idPostingan()}", '/komentar-saya'] as $u) {
        $i = $k->buka($u)->isi;
        $h[] = str_contains($i, 'ISI-KOM-TKD') && str_contains($i, Komentar::CATATAN_TAKEDOWN) && str_contains($i, 'ALASAN-KOM');
    }
    return [$h === [true, true], 'Detail: ' . ya($h[0]) . '; Komentar Saya: ' . ya($h[1])];
});
kasus('FR-66', 'Membalas, mengedit, menghapus komentar yang di-takedown', 'EP tidak valid', 'Balas oleh Anggota lain; edit dan hapus oleh penulis', 'Kirim ketiga permintaan.', 'Semua ditolak (HTTP 403).', static function () use ($komTkd, $masuk) {
    [$p, $k, $x] = $komTkd();
    $h = [aksi($masuk(akunBaru()), "/postingan/{$p->idPostingan()}/komentar", ['isi' => 'balas', 'idDibalas' => $k->idKomentar()])->status,
        aksi($masuk($x), "/komentar/{$k->idKomentar()}/edit", ['isi' => 'ubah'])->status,
        aksi($masuk($x), "/komentar/{$k->idKomentar()}/hapus")->status];
    return [$h === [403, 403, 403] && Komentar::cari($k->idKomentar())?->isi() === 'ISI-KOM-TKD', "Balas: HTTP $h[0]; edit: HTTP $h[1]; hapus: HTTP $h[2]"];
});
kasus('FR-67', 'Membatalkan takedown komentar', 'EP valid', 'Komentar yang di-takedown', 'Admin memilih Batalkan Takedown.', 'Komentar tampil kembali bagi semua; alasan dikosongkan.', static function () use ($komTkd, $masuk) {
    [$p, $k] = $komTkd();
    $o = aksi($masuk('201911001'), "/admin/komentar/{$k->idKomentar()}/pulihkan");
    $h = str_contains($masuk(akunBaru())->buka("/postingan/{$p->idPostingan()}")->isi, 'ISI-KOM-TKD');
    $q = Komentar::cari($k->idKomentar());
    return [!$q->ditakedown() && $q->alasanTakedown() === null && $h, "{$o->ringkas}; tampil bagi Anggota lain: " . ya($h)];
});
kasus('FR-68, BR-23', 'Salinan teks komentar tetap ada setelah postingan dihapus pemiliknya', 'EP valid', 'Komentar di-takedown, lalu pemilik postingan menghapus postingan', 'Hapus postingan.', 'Komentar ikut terhapus; salinan teks tetap pada atribut bukti LogAkses.', static function () use ($komTkd, $masuk, $penulis) {
    [$p, $k] = $komTkd();
    aksi($masuk($penulis), "/postingan/{$p->idPostingan()}/hapus");
    $bukti = Database::nilai("SELECT bukti FROM log_akses WHERE jenisAksi = 'Takedown' AND objekJenis = 'Komentar' AND objekId = ?", [$k->idKomentar()]);
    return [Komentar::cari($k->idKomentar()) === null && $bukti === 'ISI-KOM-TKD', 'Komentar terhapus: ' . ya(Komentar::cari($k->idKomentar()) === null) . "; bukti pada log: \"$bukti\""];
});
kasus('NFR-11', 'Log Admin tidak dapat diubah atau dihapus oleh aplikasi', 'EP tidak valid', 'Perintah UPDATE dan DELETE dengan akun basis data aplikasi', 'Jalankan perintah terhadap tabel log_akses.', 'Keduanya ditolak basis data.', static function () {
    $h = [];
    foreach (['UPDATE log_akses SET keterangan = ?', 'DELETE FROM log_akses WHERE keterangan = ?'] as $sql) {
        try { Database::jalankan($sql, ['x']); $h[] = 'diizinkan'; } catch (PDOException $ex) { $h[] = 'ditolak'; }
    }
    return [$h === ['ditolak', 'ditolak'], "UPDATE: $h[0]; DELETE: $h[1]"];
});

// ═════════════════════════ UC-20: Identitas anonim ═════════════════════════
modul('IDN', 'Melihat Identitas Pembuat Anonim (UC-20)');
$lihatIdn = static function (Anggota $oleh, string $jenis, int $id) use ($masuk): array {
    $k = $masuk($oleh);
    $o = aksi($k, '/admin/identitas', ['objekJenis' => $jenis, 'objekId' => $id]);
    return [$o, $k];
};
$logLihat = static fn (string $jenis, int $id) => hitung("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'LihatIdentitasAnonim' AND objekJenis = ? AND objekId = ?", [$jenis, $id]);
foreach (['Postingan', 'Komentar'] as $jenis) {
    kasus('FR-30, FR-62, NFR-11, BR-06', "Admin melihat pembuat $jenis anonim", 'EP valid', "$jenis anonim", 'Pilih Lihat Pembuat.', 'Nama dan NIM pembuat tampil di Panel Admin; satu catatan log dibuat.', static function () use ($pos, $penulis, $lihatIdn, $logLihat, $jenis) {
        $x = akunBaru(); $p = $jenis === 'Postingan' ? $pos($x, 'anonim', true) : $pos($penulis, 'induk');
        $id = $jenis === 'Postingan' ? $p->idPostingan() : $x->tambahKomentar($p, 'anon', true)->idKomentar();
        [$o] = $lihatIdn(admin(), $jenis, $id);
        $t = str_contains($o->isi, $x->namaLengkap()) && str_contains($o->isi, $x->nim()); $n = $logLihat($jenis, $id);
        return [$t && $n === 1, "{$o->ringkas}; identitas tampil: " . ya($t) . "; catatan log: $n"];
    });
}
kasus('FR-30, NFR-11', 'Memuat ulang halaman identitas', 'EP tidak valid', 'Halaman identitas dimuat kedua kali tanpa menekan Lihat Pembuat', 'Muat ulang alamat halaman identitas.', 'Identitas tidak dimuat ulang; kembali ke postingan; log tidak bertambah.', static function () use ($pos, $lihatIdn, $logLihat) {
    $x = akunBaru(); $p = $pos($x, 'anonim ulang', true); $id = $p->idPostingan();
    [, $k] = $lihatIdn(admin(), 'Postingan', $id);
    $o = buka($k, "/admin/identitas?jenis=Postingan&id=$id");
    $n = $logLihat('Postingan', $id); $t = str_contains($o->isi, $x->nim());
    return [$o->status === 303 && !$t && $n === 1, "{$o->ringkas}; identitas tampil: " . ya($t) . "; total log: $n"];
});
kasus('NFR-06, NFR-07', 'Anggota mencoba melihat identitas', 'EP tidak valid', 'Sesi Anggota', 'Kirim POST /admin/identitas.', 'Ditolak (HTTP 403); tidak ada log.', static function () use ($pos, $penulis, $lihatIdn, $logLihat) {
    $p = $pos(akunBaru(), 'anonim', true);
    [$o] = $lihatIdn($penulis, 'Postingan', $p->idPostingan());
    return [$o->status === 403 && $logLihat('Postingan', $p->idPostingan()) === 0, "{$o->ringkas}; catatan log: " . $logLihat('Postingan', $p->idPostingan())];
});
foreach ([['konten tidak anonim', 'Postingan'], ['jenis objek tidak dikenal', 'Pengguna']] as [$nama, $jenis]) {
    kasus('FR-30, NFR-04', "Permintaan identitas untuk $nama", 'EP tidak valid', "objekJenis = $jenis", 'Kirim POST /admin/identitas sebagai Admin.', 'Ditolak (HTTP 400).', static function () use ($pos, $penulis, $lihatIdn, $jenis) {
        [$o] = $lihatIdn(admin(), $jenis, $pos($penulis, 'bernama')->idPostingan());
        return [$o->status === 400, $o->ringkas];
    });
}

// ═════════════════════════ UC-21, UC-22: Sanksi ═════════════════════════
modul('SKS', 'Poin Pelanggaran dan Sanksi (UC-21, UC-22)');
$sanksi = static function (Anggota $akun, string $jalur, array $data) use ($masuk): array {
    $o = aksi($masuk('201911001'), "/admin/akun/{$akun->idPengguna()}/$jalur", $data);
    return [$o, Pengguna::cari($akun->idPengguna())];
};
$jumlahEmail = static fn (string $email) => substr_count($surel($email), "Kepada : $email");
foreach ([1 => ['Peringatan', 'Terverifikasi', null, 0], 2 => ['PeringatanAkhir', 'Terverifikasi', null, 0], 3 => ['Suspend', 'Suspend', 3, 1], 4 => ['Suspend', 'Suspend', 7, 1], 5 => ['NonaktifPermanen', 'Nonaktif', null, 1], 6 => ['NonaktifPermanen', 'Nonaktif', null, 1]] as $n => [$jenis, $st, $hari, $em]) {
    kasus('FR-31, FR-33, FR-40, BR-11', "Penambahan poin menjadi $n", 'BVA (Tabel 1)', 'Akun berpoin ' . ($n - 1) . ($n === 6 ? ' (sudah nonaktif)' : ''), 'Pada profil akun pilih Tambah Poin Pelanggaran, isi alasan.', "Sanksi $jenis" . ($hari ? " $hari hari" : '') . "; status $st; " . ($em ? 'email dikirim' : 'tanpa email') . '; notifikasi Sanksi dibuat.', static function () use ($sanksi, $jumlahEmail, $n, $jenis, $st, $hari, $em) {
        $x = akunBaru($n === 6 ? 'Nonaktif' : 'Terverifikasi', $n - 1);
        [$o, $p] = $sanksi($x, 'poin', ['alasan' => 'pelanggaran uji']);
        $j = Database::nilai('SELECT jenis FROM sanksi WHERE idAkun = ? ORDER BY idSanksi DESC LIMIT 1', [$x->idPengguna()]);
        $h = Database::nilai('SELECT jumlahHari FROM sanksi WHERE idAkun = ? ORDER BY idSanksi DESC LIMIT 1', [$x->idPengguna()]);
        $e = $jumlahEmail($x->email()); $nt = hitung("SELECT COUNT(*) FROM notifikasi WHERE idPenerima = ? AND jenis = 'Sanksi'", [$x->idPengguna()]);
        $okHari = $hari === null ? $h === null : (int) $h === $hari && abs(strtotime($p->suspendSampai()) - strtotime("+$hari days")) < 60;
        return [$p->poinPelanggaran() === $n && $j === $jenis && $p->statusAkun()->value === $st && $okHari && $e === $em && $nt === 1, "{$o->ringkas}; poin {$p->poinPelanggaran()}; sanksi $j" . ($h ? " $h hari" : '') . "; status {$p->statusAkun()->value}; email: $e; notifikasi: $nt"];
    });
}
foreach ([0 => false, 1 => true, 500 => true, 501 => false] as $n => $ok) {
    kasus('FR-31, NFR-04', "Alasan poin pelanggaran $n karakter", 'BVA', "Alasan = \"p\" × $n", 'Tambah poin dengan alasan tersebut.', $ok ? 'Poin bertambah.' : 'Ditolak: alasan wajib diisi (maksimal 500 karakter).', static function () use ($sanksi, $a, $n, $ok) {
        [$o, $p] = $sanksi(akunBaru(), 'poin', ['alasan' => $a($n, 'p')]);
        return [$ok ? $p->poinPelanggaran() === 1 : ($p->poinPelanggaran() === 0 && adaPesan($o, 'maksimal 500')), "{$o->ringkas}; poin {$p->poinPelanggaran()}"];
    });
}
foreach ([['0', false], ['1', true], ['365', true], ['366', false]] as [$hari, $ok]) {
    kasus('FR-32, FR-33', "Suspend langsung $hari hari", 'BVA (1 sampai 365)', "jenis = Suspend, hari = $hari", 'Pada profil akun pilih Sanksi Langsung.', $ok ? "Akun disuspend $hari hari dan diberi email." : 'Ditolak: jumlah hari suspend 1 sampai 365.', static function () use ($sanksi, $jumlahEmail, $hari, $ok) {
        $x = akunBaru();
        [$o, $p] = $sanksi($x, 'sanksi', ['jenis' => 'Suspend', 'hari' => $hari, 'alasan' => 'sanksi uji']);
        $s = $p->statusAkun()->value; $e = $jumlahEmail($x->email());
        return [$ok ? ($s === 'Suspend' && $e === 1 && abs(strtotime($p->suspendSampai()) - strtotime("+$hari days")) < 60) : ($s === 'Terverifikasi' && adaPesan($o, '1 sampai 365')), "{$o->ringkas}; status $s; email: $e"];
    });
}
foreach (['7abc', '3.9'] as $hari) {
    kasus('FR-32, NFR-04', "Jumlah hari suspend bukan bilangan bulat ($hari)", 'EP tidak valid', "jenis = Suspend, hari = \"$hari\" (dikirim langsung ke server)", 'Kirim formulir Sanksi Langsung dengan nilai tersebut.', 'Ditolak karena format jumlah hari tidak valid; akun tidak disuspend.', static function () use ($sanksi, $hari) {
        [$o, $p] = $sanksi(akunBaru(), 'sanksi', ['jenis' => 'Suspend', 'hari' => $hari, 'alasan' => 'sanksi uji']);
        $h = Database::nilai('SELECT jumlahHari FROM sanksi WHERE idAkun = ? ORDER BY idSanksi DESC LIMIT 1', [$p->idPengguna()]);
        return [$p->statusAkun() === StatusAkun::Terverifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}" . ($h ? "; jumlah hari tersimpan $h" : '')];
    });
}
kasus('FR-32, FR-33', 'Nonaktif permanen langsung', 'EP valid', 'jenis = NonaktifPermanen', 'Pilih Sanksi Langsung nonaktif permanen.', 'Status "Nonaktif"; email memuat alasan.', static function () use ($sanksi, $surel) {
    $x = akunBaru();
    [$o, $p] = $sanksi($x, 'sanksi', ['jenis' => 'NonaktifPermanen', 'alasan' => 'ALASAN-BERAT']);
    $e = str_contains($surel($x->email()), 'ALASAN-BERAT');
    return [$p->statusAkun() === StatusAkun::Nonaktif && $e, "{$o->ringkas}; status {$p->statusAkun()->value}; email memuat alasan: " . ya($e)];
});
kasus('FR-32', 'Jenis sanksi langsung di luar pilihan', 'EP tidak valid', 'jenis = Peringatan', 'Kirim formulir dengan jenis tersebut.', 'Ditolak.', static function () use ($sanksi) {
    [$o, $p] = $sanksi(akunBaru(), 'sanksi', ['jenis' => 'Peringatan', 'hari' => 1, 'alasan' => 'x']);
    return [adaPesan($o, 'Pilih suspend sementara') && $p->statusAkun() === StatusAkun::Terverifikasi, "{$o->ringkas}; status {$p->statusAkun()->value}"];
});
kasus('FR-32, BR-01', 'Sesi akun yang disuspend gugur lalu dipulihkan', 'EP valid', 'Akun aktif sedang login', 'Admin menyuspend; pengguna memuat Beranda; Admin memulihkan; pengguna login lagi.', 'Sesi lama ditolak; setelah dipulihkan dapat login.', static function () use ($sanksi, $masuk) {
    $x = akunBaru(); $k = $masuk($x);
    $sanksi($x, 'sanksi', ['jenis' => 'Suspend', 'hari' => 2, 'alasan' => 'uji']);
    $s = $k->buka('/')->status;
    [$o, $p] = $sanksi($x, 'pulihkan', []);
    $l = $masuk($x)->lokasi();
    return [$s === 303 && $p->statusAkun() === StatusAkun::Terverifikasi && $l === '/', "Sesi lama: HTTP $s; {$o->ringkas}; login sesudah dipulihkan ke $l"];
});
foreach ([['201911001', 'akun Admin'], ['202112888', 'akun yang belum diverifikasi']] as [$nim, $nama]) {
    kasus('FR-32, BR-12', "Sanksi terhadap $nama", 'EP tidak valid', "NIM $nim", 'Kirim sanksi langsung.', 'Ditolak (HTTP 403).', static function () use ($sanksi, $nim) {
        [$o, $p] = $sanksi(Pengguna::cariNim($nim), 'sanksi', ['jenis' => 'NonaktifPermanen', 'alasan' => 'x']);
        return [$o->status === 403 && $p->statusAkun() !== StatusAkun::Nonaktif, "{$o->ringkas}; status {$p->statusAkun()->value}"];
    });
}
kasus('NFR-06', 'Anggota mencoba memberi sanksi', 'EP tidak valid', 'Sesi Anggota', 'Kirim POST tambah poin atas akun lain.', 'Ditolak (HTTP 403).', static function () use ($masuk, $pembaca) {
    $x = akunBaru();
    $o = aksi($masuk($pembaca), "/admin/akun/{$x->idPengguna()}/poin", ['alasan' => 'iseng']);
    return [$o->status === 403 && Pengguna::cari($x->idPengguna())->poinPelanggaran() === 0, "{$o->ringkas}; poin " . Pengguna::cari($x->idPengguna())->poinPelanggaran()];
});

// ═════════════════════════ UC-23, UC-24: Profil ═════════════════════════
modul('PRF', 'Profil dan Foto Profil (UC-23, UC-24)');
kasus('FR-34, FR-35, FR-36', 'Pemilik melihat profilnya', 'EP (kelas pengamat: pemilik)', 'Akun berpoin 2 dengan postingan anonim dan bernama', 'Buka menu Profil.', 'Nama, NIM, lama bergabung, poin, dan kedua postingan tampil.', static function () use ($pos, $masuk) {
    $x = akunBaru('Terverifikasi', 2); $pos($x, 'PROFIL-ANON', true); $pos($x, 'PROFIL-NAMA');
    $h = $masuk($x)->buka('/profil')->isi;
    $c = [str_contains($h, $x->namaLengkap()), str_contains($h, $x->nim()), str_contains($h, 'Bergabung'), str_contains($h, '2 poin'), str_contains($h, 'PROFIL-ANON') && str_contains($h, 'PROFIL-NAMA')];
    return [!in_array(false, $c, true), 'Nama: ' . ya($c[0]) . '; NIM: ' . ya($c[1]) . '; lama bergabung: ' . ya($c[2]) . '; poin: ' . ya($c[3]) . '; kedua postingan: ' . ya($c[4])];
});
foreach (['Anggota lain' => false, 'Admin' => true] as $siapa => $isAdmin) {
    kasus('FR-35, FR-36, NFR-07', "$siapa melihat profil pengguna", "EP (kelas pengamat: $siapa)", 'Akun berpoin 2 dengan postingan anonim dan bernama', 'Buka profil pengguna tersebut.', 'Postingan anonim tidak tampil; poin ' . ($isAdmin ? 'tampil.' : 'tidak tampil.'), static function () use ($pos, $masuk, $pembaca, $isAdmin) {
        $x = akunBaru('Terverifikasi', 2); $pos($x, 'PROFIL-ANON', true); $pos($x, 'PROFIL-NAMA');
        $h = $masuk($isAdmin ? admin() : $pembaca)->buka("/profil/{$x->idPengguna()}")->isi;
        $an = str_contains($h, 'PROFIL-ANON'); $poin = str_contains($h, '2 poin'); $nm = str_contains($h, 'PROFIL-NAMA');
        return [!$an && $nm && $poin === $isAdmin, 'Postingan bernama: ' . ya($nm) . '; postingan anonim: ' . ya($an) . '; poin tampil: ' . ya($poin)];
    });
}
foreach ([['PNG', $png, true, 'EP valid'], ['JPG', $jpg, true, 'EP valid'], ['GIF', $gif, false, 'EP tidak valid'], ['bukan gambar', $palsu, false, 'EP tidak valid'], ['tepat 2 MB', $pas, true, 'BVA'], ['2 MB lebih 1 byte', $lebih, false, 'BVA']] as [$nama, $berkas, $ok, $tek]) {
    kasus('FR-37, NFR-23', "Ganti foto profil: $nama", $tek, "Berkas $nama", 'Pada Profil pilih Ganti Foto Profil, unggah, simpan.', $ok ? 'Foto profil diperbarui.' : 'Ditolak; foto lama tetap dipakai.', static function () use ($masuk, $unggah, $berkas, $ok) {
        $x = akunBaru();
        $o = aksi($masuk($x), '/profil/foto', ['foto' => $unggah($berkas)], '/profil');
        $f = Pengguna::cari($x->idPengguna())->fotoProfil();
        return [$ok ? $f !== null : ($f === null && adaPesan($o, 'Foto lama tetap dipakai')), "{$o->ringkas}; foto profil terisi: " . ya($f !== null)];
    });
}

// ═════════════════════════ UC-25 sampai UC-27: Notifikasi ═════════════════════════
modul('NTF', 'Notifikasi (UC-25, UC-26, UC-27)');
$notif = static fn (Anggota $x) => $x->lihatNotifikasi();
$pesanNotif = static fn (Anggota $x) => array_map(static fn (Notifikasi $n) => $n->pesan(), $x->lihatNotifikasi());
kasus('FR-38, BR-13', 'Komentar pengguna lain dan komentar sendiri', 'EP valid dan tidak valid', 'Satu komentar orang lain, satu komentar pemilik postingan', 'Kirim kedua komentar.', 'Hanya komentar orang lain yang menghasilkan notifikasi KomentarBaru.', static function () use ($pos, $pembaca, $pesanNotif) {
    $x = akunBaru(); $p = $pos($x, 'notif komentar');
    $x->tambahKomentar($p, 'sendiri', false); $a0 = count($pesanNotif($x));
    $pembaca->tambahKomentar($p, 'orang lain', false); $m = $pesanNotif($x);
    return [$a0 === 0 && count($m) === 1 && str_contains($m[0], 'mengomentari postingan Anda'), "Setelah komentar sendiri: $a0; setelah komentar orang lain: " . count($m) . ' (“' . ($m[0] ?? '') . '”)'];
});
kasus('FR-38, NFR-25, BR-14', 'Notifikasi komentar anonim, penerima Admin', 'EP valid', 'Komentar anonim pada postingan Admin', 'Admin membuka halaman Notifikasi.', 'Ditulis "Anonim" tanpa nama penulis, juga bagi Admin.', static function () use ($pos, $masuk) {
    $x = akunBaru(); $x->tambahKomentar($pos(admin(), 'pos admin'), 'RAHASIA-NOTIF', true);
    $h = $masuk('201911001')->buka('/notifikasi')->isi;
    preg_match('#<span class="notif-pesan">([^<]*RAHASIA-NOTIF[^<]*)</span>#', $h, $m);
    $b = str_contains($h, $x->namaLengkap());
    return [str_starts_with($m[1] ?? '', 'Anonim ') && !$b, 'Pesan: “' . html_entity_decode($m[1] ?? '-') . '”; nama penulis tampil: ' . ya($b)];
});
kasus('FR-52', 'Penerima dan kalimat notifikasi balasan atas balasan', 'EP valid', 'Pemilik postingan P, pemilik komentar utama U, pemilik balasan B; C membalas balasan B', 'C mengirim balasan.', 'P: "mengomentari postingan Anda"; U: "membalas di utas komentar Anda"; B: "membalas balasan Anda"; C tidak diberi notifikasi.', static function () use ($pos, $pesanNotif) {
    [$P, $U, $B, $C] = [akunBaru(), akunBaru(), akunBaru(), akunBaru()];
    $p = $pos($P, 'rantai'); $k = $U->tambahKomentar($p, 'utama', false); $b = $B->tambahKomentar($p, 'balas', false, $k);
    Database::jalankan('DELETE FROM notifikasi');
    $C->tambahKomentar($p, 'balas balasan', false, $b);
    $m = array_map(static fn ($x) => $pesanNotif($x), [$P, $U, $B, $C]);
    $ok = count($m[0]) === 1 && str_contains($m[0][0], 'mengomentari postingan Anda') && count($m[1]) === 1 && str_contains($m[1][0], 'membalas di utas komentar Anda') && count($m[2]) === 1 && str_contains($m[2][0], 'membalas balasan Anda') && !$m[3];
    return [$ok, 'P: ' . ($m[0][0] ?? '-') . ' | U: ' . ($m[1][0] ?? '-') . ' | B: ' . ($m[2][0] ?? '-') . ' | C: ' . count($m[3]) . ' notifikasi'];
});
kasus('FR-52, BR-13', 'Pemilik postingan sekaligus pemilik komentar utama', 'EP valid', 'P menulis komentar utama pada postingannya; C membalas', 'C mengirim balasan.', 'P hanya menerima satu notifikasi.', static function () use ($pos, $pembaca, $pesanNotif) {
    $P = akunBaru(); $p = $pos($P, 'rangkap'); $k = $P->tambahKomentar($p, 'utama', false);
    $pembaca->tambahKomentar($p, 'balas', false, $k); $m = $pesanNotif($P);
    return [count($m) === 1 && str_contains($m[0], 'membalas komentar Anda'), count($m) . ' notifikasi: ' . implode(' | ', $m)];
});
kasus('FR-43, FR-45', 'Angka belum dibaca dan membuka notifikasi', 'EP valid', 'Satu notifikasi belum dibaca', 'Buka Beranda, lalu pilih notifikasi.', 'Angka 1 tampil; setelah dipilih ditandai dibaca, membuka detail postingan, dan angka hilang.', static function () use ($pos, $pembaca, $masuk) {
    $x = akunBaru(); $p = $pos($x, 'dibuka'); $pembaca->tambahKomentar($p, 'hai', false);
    $k = $masuk($x);
    $a1 = str_contains($k->buka('/')->isi, 'aria-label="1 belum dibaca"');
    $n = $x->lihatNotifikasi()[0];
    $o = aksi($k, "/notifikasi/{$n->idNotifikasi()}/buka");
    $a2 = str_contains($k->buka('/')->isi, 'belum dibaca"');
    return [$a1 && str_starts_with($o->lokasi, "/postingan/{$p->idPostingan()}") && !$a2, 'Angka 1 tampil: ' . ya($a1) . "; membuka ke {$o->lokasi}; angka masih tampil: " . ya($a2)];
});
kasus('FR-45', 'Membuka notifikasi dari postingan yang sudah dihapus', 'EP tidak valid', 'Notifikasi KeputusanLaporan atas postingan yang kemudian dihapus', 'Pilih notifikasi tersebut.', 'Muncul pesan postingan tidak tersedia.', static function () use ($pos, $penulis, $masuk) {
    $x = akunBaru(); $p = $pos($penulis, 'lalu dihapus');
    $l = $x->laporkanPostingan($p, 'Spam', ''); admin()->putuskanLaporan($l, 'alasan uji'); admin()->batalTakedownPostingan(Postingan::cari($p->idPostingan()));
    $penulis->hapusPostingan(Postingan::cari($p->idPostingan()));
    $n = $x->lihatNotifikasi();
    if (!$n) { return [false, 'Notifikasi pelapor ikut hilang saat postingan dihapus']; }
    $o = aksi($masuk($x), "/notifikasi/{$n[0]->idNotifikasi()}/buka");
    return [adaPesan($o, 'tidak tersedia'), $o->ringkas];
});
kasus('FR-45, BR-22', 'Pelapor membuka notifikasi atas postingan yang di-takedown', 'EP tidak valid', 'Notifikasi KeputusanLaporan', 'Pelapor memilih notifikasi.', 'Muncul pesan postingan tidak tersedia.', static function () use ($pos, $penulis, $masuk) {
    $x = akunBaru(); $l = $x->laporkanPostingan($pos($penulis, 'dilaporkan lalu takedown'), 'Spam', ''); admin()->putuskanLaporan($l, 'alasan uji');
    $o = aksi($masuk($x), "/notifikasi/{$x->lihatNotifikasi()[0]->idNotifikasi()}/buka");
    return [adaPesan($o, 'tidak tersedia'), $o->ringkas];
});
kasus('FR-46', 'Tandai semua dibaca', 'EP valid', '3 notifikasi belum dibaca', 'Tekan Tandai semua dibaca.', 'Seluruh notifikasi milik pengguna menjadi dibaca.', static function () use ($pos, $pembaca, $masuk) {
    $x = akunBaru(); $p = $pos($x, 'tiga'); for ($i = 0; $i < 3; $i++) { $pembaca->tambahKomentar($p, "n$i", false); }
    $s = Notifikasi::jumlahBelumDibaca($x->idPengguna());
    aksi($masuk($x), '/notifikasi/baca-semua', [], '/notifikasi');
    $t = Notifikasi::jumlahBelumDibaca($x->idPengguna());
    return [$s === 3 && $t === 0, "Belum dibaca: $s menjadi $t"];
});
foreach ([50, 51] as $n) {
    kasus('FR-44, BR-13', "Halaman Notifikasi dengan $n notifikasi", 'BVA (maksimal 50)', "$n notifikasi", 'Buka halaman Notifikasi.', 'Tampil 50 notifikasi terbaru.', static function () use ($masuk, $n) {
        $x = akunBaru();
        for ($i = 1; $i <= $n; $i++) { Notifikasi::buat(JenisNotifikasi::Sanksi, $x->idPengguna(), "pesan-$i."); }
        $h = $masuk($x)->buka('/notifikasi')->isi;
        $c = substr_count($h, 'class="notif-form"');
        $baru = strpos($h, "pesan-$n.") < strpos($h, 'pesan-' . ($n - 1) . '.'); $lama = str_contains($h, '>pesan-1.<');
        return [$c === 50 && $baru && $lama === ($n === 50), "Tampil $c notifikasi; terbaru di atas: " . ya($baru) . '; notifikasi pertama masih tampil: ' . ya($lama)];
    });
}
kasus('NFR-25', 'Membuka notifikasi milik orang lain', 'EP tidak valid', 'ID notifikasi milik pengguna lain', 'Kirim permintaan buka.', 'Ditolak (HTTP 404); tetap belum dibaca.', static function () use ($masuk, $pembaca) {
    $x = akunBaru(); $n = Notifikasi::buat(JenisNotifikasi::Sanksi, $x->idPengguna(), 'pribadi');
    $o = aksi($masuk($pembaca), "/notifikasi/{$n->idNotifikasi()}/buka");
    $d = Notifikasi::cari($n->idNotifikasi())->sudahDibaca();
    return [$o->status === 404 && !$d, "{$o->ringkas}; dibaca: " . ya($d)];
});
kasus('FR-38, FR-52', 'Notifikasi ikut terhapus saat komentar dihapus', 'EP valid', 'Komentar yang menimbulkan notifikasi', 'Penulis menghapus komentarnya.', 'Notifikasi terkait terhapus.', static function () use ($pos, $pembaca) {
    $x = akunBaru(); $k = $pembaca->tambahKomentar($pos($x, 'hapus notif'), 'hai', false);
    $s = count($x->lihatNotifikasi()); $pembaca->hapusKomentar($k); $t = count($x->lihatNotifikasi());
    return [$s === 1 && $t === 0, "Notifikasi: $s menjadi $t"];
});
kasus('FR-41, FR-68', 'Notifikasi takedown bagi pembuat', 'EP valid', 'Takedown postingan dengan alasan', 'Admin men-takedown postingan.', 'Pembuat menerima notifikasi jenis Takedown yang memuat alasan.', static function () use ($pos, $pesanNotif) {
    $x = akunBaru(); admin()->takedownPostingan($pos($x, 'kena'), 'ALASAN-NOTIF'); $m = $pesanNotif($x);
    return [count($m) === 1 && str_contains($m[0], 'ALASAN-NOTIF'), count($m) . ' notifikasi: ' . implode(' | ', $m)];
});
kasus('BR-20, BR-13', 'Dilihat dan reaksi tidak menghasilkan notifikasi', 'EP tidak valid (tanpa notifikasi)', 'Anggota lain melihat dan bereaksi', 'Buka detail lalu beri reaksi.', 'Pemilik tidak menerima notifikasi.', static function () use ($pos, $pembaca, $masuk) {
    $x = akunBaru(); $p = $pos($x, 'senyap'); $k = $masuk($pembaca);
    $k->buka("/postingan/{$p->idPostingan()}"); $k->kirim("/postingan/{$p->idPostingan()}/reaksi", ['jenis' => 'Suka']);
    return [count($x->lihatNotifikasi()) === 0, 'Notifikasi pemilik: ' . count($x->lihatNotifikasi())];
});

// ═════════════════════════ Email ═════════════════════════
modul('SMT', 'Pengiriman Email SMTP (FR-47)');
$smtp = "$penyimpanan/smtp.php";
kasus('FR-47', 'SMTP belum dikonfigurasi', 'EP (kelas konfigurasi kosong)', 'Berkas pengaturan SMTP tidak ada', 'Minta reset kata sandi.', 'Email disimulasikan sebagai berkas; aksi tetap berjalan.', static function () use ($minta, $surel, $smtp) {
    @unlink($smtp); $x = akunBaru(); $o = $minta($x->nim()); $e = $surel($x->email()) !== '';
    return [$e && adaPesan($o, 'Jika NIM terdaftar'), "{$o->ringkas}; berkas email dibuat: " . ya($e)];
});
$verifSmtp = static function (array $konf) use ($smtp, $calonBaru, $putus): array {
    $c = $calonBaru();
    Database::jalankan('UPDATE pengguna SET email = ? WHERE idPengguna = ?', ["calon{$c->idPengguna()}@kampus.ac.id", $c->idPengguna()]);
    file_put_contents($smtp, '<?php return ' . var_export($konf, true) . ';');
    [$o, $p] = $putus(Pengguna::cari($c->idPengguna()), 'setuju');
    unlink($smtp);
    return [$o, $p];
};
$konfSmtp = ['host' => '127.0.0.1', 'enkripsi' => '', 'pengguna' => 'uji', 'sandi' => 'sandi-tiruan', 'dari_email' => 'noreply@menfess.test'];
kasus('FR-47, FR-04', 'SMTP terkonfigurasi dan dapat dijangkau', 'EP valid', 'Server SMTP tiruan lokal', 'Admin menyetujui akun.', 'Email dikirim lewat SMTP ke alamat pendaftar.', static function () use ($verifSmtp, $konfSmtp, $akar, $penyimpanan) {
    $log = "$penyimpanan/smtp.log"; @unlink($log); @unlink("$log.siap");
    $pr = proc_open(['php', "$akar/tests/smtp-tiruan.php", '8767', $log], [], $pp);
    for ($i = 0; $i < 50 && !is_file("$log.siap"); $i++) { usleep(100000); clearstatcache(); }
    [$o, $p] = $verifSmtp(['port' => 8767] + $konfSmtp);
    usleep(300000); proc_terminate($pr);
    $t = (string) @file_get_contents($log); $ok = str_contains($t, "RCPT TO:<calon{$p->idPengguna()}@kampus.ac.id>");
    return [$ok && $p->statusAkun() === StatusAkun::Terverifikasi, "{$o->ringkas}; server SMTP menerima email untuk pendaftar: " . ya($ok)];
});
kasus('FR-47, NFR-26', 'Server SMTP tidak dapat dijangkau', 'EP tidak valid', 'Port SMTP tertutup', 'Admin menyetujui akun.', 'Keputusan tetap tersimpan; Admin diberi tahu email gagal.', static function () use ($verifSmtp, $konfSmtp) {
    [$o, $p] = $verifSmtp(['port' => 8799] + $konfSmtp);
    return [$p->statusAkun() === StatusAkun::Terverifikasi && adaPesan($o, 'email gagal dikirim'), "{$o->ringkas}; status {$p->statusAkun()->value}"];
});
kasus('NFR-24', 'Berkas konfigurasi tidak dapat diakses dari web', 'EP tidak valid', 'Alamat /config/smtp.php dan /../config/lokal.php', 'Buka alamat tersebut tanpa login dan dengan login.', 'Isi berkas tidak pernah terkirim.', static function () use ($tamu, $masuk, $pembaca) {
    $h = []; $bocor = false;
    foreach ([$tamu(), $masuk($pembaca)] as $k) {
        foreach (['/config/smtp.php', '/../config/lokal.php'] as $u) { $k->buka($u); $h[] = $k->status; $bocor = $bocor || str_contains($k->isi, 'db_sandi') || str_contains($k->isi, "'sandi'"); }
    }
    return [!$bocor && !in_array(200, $h, true), 'HTTP ' . implode(', ', $h) . '; isi konfigurasi terkirim: ' . ya($bocor)];
});

// ═════════════════════════ Keamanan lintas fitur ═════════════════════════
modul('KMN', 'Keamanan Lintas Fitur (NFR-06, NFR-18, NFR-22)');
foreach (['tanpa token' => null, 'token salah' => 'abc123'] as $nama => $tok) {
    kasus('NFR-18', "Permintaan POST $nama CSRF", 'EP tidak valid', "Buat postingan $nama", 'Kirim POST /postingan secara langsung.', 'Ditolak (HTTP 419); tidak ada postingan baru.', static function () use ($masuk, $pembaca, $tok) {
        $n = hitung('SELECT COUNT(*) FROM postingan'); $k = $masuk($pembaca);
        $k->minta('/postingan', ['teks' => 'csrf'] + ($tok === null ? [] : ['_token' => $tok]));
        $d = hitung('SELECT COUNT(*) FROM postingan') - $n;
        return [$k->status === 419 && $d === 0, "HTTP {$k->status}; postingan baru: $d"];
    });
}
kasus('NFR-18', 'Aksi perubahan data lewat GET', 'EP tidak valid', 'GET /postingan/{id}/hapus oleh pembuat', 'Buka alamat hapus sebagai tautan.', 'Tidak dilayani (HTTP 404); postingan tetap ada.', static function () use ($pos, $penulis, $masuk) {
    $p = $pos($penulis, 'lewat get'); $s = $masuk($penulis)->buka("/postingan/{$p->idPostingan()}/hapus")->status;
    return [$s === 404 && Postingan::cari($p->idPostingan()) !== null, "HTTP $s; postingan masih ada: " . ya(Postingan::cari($p->idPostingan()) !== null)];
});
kasus('NFR-06, BR-01', 'Tamu membuka halaman yang memerlukan login', 'EP tidak valid', 'Tanpa sesi: /, /notifikasi, /profil, /komentar-saya, /admin', 'Buka tiap alamat.', 'Semua dialihkan ke halaman Masuk.', static function () use ($tamu) {
    $h = [];
    foreach (['/', '/notifikasi', '/profil', '/komentar-saya', '/admin'] as $u) { $k = $tamu()->buka($u); $h[] = "$u: {$k->status} ke {$k->lokasi()}"; }
    return [count(preg_grep('#303 ke /masuk$#', $h)) === 5, implode('; ', $h)];
});
kasus('NFR-22', 'Header keamanan', 'EP valid', 'Halaman Masuk dan Beranda', 'Periksa header respons.', 'Content-Security-Policy, X-Content-Type-Options, X-Frame-Options, dan Referrer-Policy terkirim.', static function () use ($tamu, $masuk, $pembaca) {
    $kurang = [];
    foreach (['Masuk' => $tamu()->buka('/masuk'), 'Beranda' => $masuk($pembaca)->buka('/')] as $n => $k) {
        foreach (['Content-Security-Policy', 'X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'] as $h) {
            if (stripos($k->kepala, "$h:") === false) { $kurang[] = "$h pada $n"; }
        }
    }
    return [!$kurang, $kurang ? 'Tidak ada: ' . implode(', ', $kurang) : 'Keempat header ada pada kedua halaman (HSTS tidak diuji karena lingkungan HTTP lokal)'];
});
