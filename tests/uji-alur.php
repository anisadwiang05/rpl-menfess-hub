<?php
/**
 * Uji asap alur utama lewat HTTP pada database terpisah (menfesshub_uji). Data aplikasi tidak disentuh.
 * Jalankan: php tests/uji-alur.php
 * Ini pemeriksaan pengembang; tabel test case black box dan white box dikerjakan pada tahap Pengujian.
 */
declare(strict_types=1);

$akar = dirname(__DIR__);
$penyimpanan = "$akar/storage/uji";
$port = 8765;
passthru('rm -rf ' . escapeshellarg($penyimpanan));
mkdir($penyimpanan, 0700, true);
passthru('php ' . escapeshellarg("$akar/bin/siapkan.php") . ' --demo --ulang --nama=menfesshub_uji --penyimpanan=' . escapeshellarg($penyimpanan) . ' >/dev/null', $kode);
$kode === 0 || exit("Gagal menyiapkan database uji.\n");
putenv('MENFESS_DB=menfesshub_uji');
putenv("MENFESS_STORAGE=$penyimpanan");
// Uji tidak boleh memakai pengaturan SMTP asli.
putenv("MENFESS_SMTP=$penyimpanan/smtp.php");
require "$akar/src/bootstrap.php";
$SANDI = (require "$akar/database/akun-contoh.php")['kata_sandi'];

$server = proc_open(['php', '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=10M', '-S', "localhost:$port", '-t', "$akar/public", "$akar/public/index.php"],
    [1 => ['file', "$penyimpanan/server.log", 'w'], 2 => ['file', "$penyimpanan/server.log", 'a']], $pipa, $akar,
    getenv() + ['MENFESS_DB' => 'menfesshub_uji', 'MENFESS_STORAGE' => $penyimpanan, 'MENFESS_SMTP' => "$penyimpanan/smtp.php"]);
register_shutdown_function(static function () use ($server) { proc_terminate($server); });
for ($i = 0; $i < 50 && !@fsockopen('localhost', $port); $i++) {
    usleep(100000);
}

final class Klien
{
    private string $toples;
    public string $isi = '';
    public string $kepala = '';
    public int $status = 0;

    public function __construct(private string $dasar, string $dir)
    {
        $this->toples = tempnam($dir, 'kue');
    }

    public function minta(string $jalur, ?array $data = null): self
    {
        $c = curl_init($this->dasar . $jalur);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->toples,
            CURLOPT_COOKIEFILE => $this->toples, CURLOPT_USERAGENT => 'UjiMenfess Chrome/1']);
        if ($data !== null) {
            $berkas = array_filter($data, static fn ($v) => $v instanceof CURLFile);
            curl_setopt($c, CURLOPT_POSTFIELDS, $berkas ? $data : http_build_query($data));
        }
        $r = curl_exec($c);
        $n = curl_getinfo($c, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $this->kepala = substr($r, 0, $n);
        $this->isi = substr($r, $n);
        unset($c);
        return $this;
    }

    public function token(string $dari = '/'): string
    {
        $this->minta($dari);
        if ($this->status === 303) {
            $this->minta($this->lokasi());
        }
        preg_match('/name="_token" value="([a-f0-9]+)"/', $this->isi, $m);
        return $m[1] ?? '';
    }

    public function kirim(string $jalur, array $data = [], string $dari = '/'): self
    {
        return $this->minta($jalur, ['_token' => $this->token($dari)] + $data);
    }

    public function ikuti(): self
    {
        return $this->status === 303 ? $this->minta($this->lokasi()) : $this;
    }

    public function lokasi(): string
    {
        return preg_match('/^Location:\s*(\S+)/mi', $this->kepala, $m) ? $m[1] : '';
    }

    public function buka(string $jalur): self
    {
        return $this->minta($jalur);
    }

    public function idSesi(): string
    {
        return preg_match('/\tmenfesshub\t(\S+)/', file_get_contents($this->toples), $m) ? $m[1] : '';
    }
}

$lulus = 0;
$gagal = [];
function adaBerkas(string $p): bool
{
    clearstatcache();
    return is_file($p);
}
function cek(string $nama, bool $benar): void
{
    global $lulus, $gagal;
    if ($benar) {
        $lulus++;
    } else {
        $gagal[] = $nama;
        echo "GAGAL: $nama\n";
    }
}
$dir = $penyimpanan;
$baru = static fn () => new Klien("http://localhost:$port", $dir);
$masuk = static function (string $nim, ?string $sandi = null) use ($baru, $SANDI): Klien {
    $k = $baru();
    $k->kirim('/masuk', ['nim' => $nim, 'kataSandi' => $sandi ?? $SANDI], '/masuk');
    return $k;
};
$idNim = static fn (string $nim) => Pengguna::cariNim($nim)?->idPengguna();
$jumlahSurel = static fn () => count(glob("$penyimpanan/surel/*.txt") ?: []);
$surelUntuk = static function (string $email) use ($penyimpanan): string {
    $f = glob("$penyimpanan/surel/*.txt") ?: [];
    usort($f, static fn ($a, $b) => (filectime($a) <=> filectime($b)));
    $hasil = '';
    foreach ($f as $x) {
        if (str_contains($t = file_get_contents($x), "Kepada : $email")) {
            $hasil .= $t;
        }
    }
    return $hasil;
};

// Berkas uji
$png = "$dir/kecil.png";
$g = imagecreatetruecolor(40, 30); imagepng($g, $png);
$jpg = "$dir/kecil.jpg"; imagejpeg($g, $jpg);
$palsu = "$dir/palsu.jpg"; file_put_contents($palsu, '<?php echo 1; ?>');
$besar = "$dir/besar.png"; copy($png, $besar); file_put_contents($besar, str_repeat("\0", 2 * 1024 * 1024 + 10), FILE_APPEND);
$f = static fn (string $p) => new CURLFile($p, 'image/jpeg', basename($p));

// NFR-18, NFR-19, NFR-22
$t = $baru()->buka('/');
cek('Tamu dialihkan ke halaman Masuk', $t->status === 303 && $t->lokasi() === '/masuk');
$t->buka('/masuk');
foreach (['Content-Security-Policy', 'X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'] as $h) {
    cek("Header $h ada", stripos($t->kepala, "$h:") !== false);
}
cek('Cookie sesi HttpOnly, Secure, SameSite=Lax', preg_match('/Set-Cookie: menfesshub=.*secure.*httponly.*samesite=lax/i', $baru()->buka('/masuk')->kepala) === 1);
cek('POST tanpa token CSRF ditolak', $baru()->minta('/masuk', ['nim' => '1', 'kataSandi' => 'x'])->status === 419);
cek('Berkas di luar folder publik tidak dapat diunduh', $baru()->buka('/../database/akun-contoh.php')->status !== 200 && !str_contains($baru()->buka('/config/lokal.php')->isi, 'db_sandi'));

// UC-04, NFR-20
$k = $masuk('202112345', 'salah-sekali');
cek('Sandi salah: pesan netral', str_contains($k->isi, 'NIM atau kata sandi salah'));
cek('NIM tak terdaftar: pesan sama', str_contains($masuk('999999999', 'x')->isi, 'NIM atau kata sandi salah'));
cek('Akun menunggu ditolak', str_contains($masuk('202112888')->isi, 'Menunggu verifikasi'));
cek('Akun suspend ditolak dengan tanggal', str_contains($masuk('202011455')->isi, 'Akun ditangguhkan sampai'));
cek('Akun nonaktif ditolak', str_contains($masuk('202010777')->isi, 'Akun dinonaktifkan'));
cek('Status akun tidak bocor bila sandi salah', !str_contains($masuk('202010777', 'salah-sekali')->isi, 'dinonaktifkan'));
for ($i = 0; $i < 5; $i++) { $masuk('888888888', 'x'); }
cek('Batas percobaan login (429)', $masuk('888888888', 'x')->status === 429);
Database::jalankan('DELETE FROM percobaan_login');

$budi = $masuk('202112345');
cek('Anggota berhasil masuk', $budi->status === 303 && $budi->lokasi() === '/');
$sebelumId = $budi->idSesi();
$admin = $masuk('201911001');
cek('Admin berhasil masuk', $admin->status === 303);

// UC-01, UC-02, UC-03
$data = ['nim' => '202399001', 'namaLengkap' => 'Calon Uji', 'email' => 'calon@contoh.test', 'kataSandi' => 'rahasia-123'];
$c = $baru();
$c->kirim('/daftar', ['nim' => '', 'namaLengkap' => '', 'email' => 'x@', 'kataSandi' => '1234567'], '/daftar');
cek('Daftar: isian kosong/salah ditolak', $c->status === 422 && str_contains($c->isi, 'NIM wajib diisi') && str_contains($c->isi, 'Format email tidak valid') && str_contains($c->isi, 'minimal 8 karakter') && str_contains($c->isi, 'Foto KTM wajib'));
cek('Daftar: NIM ganda ditolak', str_contains($c->kirim('/daftar', ['nim' => '202112345', 'fotoKtm' => $f($png)] + $data, '/daftar')->isi, 'NIM sudah terdaftar'));
cek('Daftar: berkas bukan gambar ditolak (finfo)', str_contains($c->kirim('/daftar', ['fotoKtm' => $f($palsu)] + $data, '/daftar')->isi, 'harus JPG atau PNG'));
cek('Daftar: lebih dari 2 MB ditolak', str_contains($c->kirim('/daftar', ['fotoKtm' => $f($besar)] + $data, '/daftar')->isi, 'harus JPG atau PNG'));
$c->kirim('/daftar', ['fotoKtm' => $f($jpg)] + $data, '/daftar');
cek('Daftar berhasil', $c->status === 303 && $c->lokasi() === '/daftar/berhasil');
$calon = Pengguna::cariNim('202399001');
cek('Sandi disimpan sebagai hash Argon2id', str_starts_with((string) Database::nilai('SELECT kataSandiHash FROM pengguna WHERE nim = ?', ['202399001']), '$argon2id$'));
$ktm = "$penyimpanan/ktm/" . $calon->fotoKtm();
cek('Foto KTM tersimpan di luar folder publik dengan nama acak', is_file($ktm) && preg_match('/^[a-f0-9]{32}\.jpg$/', $calon->fotoKtm()) === 1);
$cid = $calon->idPengguna();
cek('Admin dapat melihat KTM', $admin->buka("/admin/ktm/$cid")->status === 200);
cek('Anggota tidak dapat melihat KTM', $budi->buka("/admin/ktm/$cid")->status === 403);
cek('Tolak tanpa alasan ditolak', $admin->kirim("/admin/verifikasi/$cid", ['keputusan' => 'tolak', 'alasan' => ''])->status === 422);
$admin->kirim("/admin/verifikasi/$cid", ['keputusan' => 'tolak', 'alasan' => 'Foto buram']);
cek('Tolak: status Ditolak, KTM terhapus, email berisi alasan', Pengguna::cari($cid)->statusAkun() === StatusAkun::Ditolak && !adaBerkas($ktm) && str_contains($surelUntuk('calon@contoh.test'), 'Foto buram'));
$c = $masuk('202399001', 'rahasia-123');
cek('Login ditolak menampilkan alasan dan Ajukan Ulang', str_contains($c->isi, 'Foto buram') && str_contains($c->isi, 'Ajukan Ulang'));
$c->kirim('/ajukan-ulang', ['namaLengkap' => 'Calon Uji', 'email' => 'calon@contoh.test', 'kataSandi' => '', 'fotoKtm' => $f($png)], '/ajukan-ulang');
cek('Ajukan ulang pada akun yang sama', $c->status === 303 && Pengguna::cari($cid)->statusAkun() === StatusAkun::MenungguVerifikasi);
$ktm = "$penyimpanan/ktm/" . Pengguna::cari($cid)->fotoKtm();
$admin->kirim("/admin/verifikasi/$cid", ['keputusan' => 'setuju']);
cek('Setuju: Terverifikasi, KTM terhapus, fotoKtm kosong', Pengguna::cari($cid)->statusAkun() === StatusAkun::Terverifikasi && !adaBerkas($ktm) && Pengguna::cari($cid)->fotoKtm() === null);
$uji = $masuk('202399001', 'rahasia-123');
cek('Akun yang disetujui dapat masuk', $uji->status === 303);

// NFR-06: peran diperiksa di server
foreach (['/admin', '/admin/verifikasi', '/admin/laporan', '/admin/akun', '/admin/laporan/1'] as $u) {
    cek("Anggota ditolak pada GET $u", $budi->buka($u)->status === 403);
}
foreach (["/admin/verifikasi/$cid", '/admin/laporan/1/takedown', '/admin/postingan/1/takedown', '/admin/identitas', "/admin/akun/$cid/poin", "/admin/akun/$cid/sanksi", "/admin/akun/$cid/pulihkan"] as $u) {
    cek("Anggota ditolak pada POST $u", $budi->kirim($u, ['objekJenis' => 'Postingan', 'objekId' => 1, 'alasan' => 'x'])->status === 403);
}

// UC-09 .. UC-12
cek('Teks kosong ditolak', $uji->kirim('/postingan', ['teks' => '   ', 'kategori' => ''])->status === 422);
cek('Teks 1001 karakter ditolak', $uji->kirim('/postingan', ['teks' => str_repeat('a', 1001), 'kategori' => ''])->status === 422);
cek('Foto palsu pada postingan ditolak', $uji->kirim('/postingan', ['teks' => 'x', 'kategori' => '', 'foto' => $f($palsu)])->status === 422);
$uji->kirim('/postingan', ['teks' => str_repeat('é', 1000), 'kategori' => '']);
cek('Teks tepat 1000 karakter diterima', $uji->status === 303);
Database::jalankan('DELETE FROM postingan WHERE idPembuat = ?', [$cid]); // postingan bernama disingkirkan agar uji kebocoran akurat
$uji->kirim('/postingan', ['teks' => 'RAHASIA-ANON <script>alert(1)</script>', 'kategori' => 'Kehilangan', 'anonim' => '1', 'foto' => $f($jpg)]);
$pid = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
cek('Postingan anonim langsung tayang', $uji->status === 303);
$halaman = $budi->buka('/')->isi;
cek('Keluaran di-escape', str_contains($halaman, '&lt;script&gt;alert(1)') && !str_contains($halaman, '<script>alert'));
$bocor = static fn (string $html) => str_contains($html, 'Calon Uji') || str_contains($html, '202399001') || preg_match("#/profil/$cid\b|/media/profil/$cid\b#", $html) === 1;
$uji->kirim('/profil/foto', ['foto' => $f($png)], '/profil');
foreach (['/', '/?kategori=Kehilangan', '/?parsial=1', "/postingan/$pid"] as $u) {
    cek("Identitas anonim tidak bocor ke anggota: $u", str_contains($budi->buka($u)->isi, 'RAHASIA-ANON') && !$bocor($budi->isi));
    cek("Identitas anonim tidak tampil di tampilan umum Admin: $u", !$bocor($admin->buka($u)->isi));
}
cek('Postingan anonim tersembunyi di profil bagi orang lain', !str_contains($budi->buka("/profil/$cid")->isi, 'RAHASIA-ANON') && !str_contains($admin->buka("/profil/$cid")->isi, 'RAHASIA-ANON'));
cek('Pemilik melihat postingan anonimnya', str_contains($uji->buka('/profil')->isi, 'RAHASIA-ANON'));
cek('Poin pelanggaran tidak tampil ke anggota lain', !str_contains($budi->buka("/profil/$cid")->isi, 'Poin pelanggaran'));
cek('Filter Info Kampus tidak memuat Kehilangan', !str_contains($budi->buka('/?kategori=InfoKampus')->isi, 'RAHASIA-ANON'));
cek('Foto postingan dapat dibuka anggota', $budi->buka("/media/foto/$pid")->status === 200);
cek('Foto tidak dapat dibuka tamu', $baru()->buka("/media/foto/$pid")->status === 303);
cek('Bukan pembuat tidak dapat mengedit', $budi->kirim("/postingan/$pid/edit", ['teks' => 'diubah', 'kategori' => ''])->status === 403);
cek('Bukan pembuat tidak dapat menghapus', $budi->kirim("/postingan/$pid/hapus")->status === 403);
cek('Admin pun tidak dapat mengedit milik orang lain', $admin->kirim("/postingan/$pid/edit", ['teks' => 'diubah', 'kategori' => ''])->status === 403);
$uji->kirim("/postingan/$pid/edit", ['teks' => 'RAHASIA-ANON diperbarui', 'kategori' => 'Kehilangan', 'anonim' => '0']);
cek('Edit berpenanda diedit, pilihan anonim tetap', str_contains($uji->buka("/postingan/$pid")->isi, 'diedit') && Postingan::cari($pid)->anonim());

// UC-13 .. UC-16
cek('Komentar kosong ditolak', $uji->kirim("/postingan/$pid/komentar", ['isi' => ''])->status === 422);
cek('Komentar 501 karakter ditolak', $uji->kirim("/postingan/$pid/komentar", ['isi' => str_repeat('b', 501)])->status === 422);
$uji->kirim("/postingan/$pid/komentar", ['isi' => 'KOMENTAR-ANON', 'anonim' => '1']);
$kid = (int) Database::nilai('SELECT MAX(idKomentar) FROM komentar');
$budi->buka("/postingan/$pid");
cek('Komentar anonim tidak bocor', str_contains($budi->isi, 'KOMENTAR-ANON') && !$bocor($budi->isi));
cek('Komentar Saya memuat komentar anonim sendiri saja', str_contains($uji->buka('/komentar-saya')->isi, 'KOMENTAR-ANON') && !str_contains($budi->buka('/komentar-saya')->isi, 'KOMENTAR-ANON'));
cek('Bukan pembuat tidak dapat mengedit komentar', $budi->kirim("/komentar/$kid/edit", ['isi' => 'x'])->status === 403);
cek('Bukan pembuat tidak dapat menghapus komentar', $budi->kirim("/komentar/$kid/hapus")->status === 403);
$uji->kirim("/komentar/$kid/edit", ['isi' => 'KOMENTAR-ANON dua']);
cek('Edit komentar berpenanda diedit', Komentar::cari($kid)->diedit());

// UC-17
cek('Pembuat tidak dapat melaporkan sendiri', $uji->kirim("/postingan/$pid/lapor", ['alasan' => 'Spam'])->status === 403);
cek('Admin tidak memakai fitur lapor', $admin->kirim("/postingan/$pid/lapor", ['alasan' => 'Spam'])->status === 403);
cek('Alasan wajib dipilih', $budi->kirim("/postingan/$pid/lapor", ['alasan' => ''])->status === 422);
$budi->kirim("/postingan/$pid/lapor", ['alasan' => 'Hoaks', 'keterangan' => 'tidak benar']);
cek('Laporan diterima, postingan tetap tayang', $budi->status === 303 && !Postingan::cari($pid)->ditakedown());
$budi->kirim("/postingan/$pid/lapor", ['alasan' => 'Spam']);
cek('Laporan ganda ditolak', str_contains($budi->buka("/postingan/$pid")->isi, 'sudah pernah melaporkan') && Postingan::cari($pid)->jumlahPelapor() === 1);

// UC-18 .. UC-20
cek('Daftar laporan tidak membuka identitas anonim', str_contains($admin->buka('/admin/laporan')->isi, 'RAHASIA-ANON') && !$bocor($admin->isi) && !$bocor($admin->buka("/admin/laporan/$pid")->isi));
$nLog = static fn () => (int) Database::nilai("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'LihatIdentitasAnonim'");
$sblm = $nLog();
$admin->kirim('/admin/identitas', ['objekJenis' => 'Postingan', 'objekId' => $pid]);
$alamat = $admin->lokasi();
cek('Lihat Pembuat dijawab pengalihan ke GET, bukan halaman hasil POST', $admin->status === 303 && $alamat === "/admin/identitas?jenis=Postingan&id=$pid" && !$bocor($admin->isi));
$admin->ikuti();
cek('Admin melihat identitas dan akses tercatat', str_contains($admin->isi, 'Calon Uji') && str_contains($admin->isi, '202399001') && $nLog() === $sblm + 1);
// Back atau muat ulang meminta alamat yang sama lagi
$admin->buka($alamat);
cek('Membuka ulang identitas (Back) kembali ke postingan tanpa identitas dan tanpa log baru', $admin->status === 303 && $admin->lokasi() === "/postingan/$pid" && !$bocor($admin->isi) && $nLog() === $sblm + 1);
cek('Setelah kembali, Admin diberi penjelasan', str_contains($admin->ikuti()->isi, 'Tekan Lihat Pembuat lagi') && !$bocor($admin->isi));
$admin->kirim('/admin/identitas', ['objekJenis' => 'Komentar', 'objekId' => $kid])->ikuti();
cek('Identitas komentar anonim juga tercatat', str_contains($admin->isi, '202399001') && $nLog() === $sblm + 2);
cek('Identitas tidak dapat diminta lewat tautan GET', $admin->buka("/admin/identitas?jenis=Postingan&id=$pid")->status === 303 && !$bocor($admin->isi) && $nLog() === $sblm + 2);
cek('GET identitas tanpa atau dengan parameter tidak sah aman', $admin->buka('/admin/identitas')->lokasi() === '/' && $admin->buka('/admin/identitas?jenis[]=x&id=abc')->lokasi() === '/' && $nLog() === $sblm + 2);
cek('Anggota ditolak pada GET identitas', $budi->buka("/admin/identitas?jenis=Postingan&id=$pid")->status === 403);
foreach (['UPDATE log_akses SET keterangan = 1', 'DELETE FROM log_akses'] as $sql) {
    try { Database::jalankan($sql); $ditolak = false; } catch (PDOException) { $ditolak = true; }
    cek("Log tidak dapat diubah/dihapus oleh akun aplikasi ($sql)", $ditolak);
}
$lap = (int) Database::nilai('SELECT idLaporan FROM laporan WHERE idPostingan = ?', [$pid]);
$h = $admin->buka("/admin/laporan/$pid")->isi;
cek('Panel Admin tidak menawarkan Tolak Laporan', !str_contains($h, 'Tolak') && str_contains($h, "/admin/laporan/$lap/takedown"));
$admin->kirim("/admin/laporan/$lap/keputusan", ['keputusan' => 'Tolak']);
cek('Rute keputusan lama sudah tidak ada, laporan tetap terbuka', $admin->status === 404 && Laporan::cari($lap)->status() === StatusLaporan::BelumDitinjau && !Postingan::cari($pid)->ditakedown());
$sari = $masuk('202115004');
$sari->kirim("/postingan/$pid/lapor", ['alasan' => 'SARA']);
$lap2 = (int) Database::nilai('SELECT MAX(idLaporan) FROM laporan');
$admin->kirim("/admin/laporan/$lap2/takedown");
cek('Takedown dari laporan tanpa alasan ditolak, laporan tetap terbuka', !Postingan::cari($pid)->ditakedown() && Laporan::cari($lap2)->status() === StatusLaporan::BelumDitinjau);
$admin->kirim("/admin/laporan/$lap2/takedown", ['alasan' => 'ALASAN-SARA-POS']);
cek('Takedown dari laporan memutuskan semua laporan terbuka pada postingan itu', Postingan::cari($pid)->ditakedown() && (int) Database::nilai("SELECT COUNT(*) FROM laporan WHERE idLaporan IN (?, ?) AND keputusan = 'Takedown'", [$lap, $lap2]) === 2);
cek('Laporan yang sudah diputuskan tidak dapat diputuskan lagi', $admin->kirim("/admin/laporan/$lap2/takedown", ['alasan' => 'sekali lagi'])->status === 409);
cek('Postingan takedown hilang dari feed', !str_contains($budi->buka('/')->isi, 'RAHASIA-ANON'));
cek('Detail takedown tidak dapat dibuka anggota lain', $budi->buka("/postingan/$pid")->status === 404);
cek('Pembuat tetap melihat postingannya beserta catatan dan alasan', $uji->buka("/postingan/$pid")->status === 200 && str_contains($uji->isi, 'RAHASIA-ANON') && str_contains($uji->isi, Postingan::CATATAN_TAKEDOWN) && str_contains($uji->isi, 'Alasan: ALASAN-SARA-POS'));
cek('Foto takedown tidak dapat dibuka anggota', $budi->buka("/media/foto/$pid")->status === 404);
cek('Takedown ganda ditolak', $admin->kirim("/admin/postingan/$pid/takedown", ['alasan' => 'sekali lagi'])->status === 409);
$admin->kirim('/admin/postingan/1/takedown', ['alasan' => 'tanpa laporan']);
cek('Takedown tanpa laporan tercatat', Postingan::cari(1)->ditakedown() && (int) Database::nilai("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'Takedown' AND objekId = 1") === 1);

// UC-21, UC-22
foreach ([1 => 'Peringatan', 2 => 'PeringatanAkhir'] as $n => $jenis) {
    $s = $jumlahSurel();
    $admin->kirim("/admin/akun/$cid/poin", ['alasan' => "langgar $n"]);
    cek("Poin $n: $jenis tanpa email", Pengguna::cari($cid)->poinPelanggaran() === $n && Pengguna::cari($cid)->statusAkun() === StatusAkun::Terverifikasi && $jumlahSurel() === $s && Database::nilai('SELECT jenis FROM sanksi ORDER BY idSanksi DESC LIMIT 1') === $jenis);
}
foreach ([3 => 3, 4 => 7] as $n => $hari) {
    $s = $jumlahSurel();
    $admin->kirim("/admin/akun/$cid/poin", ['alasan' => "langgar $n"]);
    $a = Pengguna::cari($cid);
    cek("Poin $n: suspend $hari hari dengan email", $a->statusAkun() === StatusAkun::Suspend && abs(strtotime($a->suspendSampai()) - strtotime("+$hari days")) < 60 && $jumlahSurel() === $s + 1);
}
cek('Sesi akun yang disuspend langsung gugur', $uji->buka('/')->status === 303);
$admin->kirim("/admin/akun/$cid/poin", ['alasan' => 'langgar 5']);
cek('Poin 5: nonaktif permanen', Pengguna::cari($cid)->statusAkun() === StatusAkun::Nonaktif);
$admin->kirim("/admin/akun/$cid/pulihkan");
cek('Pulihkan akun', Pengguna::cari($cid)->statusAkun() === StatusAkun::Terverifikasi && $masuk('202399001', 'rahasia-123')->status === 303);
$admin->kirim("/admin/akun/$cid/sanksi", ['jenis' => 'Suspend', 'hari' => 14, 'alasan' => 'langsung']);
cek('Sanksi langsung suspend', Pengguna::cari($cid)->statusAkun() === StatusAkun::Suspend && str_contains($surelUntuk('calon@contoh.test'), 'langsung'));
Database::jalankan('UPDATE pengguna SET suspendSampai = ? WHERE idPengguna = ?', [date('Y-m-d H:i:s', time() - 5), $cid]);
cek('Suspend yang habis: dapat masuk lagi', $masuk('202399001', 'rahasia-123')->status === 303);
$admin->kirim("/admin/akun/$cid/sanksi", ['jenis' => 'NonaktifPermanen', 'alasan' => 'berat']);
cek('Sanksi langsung nonaktif', Pengguna::cari($cid)->statusAkun() === StatusAkun::Nonaktif);
cek('Akun Admin tidak dapat disanksi', $admin->kirim('/admin/akun/' . $idNim('201911001') . '/sanksi', ['jenis' => 'NonaktifPermanen', 'alasan' => 'x'])->status === 403);

// UC-06
$r = $baru();
$r->kirim('/lupa-sandi', ['nim' => '777777777'], '/lupa-sandi'); $netral1 = str_contains($r->isi, 'Jika NIM terdaftar');
$r->kirim('/lupa-sandi', ['nim' => '202113002'], '/lupa-sandi');
cek('Reset: pesan netral', $netral1 && str_contains($r->isi, 'Jika NIM terdaftar'));
preg_match_all('/sementara Anda: (\S+)/', $surelUntuk('rina@contoh.test'), $m);
$sementara = end($m[1]) ?: '';
cek('Reset: sandi sementara terkirim dan tersimpan sebagai hash', strlen($sementara) === 12 && !str_contains((string) Database::nilai("SELECT sandiSementaraHash FROM pengguna WHERE nim = '202113002'"), $sementara));
$rina = $masuk('202113002', $sementara);
cek('Masuk dengan sandi sementara wajib ganti', $rina->lokasi() === '/ganti-sandi' && $rina->buka('/')->lokasi() === '/ganti-sandi' && $rina->buka('/komentar-saya')->lokasi() === '/ganti-sandi');
$rina->kirim('/ganti-sandi', ['kataSementara' => $sementara, 'kataBaru' => 'sandi-baru-9', 'ulangi' => 'sandi-baru-9'], '/ganti-sandi');
cek('Ganti sandi berhasil', $rina->status === 303 && $rina->buka('/')->status === 200);
cek('Sandi lama dan sementara tidak berlaku lagi', $masuk('202113002')->status === 200 && $masuk('202113002', $sementara)->status === 200 && $masuk('202113002', 'sandi-baru-9')->status === 303);

// UC-24, UC-23
$budi->kirim('/profil/foto', ['foto' => $f($palsu)], '/profil');
cek('Ganti foto palsu ditolak', str_contains($budi->buka('/profil')->isi, 'Foto lama tetap dipakai'));
$budi->kirim('/profil/foto', ['foto' => $f($png)], '/profil');
cek('Ganti foto profil', Pengguna::cariNim('202112345')->fotoProfil() !== null);

// Hapus, feed bertahap, sesi, logout
$budi->kirim('/postingan', ['teks' => 'AKAN-DIHAPUS', 'kategori' => '']);
$hid = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$budi->kirim("/komentar/$kid/hapus");
$budi->kirim("/postingan/$hid/hapus");
cek('Hapus postingan sendiri', Postingan::cari($hid) === null && $budi->buka("/postingan/$hid")->status === 404);
for ($i = 0; $i < 25; $i++) {
    Database::jalankan('INSERT INTO postingan (idPembuat, teks, waktuDibuat) VALUES (?, ?, ?)', [$idNim('202112345'), "isi $i", sekarang()]);
}
cek('Feed memuat 20 pertama lalu bertahap', substr_count($budi->buka('/')->isi, '<article class="pos ') === 20 && str_contains($budi->isi, 'data-muat'));
$file = "$penyimpanan/sesi/sess_" . $budi->idSesi();
file_put_contents($file, preg_replace('/aktifTerakhir\|i:\d+/', 'aktifTerakhir|i:' . (time() - 1801), file_get_contents($file)));
cek('Sesi berakhir setelah 30 menit diam', $budi->buka('/')->lokasi() === '/masuk');
$lama = $admin->idSesi();
$admin->kirim('/keluar');
cek('Logout memperbarui ID sesi', $admin->idSesi() !== $lama && $admin->buka('/admin')->status === 303);

// Notifikasi (database dipakai apa adanya setelah alur di atas)
$jml = static fn (string $nim, string $jenis = '') => (int) Database::nilai(
    'SELECT COUNT(*) FROM notifikasi WHERE idPenerima = ?' . ($jenis ? " AND jenis = '$jenis'" : ''), [$idNim($nim)]);
cek('Notifikasi verifikasi tercatat (ditolak lalu disetujui)', $jml('202399001', 'HasilVerifikasi') === 2);
cek('Semua sanksi, termasuk peringatan, memberi notifikasi', $jml('202399001', 'Sanksi') === 7);
cek('Takedown memberi notifikasi pada pemilik', $jml('202399001', 'Takedown') === 1);
cek('Pelapor mendapat notifikasi keputusan', $jml('202112345', 'KeputusanLaporan') >= 1 && $jml('202115004', 'KeputusanLaporan') >= 1);
$rina = $masuk('202113002', 'sandi-baru-9');
$dimas = $masuk('202114003');
$sari = $masuk('202115004');
Database::jalankan('DELETE FROM notifikasi');
$rina->kirim('/postingan', ['teks' => 'POS-RINA', 'kategori' => '']);
$rp = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$rina->kirim("/postingan/$rp/komentar", ['isi' => 'balasan sendiri']);
cek('Komentar sendiri tidak memberi notifikasi', $jml('202113002') === 0);
$dimas->kirim("/postingan/$rp/komentar", ['isi' => 'KOMENTAR-RAHASIA', 'anonim' => '1']);
$ka = (int) Database::nilai('SELECT MAX(idKomentar) FROM komentar');
$sari->kirim("/postingan/$rp/komentar", ['isi' => 'komentar terang']);
cek('Komentar orang lain memberi notifikasi', $jml('202113002', 'KomentarBaru') === 2);
$rina->buka('/notifikasi');
cek('Halaman notifikasi memuat komentar dan penanda belum dibaca', str_contains($rina->isi, 'Anonim mengomentari') && str_contains($rina->isi, 'Sari Dewi mengomentari') && str_contains($rina->isi, 'aria-label="2 belum dibaca"'));
$dimasId = $idNim('202114003');
cek('Notifikasi komentar anonim tidak membocorkan identitas', !str_contains($rina->isi, 'Dimas') && !str_contains($rina->isi, '202114003') && !preg_match("#/(media/)?profil/$dimasId\b#", $rina->isi));
$na = (int) Database::nilai('SELECT idNotifikasi FROM notifikasi WHERE idKomentar = ?', [$ka]);
cek('Orang lain tidak dapat membuka notifikasi', $sari->kirim("/notifikasi/$na/buka")->status === 404 && !Notifikasi::cari($na)->sudahDibaca());
cek('Notifikasi tidak muncul pada daftar orang lain', !str_contains($sari->buka('/notifikasi')->isi, 'KOMENTAR-RAHASIA'));
cek('Buka notifikasi tanpa token CSRF ditolak', $rina->minta("/notifikasi/$na/buka", [])->status === 419);
$rina->kirim("/notifikasi/$na/buka");
cek('Membuka notifikasi menandai dibaca dan menuju komentarnya', $rina->lokasi() === "/postingan/$rp?lihat=$ka#k$ka" && Notifikasi::cari($na)->sudahDibaca());
$rina->kirim('/notifikasi/baca-semua');
cek('Tandai semua dibaca', Notifikasi::jumlahBelumDibaca($idNim('202113002')) === 0);
$dimas->kirim("/komentar/$ka/hapus");
cek('Hapus komentar menghapus notifikasinya', Notifikasi::cari($na) === null);
$dimas->kirim("/postingan/$rp/lapor", ['alasan' => 'Spam']);
$lr = (int) Database::nilai('SELECT MAX(idLaporan) FROM laporan');
$admin = $masuk('201911001');
$admin->kirim("/admin/laporan/$lr/takedown", ['alasan' => 'ALASAN-NOTIF']);
$dimas->buka('/notifikasi');
cek('Notifikasi pelapor tidak memuat identitas pembuat', str_contains($dimas->isi, 'yang Anda laporkan di-takedown') && !str_contains($dimas->isi, 'Rina') && !str_contains($dimas->isi, 'ALASAN-NOTIF'));
$nt = (int) Database::nilai("SELECT idNotifikasi FROM notifikasi WHERE jenis = 'Takedown' AND idPenerima = ?", [$idNim('202113002')]);
$rina->kirim("/notifikasi/$nt/buka");
cek('Notifikasi takedown membawa pembuat ke postingannya', $rina->lokasi() === "/postingan/$rp" && str_contains($rina->buka('/notifikasi')->isi, 'Alasan: ALASAN-NOTIF'));
$nx = Notifikasi::buat(JenisNotifikasi::KomentarBaru, $idNim('202115004'), 'membalas komentar Anda', $rp);
$sari->kirim("/notifikasi/{$nx->idNotifikasi()}/buka");
cek('Notifikasi orang lain tidak menuju postingan yang di-takedown', $sari->lokasi() === '/notifikasi?tidak_tersedia=1');
cek('Pesan postingan tidak tersedia ditampilkan (FR-45)', str_contains($sari->buka('/notifikasi?tidak_tersedia=1')->isi, 'Postingan ini sudah tidak tersedia.'));
$nv = Notifikasi::buat(JenisNotifikasi::Sanksi, $idNim('202113002'), 'uji');
$rina->kirim("/notifikasi/{$nv->idNotifikasi()}/buka");
cek('Notifikasi tanpa postingan tidak menampilkan pesan tidak tersedia', $rina->lokasi() === '/notifikasi');

// Balasan komentar (satu tingkat)
Database::jalankan('DELETE FROM notifikasi');
$rina->kirim('/postingan', ['teks' => 'POS-BALAS', 'kategori' => '']);
$bp = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$maks = static fn () => (int) Database::nilai('SELECT MAX(idKomentar) FROM komentar');
$rina->kirim('/postingan', ['teks' => 'POS-LAIN', 'kategori' => '']);
$lain = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$dimas->kirim("/postingan/$bp/komentar", ['isi' => 'INDUK-DIMAS']);
$induk = $maks();
Database::jalankan('DELETE FROM notifikasi');
$sari->kirim("/postingan/$bp/komentar", ['isi' => 'BALASAN-ANON', 'idDibalas' => $induk, 'anonim' => '1']);
$anak = $maks();
cek('Balasan tersimpan dengan idInduk', $sari->status === 303 && Komentar::cari($anak)->idInduk() === $induk);
cek('Balasan memberi notifikasi ke pemilik komentar induk dan pemilik postingan', $jml('202114003', 'KomentarBaru') === 1 && $jml('202113002', 'KomentarBaru') === 1 && $jml('202115004') === 0);
$sariId = $idNim('202115004');
$tanpaSari = static fn (string $h) => !str_contains($h, 'Sari Dewi') && !str_contains($h, '202115004') && !preg_match("#/(media/)?profil/$sariId\\b#", $h);
cek('Notifikasi balasan anonim: kalimat sesuai penerima, tanpa identitas', str_contains($dimas->buka('/notifikasi')->isi, 'Anonim membalas komentar Anda') && $tanpaSari($dimas->isi) && str_contains($rina->buka('/notifikasi')->isi, 'Anonim mengomentari postingan Anda') && $tanpaSari($rina->isi));
cek('Balasan anonim tidak membocorkan identitas di detail', str_contains($dimas->buka("/postingan/$bp")->isi, 'BALASAN-ANON') && $tanpaSari($dimas->isi) && $tanpaSari($admin->buka("/postingan/$bp")->isi));
$dimas->kirim("/postingan/$bp/komentar", ['isi' => 'INDUK-KEDUA']);
$induk2 = $maks();
$h = $rina->buka("/postingan/$bp")->isi;
cek('Balasan tampil di bawah induknya, sebelum komentar berikutnya', strpos($h, 'INDUK-DIMAS') < strpos($h, 'BALASAN-ANON') && strpos($h, 'BALASAN-ANON') < strpos($h, 'INDUK-KEDUA'));
cek('Tombol Balas ada pada komentar utama dan balasan', substr_count($h, 'name="idDibalas"') === 3);
cek('Balasan langsung ke komentar utama tidak diberi penanda @', Komentar::cari($anak)->idDibalas() === null && !str_contains($h, 'class="sebut"'));
Database::jalankan('DELETE FROM notifikasi');
$rina->kirim("/postingan/$bp/komentar", ['isi' => 'BALAS-KE-ANON', 'idDibalas' => $anak]);
$cucu = $maks();
cek('Membalas balasan masuk ke grup komentar utama yang sama', $rina->status === 303 && Komentar::cari($cucu)->idInduk() === $induk && Komentar::cari($cucu)->idDibalas() === $anak);
cek('Notifikasi ke pemilik balasan yang dituju dan pemilik komentar utama', $jml('202115004', 'KomentarBaru') === 1 && $jml('202114003', 'KomentarBaru') === 1 && $jml('202113002') === 0);
cek('Kalimat notifikasi sesuai peran penerima', str_contains($sari->buka('/notifikasi')->isi, 'membalas balasan Anda') && str_contains($dimas->buka('/notifikasi')->isi, 'membalas di utas komentar Anda'));
$dimas->buka("/postingan/$bp");
cek('Penanda balasan anonim tampil @Anonim tanpa identitas', preg_match('/<span class="sebut">@Anonim<\/span> BALAS-KE-ANON/', $dimas->isi) === 1 && $tanpaSari($dimas->isi) && $tanpaSari($admin->buka("/postingan/$bp")->isi));
$sari->kirim("/postingan/$bp/komentar", ['isi' => 'BALAS-KE-RINA', 'idDibalas' => $cucu]);
$cicit = $maks();
cek('Penanda balasan bernama tampil @nama dengan tautan profil', preg_match('#<a class="sebut" href="/profil/' . $idNim('202113002') . '">@Rina Putri</a> BALAS-KE-RINA#', $dimas->buka("/postingan/$bp")->isi) === 1 && Komentar::cari($cicit)->idInduk() === $induk);
Database::jalankan('DELETE FROM notifikasi');
$dimas->kirim("/postingan/$bp/komentar", ['isi' => 'balas di utas sendiri', 'idDibalas' => $cucu]);
cek('Penerima yang sama hanya satu notifikasi', $jml('202113002') === 1 && $jml('202114003') === 0 && $jml('202115004') === 0);
$rina->kirim("/komentar/$cucu/hapus");
cek('Menghapus satu balasan tidak menghapus balasan lain', Komentar::cari($cucu) === null && Komentar::cari($cicit) !== null && Komentar::cari($cicit)->idDibalas() === null && Komentar::cari($anak) !== null);
cek('Induk dari postingan lain ditolak', $rina->kirim("/postingan/$lain/komentar", ['isi' => 'x', 'idDibalas' => $induk])->status === 404);
cek('Induk yang tidak ada ditolak', $rina->kirim("/postingan/$bp/komentar", ['isi' => 'x', 'idDibalas' => 999999])->status === 404);
cek('Induk tidak sah ditolak, bukan dijadikan komentar biasa', $rina->kirim("/postingan/$bp/komentar", ['isi' => 'x', 'idDibalas' => 'abc'])->status === 404);
cek('Balasan kosong ditolak dan formulirnya tetap terbuka', $rina->kirim("/postingan/$bp/komentar", ['isi' => '', 'idDibalas' => $induk])->status === 422 && preg_match('/<details class="balas" open/', $rina->isi) === 1);
Database::jalankan('DELETE FROM notifikasi');
$dimas->kirim("/postingan/$bp/komentar", ['isi' => 'balas diri sendiri', 'idDibalas' => $induk]);
cek('Membalas komentar sendiri hanya memberi tahu pemilik postingan', $jml('202114003') === 0 && $jml('202113002') === 1);
Database::jalankan('DELETE FROM notifikasi');
$sari->kirim("/postingan/$bp/komentar", ['isi' => 'x', 'idDibalas' => $induk]);
$rina->kirim("/postingan/$bp/komentar", ['isi' => 'pemilik membalas', 'idDibalas' => $induk]);
cek('Pemilik postingan membalas: hanya pemilik induk diberi tahu', $jml('202113002') === 1 && $jml('202114003') === 2);
$rina->kirim("/postingan/$bp/komentar", ['isi' => 'komentar pemilik']);
$indukRina = $maks();
Database::jalankan('DELETE FROM notifikasi');
$sari->kirim("/postingan/$bp/komentar", ['isi' => 'x', 'idDibalas' => $indukRina]);
cek('Pemilik induk sekaligus pemilik postingan mendapat satu notifikasi', $jml('202113002') === 1 && str_contains($rina->buka('/notifikasi')->isi, 'membalas komentar Anda'));
cek('Bukan pemilik tidak dapat mengedit atau menghapus balasan', $dimas->kirim("/komentar/$anak/edit", ['isi' => 'x'])->status === 403 && $dimas->kirim("/komentar/$anak/hapus")->status === 403);
$sari->kirim("/komentar/$anak/edit", ['isi' => 'BALASAN-DIEDIT']);
cek('Pemilik dapat mengedit balasan', Komentar::cari($anak)->diedit() && Komentar::cari($anak)->idInduk() === $induk);
cek('Komentar Saya menandai balasan', str_contains($sari->buka('/komentar-saya')->isi, 'Balasan pada postingan'));
$admin->kirim('/admin/identitas', ['objekJenis' => 'Komentar', 'objekId' => $anak])->ikuti();
cek('Admin dapat membuka identitas balasan anonim (tercatat)', str_contains($admin->isi, '202115004'));
$dimas->kirim("/komentar/$induk/hapus");
cek('Hapus komentar induk ikut menghapus balasan dan notifikasinya', Komentar::cari($anak) === null && (int) Database::nilai('SELECT COUNT(*) FROM komentar WHERE idInduk = ?', [$induk]) === 0 && Komentar::cari($induk2) !== null);
$rina->kirim("/postingan/$bp/hapus");
cek('Hapus postingan beserta komentar berbalasan', Postingan::cari($bp) === null && Komentar::cari($indukRina) === null);

// Hanya 2 balasan pertama yang tampil
$rina->kirim('/postingan', ['teks' => 'POS-BANYAK', 'kategori' => '']);
$bn = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$rina->kirim("/postingan/$bn/komentar", ['isi' => 'AKAR-BANYAK']);
$ab = $maks();
$ids = [];
foreach (range(1, 5) as $i) {
    $sari->kirim("/postingan/$bn/komentar", ['isi' => "NOMOR-$i", 'idDibalas' => $ab]);
    $ids[$i] = $maks();
    if ($i === 2) {
        cek('Dua balasan: tidak ada tautan perluas', !str_contains($rina->buka("/postingan/$bn")->isi, 'class="lainnya"'));
    }
}
cek('Balasan baru dibuka langsung setelah dikirim', $sari->lokasi() === "/postingan/$bn?lihat={$ids[5]}#k{$ids[5]}");
$h = $rina->buka("/postingan/$bn")->isi;
$batas = strpos($h, 'class="lainnya"');
cek('Hanya 2 balasan pertama di luar bagian tersembunyi', $batas !== false && strpos($h, 'NOMOR-2') < $batas && strpos($h, 'NOMOR-3') > $batas && str_contains($h, 'Lihat 3 balasan lainnya') && str_contains($h, 'Sembunyikan') && !preg_match('/<details class="lainnya" open/', $h));
cek('Menuju balasan tersembunyi membuka grupnya', preg_match('/<details class="lainnya" open/', $rina->buka("/postingan/$bn?lihat={$ids[4]}")->isi) === 1);
cek('Mengedit balasan tersembunyi membuka grupnya', preg_match('/<details class="lainnya" open/', $sari->buka("/postingan/$bn?edit_komentar={$ids[4]}")->isi) === 1);
cek('Balasan gagal pada bagian tersembunyi membuka grupnya', $rina->kirim("/postingan/$bn/komentar", ['isi' => '', 'idDibalas' => $ids[5]])->status === 422 && preg_match('/<details class="lainnya" open/', $rina->isi) === 1);
cek('Parameter lihat yang tidak sah diabaikan', $rina->buka("/postingan/$bn?lihat=%3Cscript%3E")->status === 200 && !str_contains($rina->isi, '<script>'));

// Hapus berantai saat idDibalas masih terisi
$rina->kirim('/postingan', ['teks' => 'POS-RANTAI', 'kategori' => '']);
$rt = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$rantai = static function () use ($rina, $dimas, $sari, $rt, $maks): array {
    $dimas->kirim("/postingan/$rt/komentar", ['isi' => 'akar']);
    $akar = $maks();
    $sari->kirim("/postingan/$rt/komentar", ['isi' => 'b1', 'idDibalas' => $akar]);
    $b1 = $maks();
    $rina->kirim("/postingan/$rt/komentar", ['isi' => 'b2', 'idDibalas' => $b1]);
    $b2 = $maks();
    $sari->kirim("/postingan/$rt/komentar", ['isi' => 'b3', 'idDibalas' => $b2]);
    return [$akar, $b1, $b2, $maks()];
};
[$ra, $r1, $r2, $r3] = $rantai();
$dimas->kirim("/komentar/$ra/hapus");
cek('Hapus komentar utama menghapus seluruh rantai balasan', (int) Database::nilai('SELECT COUNT(*) FROM komentar WHERE idPostingan = ?', [$rt]) === 0);
$rantai();
$rina->kirim("/postingan/$rt/hapus");
cek('Hapus postingan dengan rantai balasan', Postingan::cari($rt) === null && (int) Database::nilai('SELECT COUNT(*) FROM komentar WHERE idPostingan = ?', [$rt]) === 0);

// Jumlah dilihat dan reaksi
$rina->kirim('/postingan', ['teks' => 'POS-REAKSI', 'kategori' => '', 'anonim' => 'on']);
$pr = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$dilihat = static fn () => Postingan::cari($pr)->jumlahDilihat();
$rina->buka("/postingan/$pr");
cek('Pembuat tidak dihitung sebagai yang melihat', $dilihat() === 0);
$dimas->buka('/');
cek('Tampil di feed saja belum dihitung dilihat', $dilihat() === 0);
$h = $dimas->buka("/postingan/$pr")->isi;
cek('Membuka detail dihitung dan langsung tampil', $dilihat() === 1 && str_contains($h, 'aria-label="Dilihat 1 orang"'));
$dimas->buka("/postingan/$pr");
cek('Dibuka berulang tidak menambah', $dilihat() === 1);
$sari->buka("/postingan/$pr");
cek('Pengguna lain menambah hitungan', $dilihat() === 2 && str_contains($rina->buka('/')->isi, 'aria-label="Dilihat 2 orang"'));

$r = static fn () => Database::semua('SELECT idPengguna, jenis FROM reaksi WHERE idPostingan = ? ORDER BY idPengguna', [$pr]);
$dimas->kirim("/postingan/$pr/reaksi", ['jenis' => 'Suka']);
cek('Reaksi tersimpan, tanpa JavaScript kembali ke detail', count($r()) === 1 && $dimas->status === 303 && $dimas->lokasi() === "/postingan/$pr");
$dimas->kirim("/postingan/$pr/reaksi", ['jenis' => 'Tawa']);
cek('Satu reaksi per pengguna, bisa diganti', count($r()) === 1 && $r()[0]['jenis'] === 'Tawa');
$dimas->kirim("/postingan/$pr/reaksi", ['jenis' => 'Tawa']);
cek('Memilih reaksi yang sama mencabutnya', $r() === []);
$dimas->kirim("/postingan/$pr/reaksi", ['jenis' => 'Sedih']);
$sari->kirim("/postingan/$pr/reaksi", ['jenis' => 'Sedih', 'parsial' => '1']);
cek('Permintaan parsial mengembalikan potongan reaksi', $sari->status === 200 && !str_contains($sari->isi, '<html') && preg_match('/value="Sedih"[^>]*aria-pressed="true"[^>]*>.*?<b>2<\/b>/s', $sari->isi) === 1);
$h = $rina->buka("/postingan/$pr")->isi;
cek('Hanya jumlah yang tampil, tanpa identitas pemberi reaksi', preg_match('/value="Sedih"[^>]*aria-pressed="false"/', $h) === 1 && !str_contains($h, 'Dimas Aditya') && !str_contains($h, 'Sari Dewi'));
cek('Pemilih menawarkan 12 reaksi', count(JenisReaksi::cases()) === 12 && preg_match_all('/<button name="jenis"[^>]*class="opsi/', $rina->buka("/postingan/$pr")->isi) === 12);
foreach (JenisReaksi::cases() as $j) {
    $rina->kirim("/postingan/$pr/reaksi", ['jenis' => $j->value]);
    cek("Reaksi {$j->value} dapat disimpan", Database::nilai('SELECT jenis FROM reaksi WHERE idPostingan = ? AND idPengguna = ?', [$pr, $idNim('202113002')]) === $j->value);
}
$rina->kirim("/postingan/$pr/reaksi", ['jenis' => $j->value]);
cek('Reaksi tidak membuat notifikasi', (int) Database::nilai('SELECT COUNT(*) FROM notifikasi WHERE idPostingan = ?', [$pr]) === 0);
cek('Jenis reaksi tidak dikenal ditolak', $sari->kirim("/postingan/$pr/reaksi", ['jenis' => '<script>'])->status === 400 && count($r()) === 2);
cek('Reaksi tanpa token CSRF ditolak', $sari->minta("/postingan/$pr/reaksi", ['jenis' => 'Marah'])->status === 419 && count($r()) === 2);
cek('Tamu tidak dapat bereaksi', $baru()->kirim("/postingan/$pr/reaksi", ['jenis' => 'Marah'], '/masuk')->lokasi() === '/masuk' && count($r()) === 2);
cek('Reaksi pada postingan tidak ada ditolak', $sari->kirim('/postingan/999999/reaksi', ['jenis' => 'Suka'])->status === 404);
$admin->kirim("/admin/postingan/$pr/takedown", ['alasan' => 'uji reaksi']);
$sari->kirim("/postingan/$pr/reaksi", ['jenis' => 'Marah']);
cek('Postingan di-takedown tidak menerima reaksi', $sari->status === 404 && $admin->kirim("/postingan/$pr/reaksi", ['jenis' => 'Marah'])->status === 404 && count($r()) === 2);
$admin->buka("/postingan/$pr");
cek('Melihat postingan takedown tidak dihitung', (int) Database::nilai('SELECT COUNT(*) FROM dilihat WHERE idPostingan = ?', [$pr]) === 2);
$rina->kirim('/postingan', ['teks' => 'POS-REAKSI-HAPUS', 'kategori' => '']);
$ph = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$dimas->buka("/postingan/$ph");
$dimas->kirim("/postingan/$ph/reaksi", ['jenis' => 'Kaget']);
$rina->kirim("/postingan/$ph/hapus");
cek('Hapus postingan ikut menghapus reaksi dan data dilihat', Postingan::cari($ph) === null
    && (int) Database::nilai('SELECT (SELECT COUNT(*) FROM reaksi WHERE idPostingan = ?) + (SELECT COUNT(*) FROM dilihat WHERE idPostingan = ?)', [$ph, $ph]) === 0);

// Takedown komentar dan balasan oleh Admin
$rina->kirim('/postingan', ['teks' => 'POS-TINDAK', 'kategori' => '']);
$pt = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$dimas->kirim("/postingan/$pt/komentar", ['isi' => 'TEKS-KASAR-UTAMA']);
$u = $maks();
$sari->kirim("/postingan/$pt/komentar", ['isi' => 'TEKS-KASAR-ANON', 'anonim' => 'on', 'idDibalas' => $u]);
$a1 = $maks();
$rina->kirim("/postingan/$pt/komentar", ['isi' => 'BALASAN-WAJAR', 'idDibalas' => $a1]);
$a2 = $maks();
cek('Persiapan: tiga komentar terbentuk', count(array_unique([$u, $a1, $a2])) === 3);
$h = $admin->buka("/postingan/$pt")->isi;
$sid4 = $idNim('202115004');
cek('Admin: komentar bernama punya "Lihat @nama" ke profil', str_contains($h, 'Lihat @Dimas Aditya') && str_contains($h, "/admin/komentar/$u/takedown") && str_contains($h, 'name="alasan"'));
cek('Admin: komentar anonim punya "Lihat Pembuat" tanpa membocorkan nama', str_contains($h, "name=\"objekId\" value=\"$a1\"") && !str_contains($h, 'Sari Dewi') && !str_contains($h, "/profil/$sid4\""));
$h = $rina->buka("/postingan/$pt")->isi;
cek('Anggota tidak melihat menu tindakan admin', !str_contains($h, '/admin/') && !str_contains($h, 'Lihat @'));
$td = static fn (Klien $kl, int $id, string $alasan) => $kl->kirim("/admin/komentar/$id/takedown", ['alasan' => $alasan]);
cek('Anggota tidak dapat takedown atau membatalkannya', $td($rina, $u, 'coba-coba')->status === 403 && $rina->kirim("/admin/komentar/$u/pulihkan")->status === 403 && !Komentar::cari($u)->ditakedown());
cek('Takedown wajib token CSRF', $admin->minta("/admin/komentar/$u/takedown", ['alasan' => 'tanpa token'])->status === 419 && !Komentar::cari($u)->ditakedown());
cek('Takedown tidak bisa lewat GET', $admin->buka("/admin/komentar/$u/takedown")->status === 404);
foreach (['kosong' => '', 'spasi saja' => '        ', '4 karakter' => 'abcd', '256 karakter' => str_repeat('a', 256)] as $apa => $alasan) {
    $td($admin, $u, $alasan);
    cek("Alasan takedown $apa ditolak", !Komentar::cari($u)->ditakedown() && str_contains($admin->ikuti()->isi, '5 sampai 255 karakter'));
}
$nTd = static fn () => (int) Database::nilai("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'Takedown' AND objekJenis = 'Komentar'");
$awalTd = $nTd();
$td($admin, $a1, 'ALASAN-ANON <script>x()</script>');
cek('Takedown balasan: tersimpan, tercatat, kembali ke komentarnya', Komentar::cari($a1)->ditakedown() && Komentar::cari($a1)->isi() === 'TEKS-KASAR-ANON' && $nTd() === $awalTd + 1 && $admin->lokasi() === "/postingan/$pt?lihat=$a1#k$a1");
$td($admin, $u, str_repeat('b', 255));
cek('Alasan 255 karakter diterima', Komentar::cari($u)->ditakedown());
cek('Takedown ganda ditolak tanpa log ganda', $td($admin, $u, 'sekali lagi')->status === 409 && $nTd() === $awalTd + 2);
$h = $rina->buka("/postingan/$pt")->isi;
cek('Pengguna lain hanya melihat tanda takedown, tanpa isi, nama, dan alasan', !str_contains($h, 'TEKS-KASAR') && !str_contains($h, 'ALASAN-ANON') && !str_contains($h, 'bbbbbbbb') && substr_count($h, Komentar::TANDA_TAKEDOWN) === 2 && !str_contains($h, 'Dimas Aditya') && !str_contains($h, '@Anonim') && str_contains($h, 'BALASAN-WAJAR'));
$h = $sari->buka("/postingan/$pt")->isi;
cek('Pembuat tetap melihat isi, catatan, dan alasannya sendiri', str_contains($h, 'TEKS-KASAR-ANON') && str_contains($h, Komentar::CATATAN_TAKEDOWN) && str_contains($h, 'ALASAN-ANON') && !str_contains($h, 'TEKS-KASAR-UTAMA') && !str_contains($h, 'bbbbbbbb'));
cek('Alasan ditampilkan ter-escape', str_contains($h, '&lt;script&gt;') && !str_contains($h, '<script>x()'));
$h = $admin->buka("/postingan/$pt")->isi;
cek('Admin melihat isi asli dan alasan, anonimitas tetap', str_contains($h, 'TEKS-KASAR-ANON') && str_contains($h, 'TEKS-KASAR-UTAMA') && str_contains($h, 'ALASAN-ANON') && !str_contains($h, 'Sari Dewi') && str_contains($h, "/admin/komentar/$a1/pulihkan"));
cek('Jumlah komentar publik tidak menghitung yang di-takedown', Postingan::cari($pt)->jumlahKomentar() === 1);
cek('Komentar yang di-takedown tidak dapat dibalas, juga oleh pembuatnya', $dimas->kirim("/postingan/$pt/komentar", ['isi' => 'x', 'idDibalas' => $a1])->status === 403 && $sari->kirim("/postingan/$pt/komentar", ['isi' => 'x', 'idDibalas' => $a1])->status === 403);
cek('Balasan lain di grup masih dapat dibalas', $rina->kirim("/postingan/$pt/komentar", ['isi' => 'LANJUT', 'idDibalas' => $a2])->status === 303);
cek('Pembuat tidak dapat mengedit atau menghapus selama di-takedown', $dimas->kirim("/komentar/$u/edit", ['isi' => 'ubah'])->status === 403 && $dimas->kirim("/komentar/$u/hapus")->status === 403 && Komentar::cari($u)->isi() === 'TEKS-KASAR-UTAMA');
cek('Komentar Saya pembuat memuat isi, catatan, dan alasan', str_contains($sari->buka('/komentar-saya')->isi, 'TEKS-KASAR-ANON') && str_contains($sari->isi, Komentar::CATATAN_TAKEDOWN) && str_contains($sari->isi, 'ALASAN-ANON'));
cek('Notifikasi pengguna lain tidak memuat isi maupun alasan', !str_contains($rina->buka('/notifikasi')->isi, 'TEKS-KASAR') && !str_contains($rina->isi, 'ALASAN-ANON'));
cek('Pembuat diberi tahu beserta alasannya', str_contains($sari->buka('/notifikasi')->isi, 'Komentar Anda di-takedown oleh Admin') && str_contains($sari->isi, 'Alasan: ALASAN-ANON'));
cek('Log di Ringkasan memuat alasan, bukan isi komentar', str_contains($admin->buka('/admin')->isi, 'ALASAN-ANON') && !str_contains($admin->isi, 'TEKS-KASAR'));
$admin->kirim('/admin/identitas', ['objekJenis' => 'Komentar', 'objekId' => $a1])->ikuti();
cek('Halaman penindakan (tercatat) memuat isi dan pembuat', str_contains($admin->isi, 'TEKS-KASAR-ANON') && str_contains($admin->isi, '202115004'));
cek('Pembatalan wajib token CSRF', $admin->minta("/admin/komentar/$a1/pulihkan", [])->status === 419 && Komentar::cari($a1)->ditakedown());
$admin->kirim("/admin/komentar/$a1/pulihkan");
$h = $rina->buka("/postingan/$pt")->isi;
cek('Takedown dibatalkan: komentar tampil kembali dan alasan dikosongkan', str_contains($h, 'TEKS-KASAR-ANON') && !Komentar::cari($a1)->ditakedown() && Komentar::cari($a1)->alasanTakedown() === null);
cek('Pembatalan tercatat dan diberitahukan', (int) Database::nilai("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'BatalTakedown' AND objekId = ?", [$a1]) === 1 && str_contains($sari->buka('/notifikasi')->isi, 'Takedown komentar Anda dibatalkan'));
cek('Membatalkan yang tidak di-takedown ditolak', $admin->kirim("/admin/komentar/$a1/pulihkan")->status === 409);
$dimas->kirim("/postingan/$pt/komentar", ['isi' => 'AKAR-LAIN']);
$u2 = $maks();
$sari->kirim("/postingan/$pt/komentar", ['isi' => 'BALASAN-KASAR-2', 'idDibalas' => $u2]);
$a3 = $maks();
$td($admin, $a3, 'kata kasar');
$dimas->kirim("/komentar/$u2/hapus");
cek('Bila pemilik menghapus grupnya, salinan teks tetap ada di log', Komentar::cari($a3) === null && Database::nilai("SELECT bukti FROM log_akses WHERE jenisAksi = 'Takedown' AND objekJenis = 'Komentar' AND objekId = ?", [$a3]) === 'BALASAN-KASAR-2');

// Takedown postingan: disembunyikan, tidak dihapus
$rina->kirim('/postingan', ['teks' => 'POS-SEMBUNYI', 'kategori' => '']);
$ps = (int) Database::nilai('SELECT MAX(idPostingan) FROM postingan');
$dimas->kirim("/postingan/$ps/komentar", ['isi' => 'KOMENTAR-DI-POS']);
$kp = $maks();
$admin->kirim("/admin/postingan/$ps/takedown", ['alasan' => 'abc']);
cek('Takedown postingan dengan alasan terlalu pendek ditolak', !Postingan::cari($ps)->ditakedown());
$admin->kirim("/admin/postingan/$ps/takedown", ['alasan' => 'ALASAN-SEMBUNYI']);
$rid = $idNim('202113002');
cek('Pengguna lain: hilang dari beranda dan profil, detail 404', !str_contains($dimas->buka('/')->isi, 'POS-SEMBUNYI') && !str_contains($dimas->buka("/profil/$rid")->isi, 'POS-SEMBUNYI') && $dimas->buka("/postingan/$ps")->status === 404);
cek('Pembuat: tetap di beranda dan profilnya, dengan catatan dan alasan', str_contains($rina->buka('/')->isi, 'POS-SEMBUNYI') && str_contains($rina->isi, 'ALASAN-SEMBUNYI') && str_contains($rina->buka('/profil')->isi, 'POS-SEMBUNYI') && str_contains($rina->isi, Postingan::CATATAN_TAKEDOWN));
cek('Admin: melihat di beranda dan detail, dengan tombol batal', str_contains($admin->buka('/')->isi, 'POS-SEMBUNYI') && str_contains($admin->buka("/postingan/$ps")->isi, "/admin/postingan/$ps/pulihkan") && str_contains($admin->isi, 'ALASAN-SEMBUNYI'));
cek('Penulis komentar lain tidak melihat kutipan postingan itu', str_contains($dimas->buka('/komentar-saya')->isi, 'KOMENTAR-DI-POS') && !str_contains($dimas->isi, 'POS-SEMBUNYI') && !str_contains($dimas->isi, 'ALASAN-SEMBUNYI'));
cek('Pembuat tidak dapat mengedit, menghapus, atau mengomentari selama di-takedown', $rina->kirim("/postingan/$ps/edit", ['teks' => 'ubah', 'kategori' => ''])->status === 403 && $rina->kirim("/postingan/$ps/hapus")->status === 403 && $rina->kirim("/postingan/$ps/komentar", ['isi' => 'x'])->status === 404 && Postingan::cari($ps)->teks() === 'POS-SEMBUNYI');
cek('Komentar pada postingan yang di-takedown dibekukan', $dimas->kirim("/komentar/$kp/edit", ['isi' => 'ubah'])->status === 404 && Komentar::cari($kp)->isi() === 'KOMENTAR-DI-POS');
cek('Anggota tidak dapat membatalkan takedown postingan', $rina->kirim("/admin/postingan/$ps/pulihkan")->status === 403 && Postingan::cari($ps)->ditakedown());
$admin->kirim("/admin/postingan/$ps/pulihkan");
cek('Takedown postingan dibatalkan: tampil lagi untuk semua', !Postingan::cari($ps)->ditakedown() && str_contains($dimas->buka('/')->isi, 'POS-SEMBUNYI') && !str_contains($dimas->buka("/postingan/$ps")->isi, 'ALASAN-SEMBUNYI'));
cek('Setelah dibatalkan, pembuat dapat menghapus seperti biasa', $rina->kirim("/postingan/$pt/hapus")->status === 303 && Postingan::cari($pt) === null && $rina->kirim("/postingan/$ps/hapus")->status === 303);

// SMTP
cek('Tanpa config SMTP, email disimulasikan', Surel::pengaturan() === null && !is_file("$penyimpanan/smtp.php"));
file_put_contents("$penyimpanan/smtp.php", "<?php return ['host' => 'smtp.gmail.com', 'pengguna' => 'a@gmail.com', 'sandi' => ''];");
cek('Config SMTP belum lengkap: email disimulasikan (FR-47)', Surel::pengaturan() === null);
unlink("$penyimpanan/smtp.php");
$catatan = "$penyimpanan/smtp.log";
$tiruan = proc_open(['php', "$akar/tests/smtp-tiruan.php", '8766', $catatan], [], $p2);
for ($i = 0; $i < 50 && !is_file("$catatan.siap"); $i++) { usleep(100000); clearstatcache(); }
$tulis = static fn (array $k) => file_put_contents("$penyimpanan/smtp.php", '<?php return ' . var_export($k, true) . ';');
$konf = ['host' => '127.0.0.1', 'port' => 8766, 'enkripsi' => '', 'pengguna' => 'uji', 'sandi' => 'rahasia-smtp', 'dari_email' => 'noreply@menfess.test'];
$tulis($konf);
$ok = Surel::kirim("mahasiswa@kampus.ac.id\r\nBcc: x@y.com", 'x', 'y');
cek('Penyuntikan header email ditolak', $ok === false);
proc_terminate($tiruan); proc_close($tiruan); @unlink($catatan); @unlink("$catatan.siap");
$tiruan = proc_open(['php', "$akar/tests/smtp-tiruan.php", '8767', $catatan], [], $p3);
for ($i = 0; $i < 50 && !is_file("$catatan.siap"); $i++) { usleep(100000); clearstatcache(); }
$tulis(['port' => 8767] + $konf);
$n = $jumlahSurel();
$ok = Surel::kirim('mahasiswa@kampus.ac.id', 'Judul uji', "Isi uji\n.baris titik");
proc_close($tiruan);
$log = (string) file_get_contents($catatan);
cek('Email dikirim lewat SMTP, bukan berkas', $ok && $jumlahSurel() === $n && str_contains($log, 'RCPT TO:<mahasiswa@kampus.ac.id>') && str_contains($log, 'AUTH PLAIN') && str_contains($log, base64_encode("Isi uji\n.baris titik")));
$tulis(['port' => 8799] + $konf);
cek('SMTP tidak terjangkau: gagal dilaporkan, tidak ditulis ke berkas', Surel::kirim('mahasiswa@kampus.ac.id', 'a', 'b') === false && $jumlahSurel() === $n);
cek('Alamat berdomain uji tetap disimulasikan', Surel::kirim('budi@contoh.test', 'a', 'b') === true && $jumlahSurel() === $n + 1);
$tulis(['host' => 'smtp.contoh-luar.com', 'port' => 25] + $konf);
cek('SMTP tanpa enkripsi ke host luar ditolak', Surel::kirim('mahasiswa@kampus.ac.id', 'a', 'b') === false);
// Verifikasi lewat web saat SMTP gagal: keputusan tetap tersimpan, Admin diberi tahu
Database::jalankan("UPDATE pengguna SET email = 'siti@kampus.ac.id' WHERE nim = '202213001'");
$tulis(['port' => 8799] + $konf);
$sid = $idNim('202213001');
$admin->kirim("/admin/verifikasi/$sid", ['keputusan' => 'setuju']);
cek('Admin diberi tahu bila email gagal', str_contains($admin->buka('/admin/verifikasi')->isi, 'email gagal dikirim') && Pengguna::cari($sid)->statusAkun() === StatusAkun::Terverifikasi);
unlink("$penyimpanan/smtp.php");

echo "\n$lulus lulus, " . count($gagal) . " gagal.\n";
$log = file_get_contents("$penyimpanan/server.log");
if (preg_match_all('/.*(Warning|Fatal|Deprecated|Exception|Error:).*/', $log, $m)) {
    echo "Peringatan pada log server:\n" . implode("\n", array_slice($m[0], 0, 10)) . "\n";
}
exit($gagal ? 1 : 0);
