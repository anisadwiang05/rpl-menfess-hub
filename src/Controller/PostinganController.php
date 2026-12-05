<?php
declare(strict_types=1);

final class PostinganController
{
    private const PER_MUAT = 20;

    /** UC-07, UC-08 */
    public static function beranda(array $extra = []): void
    {
        $aku = Auth::wajib();
        $kategori = Kategori::tryFrom(is_string($_GET['kategori'] ?? null) ? $_GET['kategori'] : '');
        $sebelum = max(0, (int) ($_GET['sebelum'] ?? 0)) ?: null;
        $gagal = false;
        try {
            $daftar = $aku->lihatFeed($kategori, $sebelum, self::PER_MUAT + 1);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $daftar = [];
            $gagal = true;
        }
        $ada = count($daftar) > self::PER_MUAT;
        $daftar = array_slice($daftar, 0, self::PER_MUAT);
        $lanjut = $ada ? '/?' . http_build_query(array_filter(['kategori' => $kategori?->value,
            'sebelum' => end($daftar)->idPostingan()])) : null;
        $data = $extra + ['judul' => 'Beranda', 'menu' => 'beranda', 'kategori' => $kategori, 'daftar' => $daftar,
            'lanjut' => $lanjut, 'gagal' => $gagal, 'aku' => $aku];
        if (isset($_GET['parsial'])) {
            echo Tampilan::render('feed/daftar', $data);
            return;
        }
        Tampilan::tampil('feed/beranda', $data);
    }

    /** UC-09 */
    public static function buat(): void
    {
        $aku = Auth::wajib();
        $lama = ['teks' => masukan('teks'), 'kategori' => masukan('kategori'), 'anonim' => isset($_POST['anonim'])];
        try {
            $aku->buatPostingan($lama['teks'], $lama['kategori'], $_FILES['foto'] ?? null, $lama['anonim']);
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            self::beranda(['buatGalat' => $ex->galat, 'buatLama' => $lama]);
            return;
        }
        Sesi::kilas('sukses', 'Postingan sudah tayang.');
        alihkan('/');
    }

    private static function ambil(int $id, Anggota $aku): Postingan
    {
        $p = Postingan::cari($id);
        if (!$p || ($p->ditakedown() && !$aku->adalahAdmin())) {
            throw new GalatHttp(404, 'tidak-tersedia');
        }
        return $p;
    }

    /** UC-12 */
    public static function detail(int $id, array $extra = []): void
    {
        $aku = Auth::wajib();
        $p = self::ambil($id, $aku);
        $p->catatDilihat($aku);
        Tampilan::tampil('feed/detail', $extra + ['judul' => 'Postingan', 'menu' => 'beranda', 'p' => $p,
            'komentar' => Komentar::padaPostingan($id), 'aku' => $aku,
            'editKomentar' => (int) ($_GET['edit_komentar'] ?? 0), 'lihat' => (int) ($_GET['lihat'] ?? 0)]);
    }

    /** UC-10 */
    public static function edit(int $id): void
    {
        $aku = Auth::wajib();
        $p = self::ambil($id, $aku);
        $lama = ['teks' => masukan('teks'), 'kategori' => masukan('kategori')];
        try {
            $aku->editPostingan($p, $lama['teks'], $lama['kategori'], $_FILES['foto'] ?? null, isset($_POST['hapusFoto']));
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            self::detail($id, ['editGalat' => $ex->galat, 'editLama' => $lama]);
            return;
        }
        Sesi::kilas('sukses', 'Perubahan disimpan.');
        alihkan("/postingan/$id");
    }

    /** UC-11 */
    public static function hapus(int $id): void
    {
        $aku = Auth::wajib();
        $aku->hapusPostingan(self::ambil($id, $aku));
        Sesi::kilas('sukses', 'Postingan dihapus.');
        alihkan('/');
    }

    /** UC-13, termasuk membalas komentar */
    public static function komentar(int $id): void
    {
        $aku = Auth::wajib();
        $p = self::ambil($id, $aku);
        $isi = masukan('isi');
        $dibalas = null;
        if (isset($_POST['idDibalas'])) {
            // Sasaran yang tidak sah ditolak, tidak diam-diam dijadikan komentar biasa.
            $dibalas = Komentar::cari((int) masukan('idDibalas')) ?? throw new GalatHttp(404, 'Komentar yang dibalas tidak ditemukan.');
        }
        try {
            $baru = $aku->tambahKomentar($p, $isi, isset($_POST['anonim']), $dibalas);
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            $lama = ['isi' => $isi, 'anonim' => isset($_POST['anonim'])];
            self::detail($id, $dibalas
                ? ['balasGalat' => $ex->galat, 'balasLama' => $lama, 'balasKe' => $dibalas->idKomentar()]
                : ['komentarGalat' => $ex->galat, 'komentarLama' => $lama]);
            return;
        }
        alihkan($dibalas ? "/postingan/$id?lihat={$baru->idKomentar()}#k{$baru->idKomentar()}" : "/postingan/$id");
    }

    private static function ambilKomentar(int $id, Anggota $aku): Komentar
    {
        $k = Komentar::cari($id) ?? throw new GalatHttp(404);
        self::ambil($k->idPostingan(), $aku);
        return $k;
    }

    /** UC-14 */
    public static function editKomentar(int $id): void
    {
        $aku = Auth::wajib();
        $k = self::ambilKomentar($id, $aku);
        $isi = masukan('isi');
        try {
            $aku->editKomentar($k, $isi);
        } catch (GalatValidasi $ex) {
            http_response_code(422);
            $_GET['edit_komentar'] = (string) $id;
            self::detail($k->idPostingan(), ['editKomentarGalat' => $ex->galat, 'editKomentarLama' => $isi]);
            return;
        }
        alihkan("/postingan/{$k->idPostingan()}?lihat=$id#k$id");
    }

    /** UC-15 */
    public static function hapusKomentar(int $id): void
    {
        $aku = Auth::wajib();
        $k = self::ambilKomentar($id, $aku);
        $aku->hapusKomentar($k);
        Sesi::kilas('sukses', 'Komentar dihapus.');
        alihkan('/postingan/' . $k->idPostingan());
    }

    /** Beri, ganti, atau cabut reaksi */
    public static function reaksi(int $id): void
    {
        $aku = Auth::wajib();
        $p = self::ambil($id, $aku);
        $aku->beriReaksi($p, masukan('jenis'));
        if (isset($_POST['parsial'])) {
            echo Tampilan::render('bagian/reaksi', ['p' => $p, 'aku' => $aku]);
            return;
        }
        alihkan("/postingan/$id");
    }

    /** UC-17 */
    public static function lapor(int $id): void
    {
        $aku = Auth::wajib();
        $p = self::ambil($id, $aku);
        $lama = ['alasan' => masukan('alasan'), 'keterangan' => masukan('keterangan')];
        try {
            $aku->laporkanPostingan($p, $lama['alasan'], $lama['keterangan']);
        } catch (GalatValidasi $ex) {
            if (isset($ex->galat['duplikat'])) {
                Sesi::kilas('galat', $ex->galat['duplikat']);
                alihkan("/postingan/$id");
            }
            http_response_code(422);
            self::detail($id, ['laporGalat' => $ex->galat, 'laporLama' => $lama]);
            return;
        }
        Sesi::kilas('sukses', 'Laporan diterima. Postingan tetap tayang sampai Admin memutuskan.');
        alihkan("/postingan/$id");
    }

    /** UC-16 */
    public static function komentarSaya(): void
    {
        $aku = Auth::wajib();
        Tampilan::tampil('profil/komentar-saya', ['judul' => 'Komentar Saya', 'menu' => 'komentar',
            'daftar' => $aku->lihatKomentarSaya(), 'aku' => $aku]);
    }
}
