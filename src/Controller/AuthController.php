<?php
declare(strict_types=1);

final class AuthController
{
    private static function auth(string $nama, array $data = []): void
    {
        Tampilan::tampil("auth/$nama", $data + ['galat' => [], 'lama' => []], 'auth');
    }

    public static function formMasuk(): void
    {
        self::auth('masuk', ['judul' => 'Masuk']);
    }

    /** UC-04 */
    public static function masuk(): void
    {
        $nim = masukan('nim'); // tidak dipotong: NIM yang lebih panjang tidak boleh cocok
        $sandi = masukanSandi('kataSandi');
        $tampil = static fn (array $d) => self::auth('masuk', $d + ['judul' => 'Masuk', 'lama' => ['nim' => $nim]]);
        $salah = ['galat', 'NIM atau kata sandi salah', 'Periksa kembali NIM dan kata sandi Anda.'];

        if ($nim === '' || $sandi === '') {
            $tampil(['pesan' => $salah]);
            return;
        }
        if (BatasPercobaan::terlampaui('login', $nim)) {
            http_response_code(429);
            $tampil(['pesan' => ['galat', 'Terlalu banyak percobaan', 'Coba lagi dalam 15 menit.']]);
            return;
        }
        // Percobaan dicatat sebelum sandi diperiksa agar permintaan serentak tetap terhitung.
        BatasPercobaan::catat('login', $nim);
        $p = Pengguna::cariNim($nim);
        if (!$p) {
            password_verify($sandi, Pengguna::hash('pembanding-waktu')); // samakan waktu respons (NFR-20)
            $tampil(['pesan' => $salah]);
            return;
        }
        if (strlen($sandi) > 200 || !$p->login($nim, $sandi)) {
            $tampil(['pesan' => $salah]);
            return;
        }
        BatasPercobaan::bersihkanNim($nim);
        // Status akun hanya diberitahukan setelah sandi terbukti benar (BR-01).
        if (!$p->bisaLogin()) {
            match ($p->statusAkun()) {
                StatusAkun::MenungguVerifikasi => $tampil(['pesan' => ['info', 'Menunggu verifikasi',
                    'Akun Anda belum diperiksa Admin. Hasilnya akan dikirim lewat email.']]),
                StatusAkun::Ditolak => self::tampilDitolak($p, $tampil),
                StatusAkun::Suspend => $tampil(['pesan' => ['awas', 'Akun ditangguhkan sampai ' . tanggalJam($p->suspendSampai()),
                    'Alasan: ' . (Sanksi::alasanTerbaru($p->idPengguna()) ?? '-') . '. Anda dapat masuk lagi setelah masa suspend berakhir.']]),
                default => $tampil(['pesan' => ['galat', 'Akun dinonaktifkan',
                    'Alasan: ' . (Sanksi::alasanTerbaru($p->idPengguna()) ?? '-') . '.']]),
            };
            return;
        }
        Auth::masuk(Pengguna::cari($p->idPengguna()));
        alihkan($p->wajibGantiSandi() ? '/ganti-sandi' : '/');
    }

    private static function tampilDitolak(Anggota $p, callable $tampil): void
    {
        session_regenerate_id(true);
        $_SESSION['ajukanUlang'] = ['id' => $p->idPengguna(), 'sampai' => time() + 900];
        $tampil(['ditolak' => true, 'pesan' => ['galat', 'Pendaftaran Anda ditolak', 'Alasan: ' . $p->alasanPenolakan()]]);
    }

    /** UC-05 */
    public static function keluar(): void
    {
        Auth::wajib()->logout();
        Sesi::kilas('info', 'Anda sudah keluar.');
        alihkan('/masuk');
    }

    public static function formDaftar(): void
    {
        self::auth('daftar', ['judul' => 'Daftar Akun']);
    }

    /** UC-01 */
    public static function daftar(): void
    {
        $lama = ['nim' => masukan('nim'), 'namaLengkap' => masukan('namaLengkap'), 'email' => masukan('email')];
        try {
            Anggota::daftar($lama['nim'], $lama['namaLengkap'], $lama['email'], masukanSandi('kataSandi'), $_FILES['fotoKtm'] ?? null);
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            self::auth('daftar', ['judul' => 'Daftar Akun', 'galat' => $ex->galat, 'lama' => $lama]);
            return;
        }
        alihkan('/daftar/berhasil');
    }

    public static function daftarBerhasil(): void
    {
        self::auth('berhasil', ['judul' => 'Pendaftaran berhasil']);
    }

    private static function calonDitolak(): Anggota
    {
        $s = $_SESSION['ajukanUlang'] ?? null;
        $p = $s && $s['sampai'] > time() ? Pengguna::cari($s['id']) : null;
        if (!$p || $p->statusAkun() !== StatusAkun::Ditolak) {
            unset($_SESSION['ajukanUlang']);
            Sesi::kilas('info', 'Masuk dengan NIM dan kata sandi Anda untuk mengajukan ulang.');
            alihkan('/masuk');
        }
        return $p;
    }

    public static function formAjukanUlang(): void
    {
        $p = self::calonDitolak();
        self::auth('ajukan-ulang', ['judul' => 'Ajukan Ulang', 'calon' => $p,
            'lama' => ['namaLengkap' => $p->namaLengkap(), 'email' => $p->email()]]);
    }

    /** UC-02 */
    public static function ajukanUlang(): void
    {
        $p = self::calonDitolak();
        $lama = ['namaLengkap' => masukan('namaLengkap'), 'email' => masukan('email')];
        $sandiBaru = masukanSandi('kataSandi');
        try {
            if ($sandiBaru !== '' && ($g = Pengguna::galatSandi($sandiBaru))) {
                throw new GalatValidasi(['kataSandi' => $g]);
            }
            $p->ajukanUlang($lama['namaLengkap'], $lama['email'], $_FILES['fotoKtm'] ?? null);
            if ($sandiBaru !== '') {
                $p->gantiKataSandi($sandiBaru);
            }
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            self::auth('ajukan-ulang', ['judul' => 'Ajukan Ulang', 'calon' => $p, 'galat' => $ex->galat, 'lama' => $lama]);
            return;
        }
        unset($_SESSION['ajukanUlang']);
        alihkan('/daftar/berhasil');
    }

    public static function formLupa(): void
    {
        self::auth('lupa', ['judul' => 'Atur ulang kata sandi']);
    }

    /** UC-06. Pesan selalu sama, terdaftar atau tidak (NFR-20). */
    public static function lupa(): void
    {
        $nim = masukan('nim'); // tidak dipotong: NIM yang lebih panjang tidak boleh cocok
        $d = ['judul' => 'Atur ulang kata sandi', 'lama' => ['nim' => $nim]];
        if ($nim === '') {
            self::auth('lupa', $d + ['galat' => ['nim' => 'NIM wajib diisi.']]);
            return;
        }
        if (BatasPercobaan::terlampaui('reset', $nim)) {
            http_response_code(429);
            self::auth('lupa', $d + ['pesan' => ['galat', 'Terlalu banyak permintaan', 'Coba lagi dalam 15 menit.']]);
            return;
        }
        BatasPercobaan::catat('reset', $nim);
        $p = Pengguna::cariNim($nim);
        if ($p && $p->bisaLogin()) {
            try {
                $p->resetKataSandi();
            } catch (RuntimeException $ex) {
                error_log($ex->getMessage());
                self::auth('lupa', $d + ['pesan' => ['galat', 'Permintaan belum dapat diproses', 'Silakan coba lagi beberapa saat.']]);
                return;
            }
        }
        self::auth('lupa', $d + ['terkirim' => true, 'pesan' => ['sukses', 'Permintaan diterima',
            'Jika NIM terdaftar, kata sandi sementara telah dikirim ke email terdaftar. Gunakan untuk masuk, lalu Anda diminta menggantinya.']]);
    }

    public static function formGantiSandi(): void
    {
        if (!Auth::wajib()->wajibGantiSandi()) {
            alihkan('/');
        }
        self::auth('ganti-sandi', ['judul' => 'Ganti kata sandi']);
    }

    public static function gantiSandi(): void
    {
        $p = Auth::wajib();
        if (!$p->wajibGantiSandi()) {
            alihkan('/');
        }
        $baru = masukanSandi('kataBaru');
        $galat = [];
        if (!$p->cocokSandiSementara(masukanSandi('kataSementara'))) {
            $galat['kataSementara'] = 'Kata sandi sementara salah atau sudah kedaluwarsa.';
        }
        if ($g = Pengguna::galatSandi($baru)) {
            $galat['kataBaru'] = $g;
        } elseif ($p->cocokSandiSementara($baru)) {
            $galat['kataBaru'] = 'Kata sandi baru harus berbeda dari kata sandi sementara.';
        }
        if ($baru !== masukanSandi('ulangi')) {
            $galat['ulangi'] = 'Ulangan kata sandi tidak sama.';
        }
        if ($galat) {
            http_response_code(422);
            self::auth('ganti-sandi', ['judul' => 'Ganti kata sandi', 'galat' => $galat]);
            return;
        }
        $p->gantiKataSandi($baru);
        Auth::masuk(Pengguna::cari($p->idPengguna()));
        Sesi::kilas('sukses', 'Kata sandi berhasil diganti.');
        alihkan('/');
    }
}
