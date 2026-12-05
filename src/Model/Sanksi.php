<?php
declare(strict_types=1);

final class Sanksi
{
    private function __construct(
        private Anggota $akun,
        private JenisSanksi $jenis,
        private ?int $jumlahHari,
        private string $alasan,
        private ?string $waktuBerakhir,
    ) {
    }

    /** Tabel 1 SRS */
    public static function tentukanDariPoin(int $poin): JenisSanksi
    {
        if ($poin < 1) {
            throw new InvalidArgumentException('Poin minimal 1.');
        }
        return match (true) {
            $poin === 1 => JenisSanksi::Peringatan,
            $poin === 2 => JenisSanksi::PeringatanAkhir,
            $poin <= 4 => JenisSanksi::Suspend,
            default => JenisSanksi::NonaktifPermanen,
        };
    }

    public static function hariDariPoin(int $poin): ?int
    {
        return match ($poin) { 3 => 3, 4 => 7, default => null };
    }

    /** Menyimpan riwayat sanksi dan mengubah status akun. Sanksi baru tidak pernah meringankan sanksi yang berjalan. */
    public static function terapkan(Admin $admin, Anggota $akun, JenisSanksi $jenis, ?int $hari, string $alasan, ?int $poin): self
    {
        $mulai = sekarang();
        $akhir = $jenis === JenisSanksi::Suspend ? date('Y-m-d H:i:s', strtotime("+$hari days")) : null;
        Database::jalankan('INSERT INTO sanksi (idAkun, idAdmin, jenis, poinSaatDiberikan, jumlahHari, alasan, waktuMulai, waktuBerakhir)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$akun->idPengguna(), $admin->idPengguna(), $jenis->value, $poin, $hari, $alasan, $mulai, $akhir]);
        if ($jenis === JenisSanksi::NonaktifPermanen) {
            Database::jalankan("UPDATE pengguna SET statusAkun = 'Nonaktif', suspendSampai = NULL WHERE idPengguna = ?",
                [$akun->idPengguna()]);
        } elseif ($jenis === JenisSanksi::Suspend) {
            Database::jalankan("UPDATE pengguna SET statusAkun = 'Suspend',
                    suspendSampai = GREATEST(COALESCE(suspendSampai, ?), ?)
                WHERE idPengguna = ? AND statusAkun <> 'Nonaktif'", [$akhir, $akhir, $akun->idPengguna()]);
        }
        $apa = match ($jenis) {
            JenisSanksi::Peringatan => "Anda menerima peringatan (poin pelanggaran $poin).",
            JenisSanksi::PeringatanAkhir => "Anda menerima peringatan akhir (poin pelanggaran $poin).",
            JenisSanksi::Suspend => 'Akun Anda disuspend sampai ' . tanggalJam($akhir) . '.',
            JenisSanksi::NonaktifPermanen => 'Akun Anda dinonaktifkan permanen.',
        };
        Notifikasi::kirim($akun->idPengguna(), JenisNotifikasi::Sanksi, "$apa Alasan: $alasan");
        return new self($akun, $jenis, $hari, $alasan, $akhir);
    }

    public function berlaku(): bool
    {
        return match ($this->jenis) {
            JenisSanksi::NonaktifPermanen => true,
            JenisSanksi::Suspend => $this->waktuBerakhir > sekarang(),
            default => false,
        };
    }

    /** FR-33: email hanya untuk suspend dan nonaktif. */
    public function kirimPemberitahuan(): void
    {
        if ($this->jenis !== JenisSanksi::Suspend && $this->jenis !== JenisSanksi::NonaktifPermanen) {
            return;
        }
        $ket = $this->jenis === JenisSanksi::Suspend
            ? 'disuspend sampai ' . tanggalJam($this->waktuBerakhir)
            : 'dinonaktifkan permanen';
        Surel::kirim($this->akun->email(), 'Pemberitahuan sanksi akun MenfessHub',
            "Halo {$this->akun->namaLengkap()},\n\nAkun Anda $ket.\nAlasan: {$this->alasan}");
    }

    public function ringkasan(): string
    {
        return match ($this->jenis) {
            JenisSanksi::Peringatan => 'Peringatan dicatat.',
            JenisSanksi::PeringatanAkhir => 'Peringatan akhir dicatat.',
            JenisSanksi::Suspend => "Akun disuspend {$this->jumlahHari} hari. " . self::keteranganEmail(),
            JenisSanksi::NonaktifPermanen => 'Akun dinonaktifkan permanen. ' . self::keteranganEmail(),
        };
    }

    private static function keteranganEmail(): string
    {
        return Surel::adaGagal() ? 'Email pemberitahuan gagal dikirim, periksa pengaturan SMTP.' : 'Email pemberitahuan dikirim.';
    }

    /** Alasan sanksi aktif terbaru, untuk pesan pada halaman Masuk. */
    public static function alasanTerbaru(int $idAkun): ?string
    {
        $a = Database::nilai("SELECT alasan FROM sanksi WHERE idAkun = ? AND dipulihkan = 0
            AND jenis IN ('Suspend','NonaktifPermanen') ORDER BY idSanksi DESC LIMIT 1", [$idAkun]);
        return $a === false ? null : $a;
    }
}
