<?php
declare(strict_types=1);

/** Pengurus BEM. Mewarisi semua kemampuan Anggota. Dibuat oleh pengelola sistem (BR-12). */
final class Admin extends Anggota
{
    /** FR-03 */
    public function lihatAkunMenunggu(): array
    {
        return array_map(Pengguna::dariBaris(...), Database::semua(
            "SELECT * FROM pengguna WHERE statusAkun = 'MenungguVerifikasi' ORDER BY tanggalBergabung DESC"));
    }

    /** FR-03, FR-04, BR-03, NFR-08 */
    public function verifikasiAkun(Anggota $akun, bool $disetujui, string $alasan = ''): void
    {
        if (!$disetujui && $alasan === '') {
            throw new GalatValidasi(['alasan' => 'Alasan penolakan wajib diisi.']);
        }
        if (mb_strlen($alasan) > 500) {
            throw new GalatValidasi(['alasan' => 'Alasan maksimal 500 karakter.']);
        }
        $ktm = Database::transaksi(function () use ($akun, $disetujui, $alasan): ?string {
            $a = Pengguna::cari($akun->idPengguna(), true);
            if (!$a || $a->statusAkun() !== StatusAkun::MenungguVerifikasi) {
                throw new GalatHttp(409, 'Akun ini sudah diputuskan.');
            }
            Database::jalankan('UPDATE pengguna SET statusAkun = ?, alasanPenolakan = ?, fotoKtm = NULL, tanggalBergabung = ?
                WHERE idPengguna = ?', [
                    ($disetujui ? StatusAkun::Terverifikasi : StatusAkun::Ditolak)->value,
                    $disetujui ? null : $alasan,
                    $disetujui ? sekarang() : $a->tanggalBergabung(),
                    $a->idPengguna(),
                ]);
            Notifikasi::buat(JenisNotifikasi::HasilVerifikasi, $a->idPengguna(), $disetujui
                ? 'Akun Anda sudah diverifikasi. Selamat bergabung di MenfessHub.'
                : "Pendaftaran Anda ditolak. Alasan: $alasan");
            return $a->fotoKtm();
        });
        Unggahan::hapus('ktm', $ktm);
        Surel::kirim($akun->email(), 'Hasil verifikasi akun MenfessHub', $disetujui
            ? "Halo {$akun->namaLengkap()},\n\nAkun Anda (NIM {$akun->nim()}) sudah disetujui. Silakan masuk."
            : "Halo {$akun->namaLengkap()},\n\nPendaftaran Anda (NIM {$akun->nim()}) ditolak.\nAlasan: $alasan\n\n"
                . 'Masuk dengan NIM dan kata sandi Anda lalu pilih Ajukan Ulang.');
    }

    /** FR-27: satu baris per postingan yang memiliki laporan belum ditinjau. */
    public function lihatDaftarLaporan(): array
    {
        return Database::semua("SELECT p.idPostingan, p.teks, p.anonim,
                CASE WHEN p.anonim = 1 THEN NULL ELSE u.namaLengkap END AS namaPembuat,
                MIN(l.idLaporan) AS idLaporan, COUNT(*) AS jumlahPelapor,
                GROUP_CONCAT(DISTINCT l.alasan ORDER BY l.alasan) AS daftarAlasan
            FROM laporan l
            JOIN postingan p ON p.idPostingan = l.idPostingan
            JOIN pengguna u ON u.idPengguna = p.idPembuat
            WHERE l.status = 'BelumDitinjau'
            GROUP BY p.idPostingan, p.teks, p.anonim, u.namaLengkap
            ORDER BY MIN(l.waktuDilapor)");
    }

    /** FR-28: keputusan berlaku untuk semua laporan yang belum ditinjau pada postingan yang sama. */
    public function putuskanLaporan(Laporan $laporan, KeputusanLaporan $keputusan, string $alasan = ''): void
    {
        $postingan = Postingan::cari($laporan->idPostingan());
        if (!$postingan) {
            throw new GalatHttp(404);
        }
        if ($keputusan === KeputusanLaporan::Takedown) {
            $this->takedownPostingan($postingan, $alasan, $laporan);
            return;
        }
        Database::transaksi(function () use ($postingan): void {
            if ($this->selesaikanLaporan($postingan, KeputusanLaporan::Tolak) === 0) {
                throw new GalatHttp(409, 'Laporan ini sudah diputuskan.');
            }
        });
    }

    private static function validasiAlasanTakedown(string $alasan): void
    {
        $n = mb_strlen($alasan);
        if ($n < 5 || $n > 255) {
            throw new GalatValidasi(['alasan' => 'Alasan takedown wajib diisi (5 sampai 255 karakter).']);
        }
    }

    /** FR-29, dengan atau tanpa laporan */
    public function takedownPostingan(Postingan $postingan, string $alasan, ?Laporan $laporan = null): void
    {
        self::validasiAlasanTakedown($alasan);
        Database::transaksi(function () use ($postingan, $alasan, $laporan): void {
            if (!$postingan->takedown($alasan)) {
                throw new GalatHttp(409, 'Postingan ini sudah di-takedown.');
            }
            LogAkses::catat($this, JenisAksi::Takedown, 'Postingan', $postingan->idPostingan(),
                ($laporan ? 'Dari laporan #' . $laporan->idLaporan() : 'Tanpa laporan') . ". Alasan: $alasan");
            $this->beriTahuPembuat($postingan, null, 'Postingan Anda di-takedown oleh Admin', "Alasan: $alasan");
            $this->selesaikanLaporan($postingan, KeputusanLaporan::Takedown);
        });
    }

    public function batalTakedownPostingan(Postingan $postingan): void
    {
        Database::transaksi(function () use ($postingan): void {
            if (!$postingan->batalTakedown()) {
                throw new GalatHttp(409, 'Postingan ini tidak sedang di-takedown.');
            }
            LogAkses::catat($this, JenisAksi::BatalTakedown, 'Postingan', $postingan->idPostingan());
            $this->beriTahuPembuat($postingan, null, 'Takedown postingan Anda dibatalkan oleh Admin');
        });
    }

    /** Komentar atau balasan disembunyikan dari pengguna lain; barisnya dan balasan di bawahnya tetap ada. */
    public function takedownKomentar(Komentar $komentar, string $alasan): void
    {
        self::validasiAlasanTakedown($alasan);
        Database::transaksi(function () use ($komentar, $alasan): void {
            if (!$komentar->takedown($alasan)) {
                throw new GalatHttp(409, 'Komentar ini sudah di-takedown.');
            }
            // Salinan teks disimpan di log agar bukti tetap ada bila grup atau postingannya kelak dihapus pemiliknya.
            LogAkses::catat($this, JenisAksi::Takedown, 'Komentar', $komentar->idKomentar(), "Alasan: $alasan", $komentar->isi());
            $this->beriTahuPembuat(Postingan::cari($komentar->idPostingan()), $komentar,
                'Komentar Anda di-takedown oleh Admin pada postingan', "Alasan: $alasan");
        });
    }

    public function batalTakedownKomentar(Komentar $komentar): void
    {
        Database::transaksi(function () use ($komentar): void {
            if (!$komentar->batalTakedown()) {
                throw new GalatHttp(409, 'Komentar ini tidak sedang di-takedown.');
            }
            LogAkses::catat($this, JenisAksi::BatalTakedown, 'Komentar', $komentar->idKomentar());
            $this->beriTahuPembuat(Postingan::cari($komentar->idPostingan()), $komentar,
                'Takedown komentar Anda dibatalkan oleh Admin pada postingan');
        });
    }

    private function beriTahuPembuat(Postingan $postingan, ?Komentar $komentar, string $kalimat, string $tambahan = ''): void
    {
        $penerima = $komentar ? $komentar->idPembuat() : $postingan->idPembuat();
        if ($penerima === $this->idPengguna()) {
            return;
        }
        // Cuplikan postingan tidak disertakan bila penerima tidak boleh membuka postingannya.
        $boleh = !$komentar || $postingan->terlihatOleh(Pengguna::cari($penerima));
        Notifikasi::buat(JenisNotifikasi::Takedown, $penerima,
            $kalimat . ($boleh ? ": \u{201C}" . Notifikasi::cuplikan($postingan->teks()) . "\u{201D}" : '') . ($tambahan === '' ? '' : ". $tambahan"),
            $postingan->idPostingan(), $komentar?->idKomentar());
    }

    private function selesaikanLaporan(Postingan $postingan, KeputusanLaporan $keputusan): int
    {
        $terbuka = Laporan::belumDitinjau($postingan->idPostingan());
        foreach ($terbuka as $l) {
            $l->putuskan($this, $keputusan);
            // Isi notifikasi pelapor tidak memuat apa pun tentang pembuat postingan.
            Notifikasi::buat(JenisNotifikasi::KeputusanLaporan, $l->idPelapor(), $keputusan === KeputusanLaporan::Takedown
                ? 'Laporan Anda sudah ditinjau: postingan yang Anda laporkan di-takedown.'
                : 'Laporan Anda sudah ditinjau: postingan yang Anda laporkan tetap tayang.', $postingan->idPostingan());
            LogAkses::catat($this, JenisAksi::KeputusanLaporan, 'Laporan', $l->idLaporan(),
                "{$keputusan->value} (postingan #{$postingan->idPostingan()})");
        }
        return count($terbuka);
    }

    /**
     * FR-30: satu-satunya jalan membuka identitas pembuat anonim. Setiap panggilan dicatat (NFR-11);
     * bila pencatatan gagal, identitas tidak dikembalikan.
     */
    public function lihatPembuatAnonim(Postingan|Komentar $objek): Anggota
    {
        if (!$objek->anonim()) {
            throw new GalatHttp(400, 'Konten ini tidak anonim.');
        }
        [$jenis, $id] = $objek instanceof Postingan ? ['Postingan', $objek->idPostingan()] : ['Komentar', $objek->idKomentar()];
        LogAkses::catat($this, JenisAksi::LihatIdentitasAnonim, $jenis, $id);
        return Pengguna::cari($objek->idPembuat());
    }

    private function akunSasaran(Anggota $akun): Anggota
    {
        $a = Pengguna::cari($akun->idPengguna(), true);
        if (!$a || $a->adalahAdmin()) {
            throw new GalatHttp(403, 'Akun Admin tidak dapat dikenai sanksi lewat aplikasi.');
        }
        if (!in_array($a->statusAkun(), [StatusAkun::Terverifikasi, StatusAkun::Suspend, StatusAkun::Nonaktif], true)) {
            throw new GalatHttp(403, 'Sanksi hanya untuk akun yang sudah diverifikasi.');
        }
        return $a;
    }

    private static function validasiAlasan(string $alasan): void
    {
        if ($alasan === '' || mb_strlen($alasan) > 500) {
            throw new GalatValidasi(['alasan' => 'Alasan wajib diisi (maksimal 500 karakter).']);
        }
    }

    /** FR-31, FR-33, BR-11, Tabel 1 SRS */
    public function tambahPoinPelanggaran(Anggota $akun, string $alasan): Sanksi
    {
        self::validasiAlasan($alasan);
        $sanksi = Database::transaksi(function () use ($akun, $alasan): Sanksi {
            $a = $this->akunSasaran($akun);
            $poin = $a->poinPelanggaran() + 1;
            Database::jalankan('UPDATE pengguna SET poinPelanggaran = ? WHERE idPengguna = ?', [$poin, $a->idPengguna()]);
            $jenis = Sanksi::tentukanDariPoin($poin);
            $s = Sanksi::terapkan($this, $a, $jenis, Sanksi::hariDariPoin($poin), $alasan, $poin);
            LogAkses::catat($this, JenisAksi::TambahPoin, 'Pengguna', $a->idPengguna(), "Poin $poin, {$jenis->value}: $alasan");
            return $s;
        });
        $sanksi->kirimPemberitahuan();
        return $sanksi;
    }

    /** FR-32, FR-33 */
    public function tetapkanSanksiLangsung(Anggota $akun, string $jenis, int $hari, string $alasan): Sanksi
    {
        $j = JenisSanksi::tryFrom($jenis);
        if ($j !== JenisSanksi::Suspend && $j !== JenisSanksi::NonaktifPermanen) {
            throw new GalatValidasi(['jenis' => 'Pilih suspend sementara atau nonaktif permanen.']);
        }
        if ($j === JenisSanksi::Suspend && ($hari < 1 || $hari > 365)) {
            throw new GalatValidasi(['hari' => 'Jumlah hari suspend 1 sampai 365.']);
        }
        self::validasiAlasan($alasan);
        $sanksi = Database::transaksi(function () use ($akun, $j, $hari, $alasan): Sanksi {
            $a = $this->akunSasaran($akun);
            $s = Sanksi::terapkan($this, $a, $j, $j === JenisSanksi::Suspend ? $hari : null, $alasan, null);
            LogAkses::catat($this, JenisAksi::SanksiLangsung, 'Pengguna', $a->idPengguna(), "{$j->value}: $alasan");
            return $s;
        });
        $sanksi->kirimPemberitahuan();
        return $sanksi;
    }

    /** FR-32 */
    public function pulihkanAkun(Anggota $akun): void
    {
        Database::transaksi(function () use ($akun): void {
            $a = $this->akunSasaran($akun);
            if (!in_array($a->statusAkun(), [StatusAkun::Suspend, StatusAkun::Nonaktif], true)) {
                throw new GalatHttp(409, 'Akun ini tidak sedang disanksi.');
            }
            Database::jalankan("UPDATE pengguna SET statusAkun = 'Terverifikasi', suspendSampai = NULL WHERE idPengguna = ?",
                [$a->idPengguna()]);
            Database::jalankan('UPDATE sanksi SET dipulihkan = 1 WHERE idAkun = ?', [$a->idPengguna()]);
            LogAkses::catat($this, JenisAksi::PulihkanAkun, 'Pengguna', $a->idPengguna());
        });
    }

    public function lihatAkunBersanksi(): array
    {
        return array_map(Pengguna::dariBaris(...), Database::semua(
            "SELECT * FROM pengguna WHERE statusAkun = 'Nonaktif' OR (statusAkun = 'Suspend' AND suspendSampai > ?)
             ORDER BY namaLengkap", [sekarang()]));
    }
}
