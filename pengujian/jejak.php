<?php
/** Menjalankan satu jalur white box di bawah phpdbg dan menulis hasil beserta baris yang dieksekusi. */
declare(strict_types=1);

[, $kode, $kunci, $keluaran] = $argv;
muatAplikasi($akar, $penyimpanan);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
Database::jalankan('DELETE FROM percobaan_login');

/** Ditulis lewat destruktor agar tetap jalan bila fungsi yang diuji memanggil exit. */
final class Perekam
{
    public ?Closure $nilai = null;
    private bool $selesai = false;

    public function __construct(private string $keluaran, private string $akar)
    {
    }

    public function tulis(): void
    {
        if ($this->selesai || !$this->nilai) {
            return;
        }
        $this->selesai = true;
        $jejak = phpdbg_end_oplog() ?? [];
        $html = '';
        while (ob_get_level() > 0) {
            $html = ob_get_clean() . $html;
        }
        [$ok, $aktual] = ($this->nilai)($html);
        $baris = [];
        foreach ($jejak as $berkas => $b) {
            if (str_starts_with($berkas, $this->akar . '/src/')) {
                $baris[substr($berkas, strlen($this->akar) + 1)] = array_keys($b);
            }
        }
        file_put_contents($this->keluaran, json_encode(['ok' => (bool) $ok, 'aktual' => $aktual, 'baris' => $baris], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public function __destruct()
    {
        $this->tulis();
    }
}
$rekam = new Perekam($keluaran, $akar);
$ya = static fn (bool $b) => $b ? 'ya' : 'tidak';
$tangkap = static function (callable $f): array {
    try {
        return [$f(), null];
    } catch (Throwable $ex) {
        return [null, $ex];
    }
};
$galat = static fn (?Throwable $ex) => match (true) {
    $ex === null => 'tanpa galat',
    $ex instanceof GalatHttp => "GalatHttp {$ex->status} \"{$ex->getMessage()}\"",
    $ex instanceof GalatValidasi => 'GalatValidasi (' . implode(', ', array_keys($ex->galat)) . ') "' . $ex->getMessage() . '"',
    default => get_class($ex),
};

switch ($kode) {
    case 'WB-01':
        $status = ['menunggu' => 'MenungguVerifikasi', 'ditolak' => 'Ditolak', 'suspend' => 'Suspend', 'nonaktif' => 'Nonaktif'][$kunci] ?? 'Terverifikasi';
        $p = akunBaru($status, 0, '3' . substr((string) hrtime(true), -9));
        if ($kunci === 'suspend') {
            Database::jalankan('UPDATE pengguna SET suspendSampai = ? WHERE idPengguna = ?', [date('Y-m-d H:i:s', time() + 86400), $p->idPengguna()]);
        }
        $nim = $p->nim();
        $sandi = sandiUji();
        if ($kunci === 'nim-kosong') { $nim = ''; }
        if ($kunci === 'sandi-kosong') { $sandi = ''; }
        if ($kunci === 'tak-terdaftar') { $nim = '999999999'; }
        if ($kunci === 'sandi-201') { $sandi = str_repeat('a', 201); }
        if ($kunci === 'sandi-salah') { $sandi = 'salah-sekali'; }
        if ($kunci === 'terlampaui') {
            for ($i = 0; $i < 5; $i++) { BatasPercobaan::catat('login', $nim); }
        }
        if ($kunci === 'sementara') {
            $sandi = 'SementaraUji2';
            Database::jalankan('UPDATE pengguna SET sandiSementaraHash = ?, sandiSementaraBerlakuSampai = ? WHERE idPengguna = ?',
                [Pengguna::hash($sandi), date('Y-m-d H:i:s', time() + 600), $p->idPengguna()]);
        }
        ob_start();
        Sesi::mulai();
        $_POST = ['nim' => $nim, 'kataSandi' => $sandi];
        $rekam->nilai = static function (string $html) use ($kunci, $p, $ya): array {
            $kodeHttp = http_response_code() ?: 200;
            $sesi = ($_SESSION['idPengguna'] ?? null) === $p->idPengguna();
            preg_match('#<div class="pesan [a-z]+" role="alert">.*?<div><b>(.*?)</b>#s', $html, $m);
            $pesan = html_entity_decode($m[1] ?? '');
            $wajib = $sesi && Pengguna::cari($p->idPengguna())->wajibGantiSandi();
            $netral = $pesan === 'NIM atau kata sandi salah';
            $ok = match ($kunci) {
                'terlampaui' => $kodeHttp === 429 && !$sesi,
                'menunggu' => $pesan === 'Menunggu verifikasi' && !$sesi,
                'ditolak' => $pesan === 'Pendaftaran Anda ditolak' && !$sesi && isset($_SESSION['ajukanUlang']),
                'suspend' => str_starts_with($pesan, 'Akun ditangguhkan sampai') && !$sesi,
                'nonaktif' => $pesan === 'Akun dinonaktifkan' && !$sesi,
                'sementara' => $sesi && $wajib && $kodeHttp === 303,
                'normal' => $sesi && !$wajib && $kodeHttp === 303,
                default => $netral && !$sesi,
            };
            return [$ok, "Respons $kodeHttp" . ($pesan !== '' ? "; pesan “{$pesan}”" : '') . '; sesi login dibuat: ' . $ya($sesi)
                . ($sesi ? '; wajib ganti sandi: ' . $ya($wajib) : '') . ($kunci === 'ditolak' ? '; sesi Ajukan Ulang: ' . $ya(isset($_SESSION['ajukanUlang'])) : '')];
        };
        phpdbg_start_oplog();
        AuthController::masuk();
        $rekam->tulis();
        break;

    case 'WB-02':
        $teks = ['teks-0' => '', 'semua-salah' => '', 'teks-1001' => str_repeat('a', 1001)][$kunci] ?? 'halo';
        $kat = ['kat-valid' => 'Kehilangan', 'kat-salah' => 'Keluhan', 'semua-salah' => 'Keluhan'][$kunci] ?? '';
        $foto = null;
        if ($kunci === 'foto-salah' || $kunci === 'semua-salah') {
            imagegif(imagecreatetruecolor(5, 5), "$penyimpanan/wb.gif");
            $foto = ['error' => UPLOAD_ERR_OK, 'tmp_name' => "$penyimpanan/wb.gif"];
        }
        phpdbg_start_oplog();
        [$r, $ex] = $tangkap(static fn () => Postingan::validasi($teks, $kat, $foto));
        $rekam->nilai = static function () use ($kunci, $r, $ex, $galat): array {
            $kolom = $ex instanceof GalatValidasi ? array_keys($ex->galat) : [];
            $ok = match ($kunci) {
                'valid' => !$ex && $r === null,
                'kat-valid' => !$ex && $r === Kategori::Kehilangan,
                'teks-0', 'teks-1001' => $kolom === ['teks'],
                'kat-salah' => $kolom === ['kategori'],
                'foto-salah' => $kolom === ['foto'],
                'semua-salah' => $kolom === ['teks', 'kategori', 'foto'],
            };
            return [$ok, $ex ? $galat($ex) : 'Lolos; kembalian ' . ($r?->value ?? 'null')];
        };
        $rekam->tulis();
        break;

    case 'WB-03':
        $pembuat = akunBaru('Terverifikasi', 0, '31' . substr((string) hrtime(true), -9));
        $lain = akunBaru('Terverifikasi', 0, '32' . substr((string) hrtime(true), -9));
        $p = $pembuat->buatPostingan('wb terlihat', '', null, false);
        if ($kunci !== 'tayang') {
            $p->takedown('alasan uji');
        }
        $pengamat = ['pembuat' => $pembuat, 'admin' => admin()][$kunci] ?? $lain;
        phpdbg_start_oplog();
        $r = $p->terlihatOleh($pengamat);
        $rekam->nilai = static fn () => [$r === ($kunci !== 'lain'), 'Mengembalikan ' . var_export($r, true)];
        $rekam->tulis();
        break;

    case 'WB-04':
        $pembuat = akunBaru('Terverifikasi', 0, '41' . substr((string) hrtime(true), -9));
        $pelapor = akunBaru('Terverifikasi', 0, '42' . substr((string) hrtime(true), -9));
        $adm = admin();
        $p = $pembuat->buatPostingan('wb putusan', '', null, false);
        $l = $pelapor->laporkanPostingan($p, 'Spam', '');
        if ($kunci === 'hilang') {
            $pembuat->hapusPostingan($p);
        }
        if ($kunci === 'sudah') {
            Database::jalankan('UPDATE postingan SET ditakedown = 1, alasanTakedown = ? WHERE idPostingan = ?', ['lebih dulu', $p->idPostingan()]);
        }
        if ($kunci === 'nol') {
            $adm->putuskanLaporan($l, 'putusan pertama');
            $adm->batalTakedownPostingan(Postingan::cari($p->idPostingan()));
        }
        $alasan = ['pendek' => 'abcd', 'panjang' => str_repeat('r', 256)][$kunci] ?? 'abcde';
        $id = $p->idPostingan();
        $logSebelum = hitung('SELECT COUNT(*) FROM log_akses');
        $logLaporan = hitung("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'KeputusanLaporan' AND objekId = ?", [$l->idLaporan()]);
        phpdbg_start_oplog();
        [, $ex] = $tangkap(static fn () => $adm->putuskanLaporan($l, $alasan));
        $rekam->nilai = static function () use ($kunci, $ex, $galat, $id, $l, $logSebelum, $logLaporan, $ya): array {
            $q = Postingan::cari($id);
            $s = Laporan::cari($l->idLaporan())?->status()->value ?? 'terhapus';
            $log = hitung('SELECT COUNT(*) FROM log_akses') - $logSebelum;
            $putusanBaru = hitung("SELECT COUNT(*) FROM log_akses WHERE jenisAksi = 'KeputusanLaporan' AND objekId = ?", [$l->idLaporan()]) - $logLaporan;
            $ok = match ($kunci) {
                'sukses' => !$ex && $q->ditakedown() && $s === 'SudahDiputuskan' && $log === 2,
                'hilang' => $ex instanceof GalatHttp && $ex->status === 404 && $log === 0,
                'pendek', 'panjang' => $ex instanceof GalatValidasi && !$q->ditakedown() && $s === 'BelumDitinjau' && $log === 0,
                'sudah' => $ex instanceof GalatHttp && $ex->status === 409 && $s === 'BelumDitinjau' && $log === 0,
                'nol' => !$ex && $q->ditakedown() && $log === 1 && $putusanBaru === 0,
            };
            return [$ok, $galat($ex) . '; postingan di-takedown: ' . ($q ? $ya($q->ditakedown()) : 'postingan tidak ada') . "; status laporan: $s; catatan log baru: $log"];
        };
        $rekam->tulis();
        break;

    case 'WB-05':
        $pembuat = akunBaru('Terverifikasi', 0, '51' . substr((string) hrtime(true), -9));
        $pelapor = akunBaru('Terverifikasi', 0, '52' . substr((string) hrtime(true), -9));
        $p = $pembuat->buatPostingan('wb lapor', '', null, false);
        if ($kunci === 'takedown') { $p->takedown('alasan uji'); }
        if ($kunci === 'ganda') { $pelapor->laporkanPostingan($p, 'Spam', ''); }
        $oleh = ['admin' => admin(), 'sendiri' => $pembuat][$kunci] ?? $pelapor;
        $alasan = ['alasan' => 'Bohong', 'keduanya' => ''][$kunci] ?? 'Spam';
        $ket = ['keterangan' => str_repeat('k', 501), 'keduanya' => str_repeat('k', 501), 'galat-db' => "\xff\xfe"][$kunci] ?? 'x';
        phpdbg_start_oplog();
        [$r, $ex] = $tangkap(static fn () => $oleh->laporkanPostingan($p, $alasan, $ket));
        $rekam->nilai = static function () use ($kunci, $r, $ex, $galat, $p, $oleh): array {
            $n = hitung('SELECT COUNT(*) FROM laporan WHERE idPostingan = ? AND idPelapor = ?', [$p->idPostingan(), $oleh->idPengguna()]);
            $kolom = $ex instanceof GalatValidasi ? array_keys($ex->galat) : [];
            $ok = match ($kunci) {
                'sah' => !$ex && $r->status() === StatusLaporan::BelumDitinjau && $n === 1,
                'admin', 'sendiri' => $ex instanceof GalatHttp && $ex->status === 403 && $n === 0,
                'takedown' => $ex instanceof GalatHttp && $ex->status === 404 && $n === 0,
                'alasan' => $kolom === ['alasan'] && $n === 0,
                'keterangan' => $kolom === ['keterangan'] && $n === 0,
                'keduanya' => $kolom === ['alasan', 'keterangan'] && $n === 0,
                'ganda' => $kolom === ['duplikat'] && $n === 1,
                'galat-db' => $ex instanceof PDOException && $ex->getCode() !== '23000' && $n === 0,
            };
            $ket = $ex ? $galat($ex) . ($ex instanceof PDOException ? " SQLSTATE {$ex->getCode()}" : '') : "Laporan tersimpan berstatus {$r->status()->value}";
            return [$ok, "$ket; jumlah laporan pelapor: $n"];
        };
        $rekam->tulis();
        break;

    case 'WB-06':
        class_exists('Sanksi');
        class_exists('JenisSanksi');
        phpdbg_start_oplog();
        [$r, $ex] = $tangkap(static fn () => Sanksi::tentukanDariPoin((int) $kunci));
        $rekam->nilai = static function () use ($kunci, $r, $ex, $galat): array {
            $harap = [1 => 'Peringatan', 2 => 'PeringatanAkhir', 4 => 'Suspend', 5 => 'NonaktifPermanen'][(int) $kunci] ?? null;
            $ok = $harap === null ? $ex instanceof InvalidArgumentException : $r?->value === $harap;
            return [$ok, $ex ? $galat($ex) . " \"{$ex->getMessage()}\"" : "Mengembalikan {$r->value}"];
        };
        $rekam->tulis();
        break;
}
