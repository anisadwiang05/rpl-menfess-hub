<?php
declare(strict_types=1);

/** Notifikasi dalam aplikasi. Setiap notifikasi hanya dapat dilihat dan diubah oleh penerimanya. */
final class Notifikasi
{
    public const BATAS_TAMPIL = 50;

    private const PILIH = 'SELECT n.*, k.isi AS _isiKomentar, k.anonim AS _anonim, k.ditakedown AS _komentarDitakedown,
            u.namaLengkap AS _nama, ki.idPenulis AS _penulisInduk, p.teks AS _teks, p.ditakedown AS _ditakedown,
            p.idPembuat AS _pemilikPos, pn.peran AS _peranPenerima
        FROM notifikasi n
        JOIN pengguna pn ON pn.idPengguna = n.idPenerima
        LEFT JOIN komentar k ON k.idKomentar = n.idKomentar
        LEFT JOIN komentar ki ON ki.idKomentar = k.idInduk
        LEFT JOIN pengguna u ON u.idPengguna = k.idPenulis
        LEFT JOIN postingan p ON p.idPostingan = n.idPostingan';

    private function __construct(private array $b)
    {
    }

    /** Dipanggil sistem saat peristiwa terjadi. Untuk KomentarBaru, $pesan berisi tindakannya saja; kalimat lengkap disusun pesan(). */
    public static function buat(JenisNotifikasi $jenis, int $idPenerima, ?string $pesan, ?int $idPostingan = null, ?int $idKomentar = null): self
    {
        Database::jalankan('INSERT INTO notifikasi (idPenerima, jenis, pesan, idPostingan, idKomentar, waktuDibuat)
            VALUES (?, ?, ?, ?, ?, ?)',
            [$idPenerima, $jenis->value, $pesan === null ? null : mb_substr($pesan, 0, 800), $idPostingan, $idKomentar, sekarang()]);
        return self::cari(Database::idTerakhir());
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
        if ($this->b['_komentarDitakedown']) {
            return Komentar::TANDA_TAKEDOWN;
        }
        $nama = $this->b['_anonim'] ? 'Anonim' : $this->b['_nama'];
        // Untuk jenis ini kolom pesan hanya menyimpan jenis tindakannya; nama selalu mengikuti anonimitas komentar.
        $aksi = $this->b['pesan'] ?? ((int) $this->b['_penulisInduk'] === $this->idPenerima() ? 'membalas komentar Anda' : 'mengomentari postingan Anda');
        return "$nama $aksi: \u{201C}" . self::cuplikan((string) $this->b['_isiKomentar']) . "\u{201D}";
    }

    /** True bila notifikasi ini merujuk ke sebuah postingan (juga bila postingannya kini tidak tersedia). */
    public function terkaitPostingan(): bool
    {
        return !in_array($this->jenis(), [JenisNotifikasi::HasilVerifikasi, JenisNotifikasi::Sanksi], true);
    }

    /** Postingan yang dapat dibuka dari notifikasi, atau null bila tidak tersedia lagi. */
    public function tautan(): ?string
    {
        $tertutup = $this->b['_ditakedown'] && (int) $this->b['_pemilikPos'] !== $this->idPenerima() && $this->b['_peranPenerima'] !== 'Admin';
        if ($this->b['idPostingan'] === null || $tertutup) {
            return null;
        }
        $k = $this->b['idKomentar'] === null ? null : (int) $this->b['idKomentar'];
        return '/postingan/' . (int) $this->b['idPostingan'] . ($k ? "?lihat=$k#k$k" : '');
    }

    public function idNotifikasi(): int { return (int) $this->b['idNotifikasi']; }
    public function idPenerima(): int { return (int) $this->b['idPenerima']; }
    public function jenis(): JenisNotifikasi { return JenisNotifikasi::from($this->b['jenis']); }
    public function waktuDibuat(): string { return $this->b['waktuDibuat']; }
    public function sudahDibaca(): bool { return (bool) $this->b['sudahDibaca']; }
}
