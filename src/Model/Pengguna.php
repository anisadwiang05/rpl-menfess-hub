<?php
declare(strict_types=1);

/** Kelas induk abstrak untuk semua akun (CD-01). */
abstract class Pengguna
{
    protected function __construct(
        private int $idPengguna,
        private string $nim,
        private string $namaLengkap,
        private string $email,
        private string $kataSandiHash,
        private ?string $fotoProfil,
        private ?string $fotoKtm,
        private string $tanggalBergabung,
        private StatusAkun $statusAkun,
        private ?string $alasanPenolakan,
        private int $poinPelanggaran,
        private ?string $suspendSampai,
        private bool $wajibGantiSandi,
        private ?string $sandiSementaraHash,
        private ?string $sandiSementaraBerlakuSampai,
    ) {
    }

    public static function dariBaris(array $b): Anggota
    {
        $kelas = $b['peran'] === 'Admin' ? Admin::class : Anggota::class;
        return new $kelas(
            (int) $b['idPengguna'], $b['nim'], $b['namaLengkap'], $b['email'], $b['kataSandiHash'],
            $b['fotoProfil'], $b['fotoKtm'], $b['tanggalBergabung'], StatusAkun::from($b['statusAkun']),
            $b['alasanPenolakan'], (int) $b['poinPelanggaran'], $b['suspendSampai'], (bool) $b['wajibGantiSandi'],
            $b['sandiSementaraHash'], $b['sandiSementaraBerlakuSampai'],
        );
    }

    public static function cari(int $id, bool $kunci = false): ?Anggota
    {
        $b = Database::satu('SELECT * FROM pengguna WHERE idPengguna = ?' . ($kunci ? ' FOR UPDATE' : ''), [$id]);
        return $b ? self::dariBaris($b) : null;
    }

    public static function cariNim(string $nim): ?Anggota
    {
        $b = Database::satu('SELECT * FROM pengguna WHERE nim = ?', [$nim]);
        return $b ? self::dariBaris($b) : null;
    }

    public static function hash(string $kataSandi): string
    {
        return password_hash($kataSandi, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    }

    public static function galatSandi(string $s): ?string
    {
        if (mb_strlen($s) < 8) {
            return 'Kata sandi minimal 8 karakter.';
        }
        return strlen($s) > 72 ? 'Kata sandi maksimal 72 karakter.' : null;
    }

    /**
     * Mencocokkan NIM dan kata sandi (FR-06). Mengembalikan false bila tidak cocok.
     * Status akun diperiksa terpisah lewat bisaLogin() agar pesan status hanya muncul bagi pemilik sandi.
     */
    public function login(string $nim, string $kataSandi): bool
    {
        if ($nim !== $this->nim) {
            return false;
        }
        if ($this->sandiSementaraHash !== null && $this->sandiSementaraBerlakuSampai > sekarang()
            && password_verify($kataSandi, $this->sandiSementaraHash)) {
            $this->wajibGantiSandi = true;
            Database::jalankan('UPDATE pengguna SET wajibGantiSandi = 1 WHERE idPengguna = ?', [$this->idPengguna]);
            return true;
        }
        if (!password_verify($kataSandi, $this->kataSandiHash)) {
            return false;
        }
        // Masuk dengan sandi asli membatalkan sandi sementara yang belum dipakai.
        Database::jalankan('UPDATE pengguna SET sandiSementaraHash = NULL, sandiSementaraBerlakuSampai = NULL, wajibGantiSandi = 0
            WHERE idPengguna = ? AND sandiSementaraHash IS NOT NULL', [$this->idPengguna]);
        if ($this->sandiSementaraHash !== null) {
            $this->wajibGantiSandi = false;
            $this->sandiSementaraHash = null;
        }
        return true;
    }

    public function logout(): void
    {
        Sesi::akhiri();
    }

    /** BR-01: hanya akun terverifikasi dan tidak sedang disanksi. Suspend yang sudah habis dipulihkan otomatis. */
    public function bisaLogin(): bool
    {
        if ($this->statusAkun === StatusAkun::Suspend && $this->suspendSampai !== null && $this->suspendSampai <= sekarang()) {
            $this->statusAkun = StatusAkun::Terverifikasi;
            $this->suspendSampai = null;
            Database::jalankan("UPDATE pengguna SET statusAkun = 'Terverifikasi', suspendSampai = NULL WHERE idPengguna = ?",
                [$this->idPengguna]);
        }
        return $this->statusAkun === StatusAkun::Terverifikasi;
    }

    /** Membuat kata sandi sementara acak, berlaku 60 menit, dikirim ke email terdaftar (FR-08, NFR-20). */
    public function resetKataSandi(): void
    {
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $sementara = '';
        for ($i = 0; $i < 12; $i++) {
            $sementara .= $abjad[random_int(0, strlen($abjad) - 1)];
        }
        Database::jalankan('UPDATE pengguna SET sandiSementaraHash = ?, sandiSementaraBerlakuSampai = ? WHERE idPengguna = ?',
            [self::hash($sementara), date('Y-m-d H:i:s', time() + 3600), $this->idPengguna]);
        $terkirim = Surel::kirim($this->email, 'Kata sandi sementara MenfessHub',
            "Halo {$this->namaLengkap},\n\nKata sandi sementara Anda: $sementara\nBerlaku 60 menit. "
            . "Setelah masuk, Anda wajib menggantinya.\nAbaikan email ini bila Anda tidak memintanya.");
        if (!$terkirim) {
            throw new RuntimeException('Pengiriman email gagal.');
        }
    }

    public function gantiKataSandi(string $kataBaru): void
    {
        if ($galat = self::galatSandi($kataBaru)) {
            throw new GalatValidasi(['kataBaru' => $galat]);
        }
        $this->kataSandiHash = self::hash($kataBaru);
        $this->wajibGantiSandi = false;
        $this->sandiSementaraHash = null;
        Database::jalankan('UPDATE pengguna SET kataSandiHash = ?, wajibGantiSandi = 0, sandiSementaraHash = NULL,
            sandiSementaraBerlakuSampai = NULL WHERE idPengguna = ?', [$this->kataSandiHash, $this->idPengguna]);
    }

    public function cocokSandiSementara(string $s): bool
    {
        return $this->sandiSementaraHash !== null && $this->sandiSementaraBerlakuSampai > sekarang()
            && password_verify($s, $this->sandiSementaraHash);
    }

    /** Sidik kredensial: sesi lama gugur bila kata sandi berubah. */
    public function sidikSandi(): string
    {
        return hash('sha256', $this->kataSandiHash);
    }

    public function gantiFotoProfil(array $foto): void
    {
        $baru = Unggahan::simpan($foto, 'profil');
        Database::jalankan('UPDATE pengguna SET fotoProfil = ? WHERE idPengguna = ?', [$baru, $this->idPengguna]);
        Unggahan::hapus('profil', $this->fotoProfil);
        $this->fotoProfil = $baru;
    }

    /** @return Notifikasi[] */
    public function lihatNotifikasi(): array
    {
        return Notifikasi::milik($this->idPengguna);
    }

    public function bacaNotifikasi(Notifikasi $n): void
    {
        if ($n->idPenerima() !== $this->idPengguna) {
            throw new GalatHttp(404, 'Notifikasi tidak ditemukan.');
        }
        $n->tandaiDibaca();
    }

    public function tandaiSemuaDibaca(): void
    {
        Notifikasi::tandaiSemua($this->idPengguna);
    }

    public function lihatProfil(): Pengguna
    {
        return $this;
    }

    public function adalahAdmin(): bool
    {
        return $this instanceof Admin;
    }

    public function idPengguna(): int { return $this->idPengguna; }
    public function nim(): string { return $this->nim; }
    public function namaLengkap(): string { return $this->namaLengkap; }
    public function email(): string { return $this->email; }
    public function fotoProfil(): ?string { return $this->fotoProfil; }
    public function fotoKtm(): ?string { return $this->fotoKtm; }
    public function tanggalBergabung(): string { return $this->tanggalBergabung; }
    public function statusAkun(): StatusAkun { return $this->statusAkun; }
    public function alasanPenolakan(): ?string { return $this->alasanPenolakan; }
    public function poinPelanggaran(): int { return $this->poinPelanggaran; }
    public function suspendSampai(): ?string { return $this->suspendSampai; }
    public function wajibGantiSandi(): bool { return $this->wajibGantiSandi; }
}
