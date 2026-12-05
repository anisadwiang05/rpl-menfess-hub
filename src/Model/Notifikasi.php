<?php
declare(strict_types=1);

/** Notifikasi dalam aplikasi. Setiap notifikasi hanya dapat dilihat dan diubah oleh penerimanya. */
final class Notifikasi
{
    public const BATAS_TAMPIL = 50;

    private const PILIH = 'SELECT n.*, k.isi AS _isiKomentar, k.anonim AS _anonim, k.idPenulis AS _idPenulis,
            u.namaLengkap AS _nama, u.fotoProfil AS _foto, ki.idPenulis AS _penulisInduk, p.teks AS _teks, p.ditakedown AS _ditakedown
        FROM notifikasi n
        LEFT JOIN komentar k ON k.idKomentar = n.idKomentar
        LEFT JOIN komentar ki ON ki.idKomentar = k.idInduk
        LEFT JOIN pengguna u ON u.idPengguna = k.idPenulis
        LEFT JOIN postingan p ON p.idPostingan = n.idPostingan';

    private function __construct(private array $b)
    {
    }

    public static function kirim(int $idPenerima, JenisNotifikasi $jenis, ?string $pesan, ?int $idPostingan = null, ?int $idKomentar = null): void
    {
        Database::jalankan('INSERT INTO notifikasi (idPenerima, jenis, pesan, idPostingan, idKomentar, waktuDibuat)
            VALUES (?, ?, ?, ?, ?, ?)',
            [$idPenerima, $jenis->value, $pesan === null ? null : mb_substr($pesan, 0, 800), $idPostingan, $idKomentar, sekarang()]);
    }

    /** @return self[] */
    public static function milik(int $idPenerima): array
    {
        return array_map(static fn (array $b) => new self($b), Database::semua(
            self::PILIH . ' WHERE n.idPenerima = ? ORDER BY n.idNotifikasi DESC LIMIT ' . self::BATAS_TAMPIL, [$idPenerima]));
    }

    public static function cari(int $id): ?self
    {
        $b = Database::satu(self::PILIH . ' WHERE n.idNotifikasi = ?', [$id]);
        return $b ? new self($b) : null;
    }

    public static function jumlahBelumDibaca(int $idPenerima): int
    {
        return (int) Database::nilai('SELECT COUNT(*) FROM notifikasi WHERE idPenerima = ? AND sudahDibaca = 0', [$idPenerima]);
    }

    public static function tandaiSemua(int $idPenerima): void
    {
        Database::jalankan('UPDATE notifikasi SET sudahDibaca = 1 WHERE idPenerima = ? AND sudahDibaca = 0', [$idPenerima]);
    }

    public function tandaiDibaca(): void
    {
        Database::jalankan('UPDATE notifikasi SET sudahDibaca = 1 WHERE idNotifikasi = ?', [$this->idNotifikasi()]);
        $this->b['sudahDibaca'] = 1;
    }

    /** Potongan singkat isi postingan untuk ditampilkan dalam notifikasi. */
    public static function cuplikan(string $teks): string
    {
        return mb_strimwidth(preg_replace('/\s+/u', ' ', $teks), 0, 70, '...');
    }

    /** Nama penulis komentar anonim tidak pernah dipakai, juga bila penerimanya Admin. */
    public function pesan(): string
    {
        if ($this->jenis() !== JenisNotifikasi::KomentarBaru) {
            return (string) $this->b['pesan'];
        }
        $nama = $this->b['_anonim'] ? 'Anonim' : $this->b['_nama'];
        $aksi = (int) $this->b['_penulisInduk'] === $this->idPenerima() ? 'membalas komentar Anda' : 'mengomentari postingan Anda';
        return "$nama $aksi: \u{201C}" . self::cuplikan((string) $this->b['_isiKomentar']) . "\u{201D}";
    }

    /** Data avatar pelaku; null berarti anonim atau notifikasi dari sistem. */
    public function pelakuPublik(): ?array
    {
        if ($this->jenis() !== JenisNotifikasi::KomentarBaru || $this->b['_anonim']) {
            return null;
        }
        return ['id' => (int) $this->b['_idPenulis'], 'nama' => $this->b['_nama'], 'foto' => $this->b['_foto']];
    }

    /** Postingan yang dapat dibuka dari notifikasi, atau null bila tidak tersedia lagi. */
    public function tautan(): ?string
    {
        return $this->b['idPostingan'] !== null && !$this->b['_ditakedown'] ? '/postingan/' . (int) $this->b['idPostingan'] : null;
    }

    public function idNotifikasi(): int { return (int) $this->b['idNotifikasi']; }
    public function idPenerima(): int { return (int) $this->b['idPenerima']; }
    public function jenis(): JenisNotifikasi { return JenisNotifikasi::from($this->b['jenis']); }
    public function waktuDibuat(): string { return $this->b['waktuDibuat']; }
    public function sudahDibaca(): bool { return (bool) $this->b['sudahDibaca']; }
}
