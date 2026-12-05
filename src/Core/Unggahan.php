<?php
declare(strict_types=1);

/** Validasi dan penyimpanan unggahan gambar (FR-02, FR-14, FR-37, NFR-23). */
final class Unggahan
{
    public const MAKS_BYTE = 2 * 1024 * 1024;
    private const MAKS_PIKSEL = 20_000_000;
    private const TIPE = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    public static function ada(?array $berkas): bool
    {
        return $berkas !== null && ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** Memeriksa isi berkas dengan finfo. Mengembalikan tipe MIME. */
    public static function periksa(?array $berkas, string $kolom = 'foto'): string
    {
        $pesan = 'Foto harus JPG atau PNG, maksimal 2 MB.';
        if (!self::ada($berkas) || !is_string($berkas['tmp_name'] ?? null) || $berkas['error'] !== UPLOAD_ERR_OK
            || !self::berkasUnggahan($berkas['tmp_name'])) {
            throw new GalatValidasi([$kolom => $pesan]);
        }
        $ukuran = filesize($berkas['tmp_name']);
        if ($ukuran === false || $ukuran === 0 || $ukuran > self::MAKS_BYTE) {
            throw new GalatValidasi([$kolom => $pesan]);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($berkas['tmp_name']);
        $dim = @getimagesize($berkas['tmp_name']);
        if (!isset(self::TIPE[$mime]) || !$dim || $dim[0] < 1 || $dim[1] < 1 || $dim[0] * $dim[1] > self::MAKS_PIKSEL) {
            throw new GalatValidasi([$kolom => $pesan]);
        }
        return $mime;
    }

    /** Mengolah ulang gambar dengan GD (membuang metadata dan muatan sisipan) lalu menyimpan dengan nama acak. */
    public static function simpan(array $berkas, string $sub, string $kolom = 'foto'): string
    {
        $mime = self::periksa($berkas, $kolom);
        $gambar = $mime === 'image/png' ? @imagecreatefrompng($berkas['tmp_name']) : @imagecreatefromjpeg($berkas['tmp_name']);
        if (!$gambar) {
            throw new GalatValidasi([$kolom => 'Berkas gambar rusak atau tidak dapat dibaca.']);
        }
        if ($mime === 'image/jpeg') {
            $gambar = self::tegakkan($gambar, $berkas['tmp_name']);
        }
        $nama = bin2hex(random_bytes(16)) . '.' . self::TIPE[$mime];
        $tujuan = Konfigurasi::penyimpanan($sub) . "/$nama";
        if ($mime === 'image/png') {
            imagesavealpha($gambar, true);
            $ok = imagepng($gambar, $tujuan);
        } else {
            $ok = imagejpeg($gambar, $tujuan, 85);
        }
        if (!$ok) {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }
        chmod($tujuan, 0600);
        return $nama;
    }

    private static function tegakkan(GdImage $g, string $asal): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($asal) : false;
        $sudut = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        return $sudut ? imagerotate($g, $sudut, 0) : $g;
    }

    private static function berkasUnggahan(string $jalur): bool
    {
        return is_uploaded_file($jalur);
    }

    public static function jalur(string $sub, string $nama): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $nama)) {
            return null;
        }
        $jalur = Konfigurasi::penyimpanan($sub) . "/$nama";
        return is_file($jalur) ? $jalur : null;
    }

    public static function hapus(string $sub, ?string $nama): void
    {
        if ($nama !== null && ($jalur = self::jalur($sub, $nama)) !== null) {
            unlink($jalur);
        }
    }
}
