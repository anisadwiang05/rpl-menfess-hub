<?php
declare(strict_types=1);

final class Laporan
{
    private function __construct(private array $b)
    {
    }

    public static function cari(int $id): ?self
    {
        $b = Database::satu('SELECT * FROM laporan WHERE idLaporan = ?', [$id]);
        return $b ? new self($b) : null;
    }

    /** @return self[] */
    public static function belumDitinjau(int $idPostingan): array
    {
        return array_map(static fn (array $b) => new self($b), Database::semua(
            "SELECT * FROM laporan WHERE idPostingan = ? AND status = 'BelumDitinjau' ORDER BY idLaporan", [$idPostingan]));
    }

    public function putuskan(Admin $admin, KeputusanLaporan $keputusan): void
    {
        Database::jalankan("UPDATE laporan SET status = 'SudahDiputuskan', keputusan = ?, waktuKeputusan = ?, idAdmin = ?
            WHERE idLaporan = ? AND status = 'BelumDitinjau'",
            [$keputusan->value, sekarang(), $admin->idPengguna(), $this->idLaporan()]);
    }

    public function idLaporan(): int { return (int) $this->b['idLaporan']; }
    public function idPelapor(): int { return (int) $this->b['idPelapor']; }
    public function idPostingan(): int { return (int) $this->b['idPostingan']; }
    public function alasan(): AlasanLaporan { return AlasanLaporan::from($this->b['alasan']); }
    public function keterangan(): ?string { return $this->b['keterangan']; }
    public function status(): StatusLaporan { return StatusLaporan::from($this->b['status']); }
}
