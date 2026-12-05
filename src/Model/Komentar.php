<?php
declare(strict_types=1);

final class Komentar
{
    private function __construct(private array $b)
    {
    }

    private const PILIH = 'SELECT k.*, u.namaLengkap AS _nama, u.peran AS _peran, u.fotoProfil AS _foto,
            d.anonim AS _anonDibalas, d.idPenulis AS _penulisDibalas, ud.namaLengkap AS _namaDibalas, d.ditakedown AS _takedownDibalas
        FROM komentar k JOIN pengguna u ON u.idPengguna = k.idPenulis
        LEFT JOIN komentar d ON d.idKomentar = k.idDibalas
        LEFT JOIN pengguna ud ON ud.idPengguna = d.idPenulis';

    /** Yang dilihat pengguna lain sebagai ganti komentar yang di-takedown. */
    public const TANDA_TAKEDOWN = 'Komentar ini telah di-takedown oleh admin.';
    /** Catatan bagi pembuatnya (dan Admin), yang tetap melihat isinya. */
    public const CATATAN_TAKEDOWN = 'Komentar ini telah di-takedown admin dan tidak tampil untuk pengguna lain.';

    public static function cari(int $id): ?self
    {
        $b = Database::satu(self::PILIH . ' WHERE k.idKomentar = ?', [$id]);
        return $b ? new self($b) : null;
    }

    /** FR-21: berurutan menurut waktu. */
    public static function padaPostingan(int $idPostingan): array
    {
        return array_map(static fn (array $b) => new self($b),
            Database::semua(self::PILIH . ' WHERE k.idPostingan = ? ORDER BY k.waktuDibuat, k.idKomentar', [$idPostingan]));
    }

    /**
     * Mengelompokkan komentar menjadi dua tingkat: tiap komentar utama diikuti semua balasan dalam grupnya, menurut waktu.
     * @param self[] $semua
     * @return array<array{self, self[]}>
     */
    public static function berutas(array $semua): array
    {
        $balasan = [];
        foreach ($semua as $k) {
            if ($k->idInduk() !== null) {
                $balasan[$k->idInduk()][] = $k;
            }
        }
        $utas = [];
        foreach ($semua as $k) {
            if ($k->idInduk() === null) {
                $utas[] = [$k, $balasan[$k->idKomentar()] ?? []];
            }
        }
        return $utas;
    }

    public static function validasi(string $isi): void
    {
        $n = mb_strlen($isi);
        if ($n < 1 || $n > 500) {
            throw new GalatValidasi(['isi' => 'Komentar wajib diisi (1 sampai 500 karakter).']);
        }
    }

    public function namaTampil(?Pengguna $pengamat = null): string
    {
        return $this->anonim() && !($pengamat?->adalahAdmin()) ? 'Anonim' : $this->b['_nama'];
    }

    public function punyaLencanaAdmin(): bool
    {
        return !$this->anonim() && $this->b['_peran'] === 'Admin';
    }

    public function edit(string $isi): void
    {
        self::validasi($isi);
        Database::jalankan('UPDATE komentar SET isi = ?, diedit = 1 WHERE idKomentar = ?', [$isi, $this->idKomentar()]);
    }

    /** Hanya menyembunyikan: isi tetap tersimpan dan bisa ditampilkan lagi. */
    public function takedown(string $alasan): bool
    {
        $ok = Database::jalankan('UPDATE komentar SET ditakedown = 1, alasanTakedown = ? WHERE idKomentar = ? AND ditakedown = 0',
            [$alasan, $this->idKomentar()])->rowCount() === 1;
        $this->b['ditakedown'] = 1;
        return $ok;
    }

    public function batalTakedown(): bool
    {
        $ok = Database::jalankan('UPDATE komentar SET ditakedown = 0, alasanTakedown = NULL WHERE idKomentar = ? AND ditakedown = 1',
            [$this->idKomentar()])->rowCount() === 1;
        $this->b['ditakedown'] = 0;
        return $ok;
    }

    public function ditakedown(): bool { return (bool) $this->b['ditakedown']; }
    /** Hanya untuk pembuat dan Admin. */
    public function alasanTakedown(): ?string { return $this->b['alasanTakedown']; }

    /** Isi komentar yang di-takedown hanya untuk pembuatnya dan Admin. */
    public function terlihatOleh(Pengguna $p): bool
    {
        return !$this->ditakedown() || $this->milik($p) || $p->adalahAdmin();
    }

    public function milik(Pengguna $p): bool
    {
        return $this->idPembuat() === $p->idPengguna();
    }

    public function idKomentar(): int { return (int) $this->b['idKomentar']; }
    public function idPostingan(): int { return (int) $this->b['idPostingan']; }
    public function idInduk(): ?int { return $this->b['idInduk'] === null ? null : (int) $this->b['idInduk']; }
    public function idDibalas(): ?int { return $this->b['idDibalas'] === null ? null : (int) $this->b['idDibalas']; }

    /** Penanda @nama untuk balasan atas balasan. Komentar anonim disebut "Anonim" tanpa id, juga bagi Admin. */
    public function sebutan(): ?array
    {
        if ($this->idDibalas() === null || $this->b['_penulisDibalas'] === null || $this->b['_takedownDibalas']) {
            return null;
        }
        return $this->b['_anonDibalas'] ? ['nama' => 'Anonim', 'id' => null]
            : ['nama' => $this->b['_namaDibalas'], 'id' => (int) $this->b['_penulisDibalas']];
    }

    public const BALASAN_TAMPIL = 2;

    /** Hanya untuk pemeriksaan di sisi server. */
    public function idPembuat(): int { return (int) $this->b['idPenulis']; }
    public function isi(): string { return $this->b['isi']; }
    public function anonim(): bool { return (bool) $this->b['anonim']; }
    public function waktuDibuat(): string { return $this->b['waktuDibuat']; }
    public function diedit(): bool { return (bool) $this->b['diedit']; }

    public function pembuatPublik(): ?array
    {
        return $this->anonim() ? null : ['id' => $this->idPembuat(), 'nama' => $this->b['_nama'], 'foto' => $this->b['_foto']];
    }
}
