<?php
declare(strict_types=1);

/** Mahasiswa UNINDRA. Calon Anggota adalah Anggota berstatus MenungguVerifikasi atau Ditolak (CD-01). */
class Anggota extends Pengguna
{
    private static function validasiDataDaftar(string $namaLengkap, string $email): array
    {
        $galat = [];
        if ($namaLengkap === '') {
            $galat['namaLengkap'] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($namaLengkap) > 100 || str_contains($namaLengkap, "\n")) {
            $galat['namaLengkap'] = 'Nama lengkap maksimal 100 karakter dalam satu baris.';
        } elseif (mb_strtolower($namaLengkap) === 'anonim') {
            $galat['namaLengkap'] = 'Gunakan nama lengkap sesuai KTM.';
        }
        if ($email === '') {
            $galat['email'] = 'Email wajib diisi.';
        } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $galat['email'] = 'Format email tidak valid.';
        }
        return $galat;
    }

    private static function validasiKtm(?array $fotoKtm): array
    {
        if (!Unggahan::ada($fotoKtm)) {
            return ['fotoKtm' => 'Foto KTM wajib diunggah (JPG atau PNG, maksimal 2 MB).'];
        }
        try {
            Unggahan::periksa($fotoKtm, 'fotoKtm');
        } catch (GalatValidasi) {
            return ['fotoKtm' => 'Foto KTM harus JPG atau PNG, maksimal 2 MB.'];
        }
        return [];
    }

    /** FR-01, FR-02 */
    public static function daftar(string $nim, string $namaLengkap, string $email, string $kataSandi, ?array $fotoKtm): Anggota
    {
        $galat = self::validasiDataDaftar($namaLengkap, $email);
        if ($nim === '') {
            $galat['nim'] = 'NIM wajib diisi.';
        } elseif (!preg_match('/^\d{6,20}$/D', $nim)) {
            $galat['nim'] = 'NIM berupa 6 sampai 20 angka.';
        } elseif (Pengguna::cariNim($nim)) {
            $galat['nim'] = 'NIM sudah terdaftar.';
        }
        if ($g = self::galatSandi($kataSandi)) {
            $galat['kataSandi'] = $g;
        }
        $galat += self::validasiKtm($fotoKtm);
        if ($galat) {
            throw new GalatValidasi($galat);
        }
        $ktm = Unggahan::simpan($fotoKtm, 'ktm', 'fotoKtm');
        try {
            Database::jalankan("INSERT INTO pengguna (nim, namaLengkap, email, kataSandiHash, fotoKtm, tanggalBergabung, statusAkun)
                VALUES (?, ?, ?, ?, ?, ?, 'MenungguVerifikasi')",
                [$nim, $namaLengkap, $email, self::hash($kataSandi), $ktm, sekarang()]);
        } catch (PDOException $ex) {
            Unggahan::hapus('ktm', $ktm);
            if ($ex->getCode() === '23000') {
                throw new GalatValidasi(['nim' => 'NIM sudah terdaftar.']);
            }
            throw $ex;
        }
        return Pengguna::cari(Database::idTerakhir());
    }

    /** FR-05: pengajuan ulang pada akun yang sama. */
    public function ajukanUlang(string $namaLengkap, string $email, ?array $fotoKtm): void
    {
        if ($this->statusAkun() !== StatusAkun::Ditolak) {
            throw new GalatHttp(403, 'Hanya akun yang ditolak yang dapat mengajukan ulang.');
        }
        $galat = self::validasiDataDaftar($namaLengkap, $email) + self::validasiKtm($fotoKtm);
        if ($galat) {
            throw new GalatValidasi($galat);
        }
        $ktm = Unggahan::simpan($fotoKtm, 'ktm', 'fotoKtm');
        Database::jalankan("UPDATE pengguna SET namaLengkap = ?, email = ?, fotoKtm = ?, statusAkun = 'MenungguVerifikasi',
            alasanPenolakan = NULL, tanggalBergabung = ? WHERE idPengguna = ? AND statusAkun = 'Ditolak'",
            [$namaLengkap, $email, $ktm, sekarang(), $this->idPengguna()]);
    }

    /** FR-09, FR-11. Memuat bertahap memakai id postingan terakhir sebagai penanda (NFR-01). */
    public function lihatFeed(?Kategori $kategori, ?int $sebelum = null, int $batas = 20): array
    {
        $syarat = ['p.ditakedown = 0'];
        $param = [];
        if ($kategori) {
            $syarat[] = 'p.kategori = ?';
            $param[] = $kategori->value;
        }
        if ($sebelum) {
            $syarat[] = 'p.idPostingan < ?';
            $param[] = $sebelum;
        }
        $param[] = $batas;
        return Postingan::daftar(implode(' AND ', $syarat), $param, 'p.idPostingan DESC LIMIT ?');
    }

    /** FR-13 sampai FR-16 */
    public function buatPostingan(string $teks, string $kategori, ?array $foto, bool $anonim): Postingan
    {
        $kat = Postingan::validasi($teks, $kategori, $foto);
        $nama = Unggahan::ada($foto) ? Unggahan::simpan($foto, 'foto') : null;
        Database::jalankan('INSERT INTO postingan (idPembuat, teks, kategori, foto, anonim, waktuDibuat) VALUES (?, ?, ?, ?, ?, ?)',
            [$this->idPengguna(), $teks, $kat?->value, $nama, $anonim, sekarang()]);
        return Postingan::cari(Database::idTerakhir());
    }

    /** FR-17, BR-08 */
    public function editPostingan(Postingan $postingan, string $teks, string $kategori, ?array $foto, bool $hapusFoto = false): void
    {
        $this->wajibPemilik($postingan->milik($this) && !$postingan->ditakedown());
        $postingan->edit($teks, $kategori, $foto, $hapusFoto);
    }

    public function hapusPostingan(Postingan $postingan): void
    {
        $this->wajibPemilik($postingan->milik($this) && !$postingan->ditakedown());
        Database::jalankan('DELETE FROM postingan WHERE idPostingan = ?', [$postingan->idPostingan()]);
        Unggahan::hapus('foto', $postingan->foto());
    }

    /** FR-20. $induk diisi bila komentar ini balasan; balasan tidak dapat dibalas lagi. */
    public function tambahKomentar(Postingan $postingan, string $isi, bool $anonim, ?Komentar $induk = null): Komentar
    {
        if ($postingan->ditakedown()) {
            throw new GalatHttp(404);
        }
        if ($induk && $induk->idPostingan() !== $postingan->idPostingan()) {
            throw new GalatHttp(404, 'Komentar yang dibalas tidak ditemukan.');
        }
        if ($induk && $induk->idInduk() !== null) {
            throw new GalatHttp(403, 'Balasan tidak dapat dibalas lagi.');
        }
        Komentar::validasi($isi);
        return Database::transaksi(function () use ($postingan, $isi, $anonim, $induk): Komentar {
            Database::jalankan('INSERT INTO komentar (idPostingan, idPenulis, isi, anonim, waktuDibuat, idInduk) VALUES (?, ?, ?, ?, ?, ?)',
                [$postingan->idPostingan(), $this->idPengguna(), $isi, $anonim, sekarang(), $induk?->idKomentar()]);
            $komentar = Komentar::cari(Database::idTerakhir());
            // Pemilik komentar induk dan pemilik postingan diberi tahu, masing-masing sekali, kecuali diri sendiri.
            $penerima = array_unique(array_filter([$induk?->idPembuat(), $postingan->idPembuat()]));
            foreach ($penerima as $idPenerima) {
                if ($idPenerima !== $this->idPengguna()) {
                    Notifikasi::kirim($idPenerima, JenisNotifikasi::KomentarBaru, null,
                        $postingan->idPostingan(), $komentar->idKomentar());
                }
            }
            return $komentar;
        });
    }

    /** FR-22, BR-08 */
    public function editKomentar(Komentar $komentar, string $isi): void
    {
        $this->wajibPemilik($komentar->milik($this));
        $komentar->edit($isi);
    }

    public function hapusKomentar(Komentar $komentar): void
    {
        $this->wajibPemilik($komentar->milik($this));
        Database::jalankan('DELETE FROM komentar WHERE idKomentar = ?', [$komentar->idKomentar()]);
    }

    /** FR-23 */
    public function lihatKomentarSaya(): array
    {
        return Database::semua('SELECT k.idKomentar, k.idPostingan, k.idInduk, k.isi, k.anonim, k.waktuDibuat, k.diedit,
                p.teks AS teksPostingan, p.kategori, p.ditakedown
            FROM komentar k JOIN postingan p ON p.idPostingan = k.idPostingan
            WHERE k.idPenulis = ? ORDER BY k.waktuDibuat DESC, k.idKomentar DESC', [$this->idPengguna()]);
    }

    /** FR-24 sampai FR-26, BR-09, BR-10 */
    public function laporkanPostingan(Postingan $postingan, string $alasan, string $keterangan): Laporan
    {
        if ($this->adalahAdmin()) {
            throw new GalatHttp(403, 'Pelaporan dilakukan oleh Anggota. Admin menindak lewat takedown.');
        }
        if ($postingan->ditakedown()) {
            throw new GalatHttp(404);
        }
        if ($postingan->milik($this)) {
            throw new GalatHttp(403, 'Anda tidak dapat melaporkan postingan sendiri.');
        }
        $a = AlasanLaporan::tryFrom($alasan);
        $galat = [];
        if (!$a) {
            $galat['alasan'] = 'Pilih alasan pelaporan.';
        }
        if (mb_strlen($keterangan) > 500) {
            $galat['keterangan'] = 'Keterangan maksimal 500 karakter.';
        }
        if ($galat) {
            throw new GalatValidasi($galat);
        }
        try {
            Database::jalankan('INSERT INTO laporan (idPostingan, idPelapor, alasan, keterangan, waktuDilapor) VALUES (?, ?, ?, ?, ?)',
                [$postingan->idPostingan(), $this->idPengguna(), $a->value, $keterangan === '' ? null : $keterangan, sekarang()]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                throw new GalatValidasi(['duplikat' => 'Anda sudah pernah melaporkan postingan ini.']);
            }
            throw $ex;
        }
        return Laporan::cari(Database::idTerakhir());
    }

    private function wajibPemilik(bool $boleh): void
    {
        if (!$boleh) {
            throw new GalatHttp(403, 'Hanya pembuat yang dapat mengubah atau menghapus konten ini.');
        }
    }
}
