<?php
declare(strict_types=1);

/** Setiap metode diawali Auth::admin() (NFR-06). */
final class AdminController
{
    private static function tampil(string $nama, array $data): void
    {
        Tampilan::tampil("admin/$nama", $data + ['menu' => 'admin', 'galat' => []]);
    }

    public static function ringkasan(): void
    {
        $admin = Auth::admin();
        self::tampil('ringkasan', ['judul' => 'Panel Admin', 'tab' => 'ringkasan',
            'menunggu' => count($admin->lihatAkunMenunggu()), 'laporan' => count($admin->lihatDaftarLaporan()),
            'bersanksi' => count($admin->lihatAkunBersanksi()), 'log' => LogAkses::terbaru()]);
    }

    /** UC-03 */
    public static function verifikasi(): void
    {
        $admin = Auth::admin();
        self::tampil('verifikasi', ['judul' => 'Panel Admin', 'tab' => 'verifikasi', 'daftar' => $admin->lihatAkunMenunggu()]);
    }

    private static function calon(int $id): Anggota
    {
        $p = Pengguna::cari($id);
        if (!$p || $p->statusAkun() !== StatusAkun::MenungguVerifikasi) {
            Sesi::kilas('info', 'Akun tersebut tidak sedang menunggu verifikasi.');
            alihkan('/admin/verifikasi');
        }
        return $p;
    }

    public static function pendaftaran(int $id, array $extra = []): void
    {
        Auth::admin();
        self::tampil('pendaftaran', $extra + ['judul' => 'Detail Pendaftaran', 'calon' => self::calon($id)]);
    }

    public static function putuskanAkun(int $id): void
    {
        $admin = Auth::admin();
        $setuju = match (masukan('keputusan')) { 'setuju' => true, 'tolak' => false, default => throw new GalatHttp(400) };
        try {
            $admin->verifikasiAkun(self::calon($id), $setuju, masukan('alasan'));
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            self::pendaftaran($id, ['galat' => $ex->galat]);
            return;
        }
        $hasil = $setuju ? 'Akun disetujui' : 'Pendaftaran ditolak';
        Sesi::kilas(Surel::adaGagal() ? 'galat' : 'sukses', Surel::adaGagal()
            ? "$hasil dan foto KTM dihapus, tetapi email gagal dikirim. Periksa pengaturan SMTP."
            : "$hasil. Email dikirim dan foto KTM dihapus.");
        alihkan('/admin/verifikasi');
    }

    /** UC-18 */
    public static function laporan(): void
    {
        $admin = Auth::admin();
        self::tampil('laporan', ['judul' => 'Panel Admin', 'tab' => 'laporan', 'daftar' => $admin->lihatDaftarLaporan()]);
    }

    public static function detailLaporan(int $idPostingan): void
    {
        Auth::admin();
        $p = Postingan::cari($idPostingan) ?? throw new GalatHttp(404, 'tidak-tersedia');
        self::tampil('detail-laporan', ['judul' => 'Detail Laporan', 'p' => $p, 'terbuka' => Laporan::belumDitinjau($idPostingan)]);
    }

    public static function putuskanLaporan(int $idLaporan): void
    {
        $admin = Auth::admin();
        $laporan = Laporan::cari($idLaporan) ?? throw new GalatHttp(404);
        $keputusan = KeputusanLaporan::tryFrom(masukan('keputusan')) ?? throw new GalatHttp(400);
        if ($laporan->status() !== StatusLaporan::BelumDitinjau) {
            throw new GalatHttp(409, 'Laporan ini sudah diputuskan.');
        }
        try {
            $admin->putuskanLaporan($laporan, $keputusan, masukan('alasan'));
        } catch (GalatValidasi $ex) {
            Sesi::kilas('galat', $ex->getMessage());
            alihkan('/admin/laporan/' . $laporan->idPostingan());
        }
        Sesi::kilas('sukses', $keputusan === KeputusanLaporan::Takedown
            ? 'Postingan di-takedown. Lanjutkan penindakan terhadap pembuat bila perlu.'
            : 'Laporan ditolak. Postingan tetap tayang dan keputusan dicatat.');
        alihkan('/admin/laporan/' . $laporan->idPostingan());
    }

    /** Menjalankan takedown dengan alasan dari formulir, lalu kembali ke halaman asal. */
    private static function denganAlasan(callable $aksi, string $berhasil, string $kembali): never
    {
        try {
            $aksi(masukan('alasan'));
            Sesi::kilas('sukses', $berhasil);
        } catch (GalatValidasi $ex) {
            Sesi::kilas('galat', $ex->getMessage());
        }
        alihkan($kembali);
    }

    private static function postingan(int $id): Postingan
    {
        return Postingan::cari($id) ?? throw new GalatHttp(404, 'tidak-tersedia');
    }

    private static function komentar(int $id): Komentar
    {
        return Komentar::cari($id) ?? throw new GalatHttp(404, 'Komentar tidak ditemukan.');
    }

    private static function letak(Komentar $k): string
    {
        return "/postingan/{$k->idPostingan()}?lihat={$k->idKomentar()}#k{$k->idKomentar()}";
    }

    /** UC-19 tanpa laporan */
    public static function takedown(int $id): void
    {
        $admin = Auth::admin();
        $p = self::postingan($id);
        self::denganAlasan(static fn (string $alasan) => $admin->takedownPostingan($p, $alasan),
            'Postingan di-takedown. Lanjutkan penindakan terhadap pembuat bila perlu.', "/postingan/$id");
    }

    public static function batalTakedown(int $id): void
    {
        $admin = Auth::admin();
        $admin->batalTakedownPostingan(self::postingan($id));
        Sesi::kilas('sukses', 'Takedown dibatalkan. Postingan tampil kembali.');
        alihkan("/postingan/$id");
    }

    public static function takedownKomentar(int $id): void
    {
        $admin = Auth::admin();
        $k = self::komentar($id);
        self::denganAlasan(static fn (string $alasan) => $admin->takedownKomentar($k, $alasan),
            'Komentar di-takedown. Lanjutkan penindakan terhadap pembuat bila perlu.', self::letak($k));
    }

    public static function batalTakedownKomentar(int $id): void
    {
        $admin = Auth::admin();
        $k = self::komentar($id);
        $admin->batalTakedownKomentar($k);
        Sesi::kilas('sukses', 'Takedown dibatalkan. Komentar tampil kembali.');
        alihkan(self::letak($k));
    }

    private static function objekAnonim(string $jenis, int $id): Postingan|Komentar|null
    {
        return match ($jenis) {
            'Postingan' => Postingan::cari($id),
            'Komentar' => Komentar::cari($id),
            default => null,
        };
    }

    /**
     * UC-20. Permintaan harus lewat POST agar tidak ada akses (dan catatan log) yang bisa dipicu lewat tautan.
     * Hasilnya ditampilkan lewat pengalihan ke GET agar tombol Back tidak mentok di halaman hasil POST.
     */
    public static function identitas(): void
    {
        Auth::admin();
        $jenis = masukan('objekJenis');
        if (!in_array($jenis, ['Postingan', 'Komentar'], true)) {
            throw new GalatHttp(400);
        }
        $id = (int) masukan('objekId');
        $objek = self::objekAnonim($jenis, $id) ?? throw new GalatHttp(404, 'tidak-tersedia');
        if (!$objek->anonim()) {
            throw new GalatHttp(400, 'Konten ini tidak anonim.');
        }
        $_SESSION['izinIdentitas']["$jenis:$id"] = time() + 60;
        alihkan('/admin/identitas?' . http_build_query(['jenis' => $jenis, 'id' => $id]));
    }

    /** Izin dari POST hanya berlaku sekali; identitas dicatat pada log tepat sebelum ditampilkan. */
    public static function tampilIdentitas(): void
    {
        $admin = Auth::admin();
        $jenis = is_string($_GET['jenis'] ?? null) ? $_GET['jenis'] : '';
        $id = is_string($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
        $objek = self::objekAnonim($jenis, $id) ?? alihkan('/');
        $berlakuSampai = $_SESSION['izinIdentitas']["$jenis:$id"] ?? 0;
        unset($_SESSION['izinIdentitas']["$jenis:$id"]);
        if ($berlakuSampai < time()) {
            Sesi::kilas('info', 'Identitas tidak dimuat ulang otomatis. Tekan Lihat Pembuat lagi bila masih diperlukan.');
            alihkan('/postingan/' . $objek->idPostingan());
        }
        self::tampil('identitas', ['judul' => 'Identitas Pembuat', 'objek' => $objek,
            'pembuat' => $admin->lihatPembuatAnonim($objek)]);
    }

    private static function sasaran(int $id): Anggota
    {
        return Pengguna::cari($id) ?? throw new GalatHttp(404);
    }

    /** UC-21 */
    public static function tambahPoin(int $id): void
    {
        $admin = Auth::admin();
        try {
            $s = $admin->tambahPoinPelanggaran(self::sasaran($id), masukan('alasan'));
            Sesi::kilas('sukses', 'Poin ditambahkan. ' . $s->ringkasan());
        } catch (GalatValidasi $ex) {
            Sesi::kilas('galat', $ex->getMessage());
        }
        alihkan("/profil/$id");
    }

    /** UC-22 */
    public static function sanksi(int $id): void
    {
        $admin = Auth::admin();
        try {
            $s = $admin->tetapkanSanksiLangsung(self::sasaran($id), masukan('jenis'), (int) masukan('hari'), masukan('alasan'));
            Sesi::kilas('sukses', $s->ringkasan());
        } catch (GalatValidasi $ex) {
            Sesi::kilas('galat', $ex->getMessage());
        }
        alihkan("/profil/$id");
    }

    public static function pulihkan(int $id): void
    {
        Auth::admin()->pulihkanAkun(self::sasaran($id));
        Sesi::kilas('sukses', 'Akun dipulihkan dan keputusan dicatat.');
        alihkan('/admin/akun');
    }

    public static function akunBersanksi(): void
    {
        $admin = Auth::admin();
        self::tampil('akun', ['judul' => 'Panel Admin', 'tab' => 'akun', 'daftar' => $admin->lihatAkunBersanksi()]);
    }
}
