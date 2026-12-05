<?php
declare(strict_types=1);

final class Postingan
{
    private function __construct(private array $b)
    {
    }

    private const PILIH = 'SELECT p.*, u.namaLengkap AS _nama, u.peran AS _peran, u.fotoProfil AS _foto,
            (SELECT COUNT(*) FROM komentar k WHERE k.idPostingan = p.idPostingan AND k.ditakedown = 0) AS _komentar,
            (SELECT COUNT(*) FROM dilihat d WHERE d.idPostingan = p.idPostingan) AS _dilihat
        FROM postingan p JOIN pengguna u ON u.idPengguna = p.idPembuat';

    /** $syarat dan $urut hanya berisi potongan SQL tetap dari kode; nilai selalu lewat $param. */
    public static function daftar(string $syarat, array $param, string $urut = 'p.idPostingan DESC'): array
    {
        return array_map(static fn (array $b) => new self($b),
            Database::semua(self::PILIH . " WHERE $syarat ORDER BY $urut", $param));
    }

    public static function cari(int $id): ?self
    {
        return self::daftar('p.idPostingan = ?', [$id])[0] ?? null;
    }

    public static function validasi(string $teks, string $kategori, ?array $foto): ?Kategori
    {
        $galat = [];
        $n = mb_strlen($teks);
        if ($n < 1 || $n > 1000) {
            $galat['teks'] = 'Isi postingan wajib diisi (1 sampai 1.000 karakter).';
        }
        $kat = $kategori === '' ? null : Kategori::tryFrom($kategori);
        if ($kategori !== '' && !$kat) {
            $galat['kategori'] = 'Kategori tidak dikenal.';
        }
        if (Unggahan::ada($foto)) {
            try {
                Unggahan::periksa($foto);
            } catch (GalatValidasi $ex) {
                $galat += $ex->galat;
            }
        }
        if ($galat) {
            throw new GalatValidasi($galat);
        }
        return $kat;
    }

    /**
     * "Anonim" bagi pengamat selain Admin. Halaman umum memanggilnya tanpa pengamat sehingga nama asli
     * tidak pernah masuk ke HTML; Admin melihat identitas hanya lewat Admin::lihatPembuatAnonim().
     */
    public function namaTampil(?Pengguna $pengamat = null): string
    {
        return $this->anonim() && !($pengamat?->adalahAdmin()) ? 'Anonim' : $this->b['_nama'];
    }

    public function punyaLencanaAdmin(): bool
    {
        return !$this->anonim() && $this->b['_peran'] === 'Admin';
    }

    public function jumlahKomentar(): int
    {
        return (int) $this->b['_komentar'];
    }

    public function jumlahDilihat(): int
    {
        return (int) $this->b['_dilihat'];
    }

    /** Satu pengguna dihitung sekali; pembuatnya sendiri dan postingan yang di-takedown tidak dihitung. */
    public function catatDilihat(Pengguna $pengamat): void
    {
        if ($this->milik($pengamat) || $this->ditakedown()) {
            return;
        }
        $baru = Database::jalankan('INSERT IGNORE INTO dilihat (idPostingan, idPengguna, waktuDilihat) VALUES (?, ?, ?)',
            [$this->idPostingan(), $pengamat->idPengguna(), sekarang()])->rowCount();
        $this->b['_dilihat'] += $baru;
    }

    public function jumlahPelapor(): int
    {
        return (int) Database::nilai('SELECT COUNT(DISTINCT idPelapor) FROM laporan WHERE idPostingan = ?', [$this->idPostingan()]);
    }

    public function edit(string $teks, string $kategori, ?array $foto, bool $hapusFoto = false): void
    {
        $kat = self::validasi($teks, $kategori, $foto);
        $lama = $this->foto();
        $baru = Unggahan::ada($foto) ? Unggahan::simpan($foto, 'foto') : ($hapusFoto ? null : $lama);
        Database::jalankan('UPDATE postingan SET teks = ?, kategori = ?, foto = ?, diedit = 1 WHERE idPostingan = ?',
            [$teks, $kat?->value, $baru, $this->idPostingan()]);
        if ($baru !== $lama) {
            Unggahan::hapus('foto', $lama);
        }
    }

    public const CATATAN_TAKEDOWN = 'Postingan ini telah di-takedown admin dan tidak tampil untuk pengguna lain.';

    public function takedown(string $alasan): bool
    {
        $ok = Database::jalankan('UPDATE postingan SET ditakedown = 1, alasanTakedown = ? WHERE idPostingan = ? AND ditakedown = 0',
            [$alasan, $this->idPostingan()])->rowCount() === 1;
        $this->b['ditakedown'] = 1;
        return $ok;
    }

    public function batalTakedown(): bool
    {
        $ok = Database::jalankan('UPDATE postingan SET ditakedown = 0, alasanTakedown = NULL WHERE idPostingan = ? AND ditakedown = 1',
            [$this->idPostingan()])->rowCount() === 1;
        $this->b['ditakedown'] = 0;
        return $ok;
    }

    /** Postingan yang di-takedown hanya untuk pembuatnya dan Admin. */
    public function terlihatOleh(Pengguna $p): bool
    {
        return !$this->ditakedown() || $this->milik($p) || $p->adalahAdmin();
    }

    public function milik(Pengguna $p): bool
    {
        return $this->idPembuat() === $p->idPengguna();
    }

    public function idPostingan(): int { return (int) $this->b['idPostingan']; }
    /** Hanya untuk pemeriksaan di sisi server. Jangan dicetak ke HTML bila anonim (NFR-07). */
    public function idPembuat(): int { return (int) $this->b['idPembuat']; }
    public function teks(): string { return $this->b['teks']; }
    public function kategori(): ?Kategori { return $this->b['kategori'] ? Kategori::from($this->b['kategori']) : null; }
    public function foto(): ?string { return $this->b['foto']; }
    public function anonim(): bool { return (bool) $this->b['anonim']; }
    public function waktuDibuat(): string { return $this->b['waktuDibuat']; }
    public function diedit(): bool { return (bool) $this->b['diedit']; }
    public function ditakedown(): bool { return (bool) $this->b['ditakedown']; }
    /** Hanya untuk pembuat dan Admin. */
    public function alasanTakedown(): ?string { return $this->b['alasanTakedown']; }

    /** Data pembuat untuk tampilan umum; kosong bila anonim. */
    public function pembuatPublik(): ?array
    {
        return $this->anonim() ? null : ['id' => $this->idPembuat(), 'nama' => $this->b['_nama'], 'foto' => $this->b['_foto']];
    }
}
