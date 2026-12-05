<?php
declare(strict_types=1);

final class Komentar
{
    private function __construct(private array $b)
    {
    }

    private const PILIH = 'SELECT k.*, u.namaLengkap AS _nama, u.peran AS _peran, u.fotoProfil AS _foto
        FROM komentar k JOIN pengguna u ON u.idPengguna = k.idPenulis';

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
     * Mengelompokkan komentar menjadi satu tingkat: tiap komentar induk diikuti balasannya, keduanya menurut waktu.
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

    public function milik(Pengguna $p): bool
    {
        return $this->idPembuat() === $p->idPengguna();
    }

    public function idKomentar(): int { return (int) $this->b['idKomentar']; }
    public function idPostingan(): int { return (int) $this->b['idPostingan']; }
    public function idInduk(): ?int { return $this->b['idInduk'] === null ? null : (int) $this->b['idInduk']; }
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
