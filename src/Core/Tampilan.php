<?php
declare(strict_types=1);

final class Tampilan
{
    public static function tampil(string $nama, array $data = [], string $tata = 'app'): void
    {
        $data['aku'] = $data['aku'] ?? Auth::pengguna();
        $isi = self::render($nama, $data);
        echo self::render("tata-$tata", $data + ['isi' => $isi]);
    }

    public static function render(string $__berkas, array $__data = []): string
    {
        // Nama variabel internal diberi awalan agar tidak bertabrakan dengan data tampilan (mis. $nama).
        extract($__data, EXTR_SKIP);
        ob_start();
        require AKAR . "/src/views/$__berkas.php";
        return (string) ob_get_clean();
    }

    public static function ikon(string $n): string
    {
        $d = [
            'beranda' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
            'komentar' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'profil' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 7 0 0 1 16 0"/>',
            'perisai' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/>',
            'senyum' => '<circle cx="12" cy="12" r="9"/><path d="M8 14.5a5 5 0 0 0 8 0M9 9.5v.5M15 9.5v.5"/>',
            'balas' => '<path d="M9 8 4 13l5 5M4 13h10a6 6 0 0 0 6-6V5"/>',
            'lonceng' => '<path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 21h4"/>',
            'tambah' => '<path d="M12 5v14M5 12h14"/>',
            'bendera' => '<path d="M5 21V4M5 4h13l-2 4 2 4H5"/>',
            'mata' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'kembali' => '<path d="m15 5-7 7 7 7"/>',
            'lanjut' => '<path d="m9 5 7 7-7 7"/>',
            'tutup' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'kamera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
            'keluar' => '<path d="M10 4H4v16h6M16 8l4 4-4 4M20 12H9"/>',
            'centang' => '<path d="m4 12 5 5L20 6"/>',
            'awas' => '<path d="M12 4 2 20h20zM12 10v4M12 17v.5"/>',
            'berkas' => '<path d="M6 3h8l4 4v14H6zM14 3v4h4"/>',
            'unggah' => '<path d="M12 15V4M8 8l4-4 4 4M4 15v5h16v-5"/>',
            'pensil' => '<path d="M4 20l4-1L19 8l-3-3L5 16z"/>',
            'hapus' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        ][$n] ?? '';
        return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
    }

    /** Avatar. $orang null berarti anonim: avatar polos tanpa data apa pun. */
    public static function avatar(?array $orang, string $kelas = ''): string
    {
        if ($orang === null) {
            return '<span class="avatar anon ' . $kelas . '">' . self::ikon('profil') . '</span>';
        }
        if ($orang['foto']) {
            return '<img class="avatar ' . $kelas . '" alt="" src="/media/profil/' . (int) $orang['id'] . '?v=' . e(substr($orang['foto'], 0, 8)) . '">';
        }
        return '<span class="avatar warna' . ((int) $orang['id'] % 4) . ' ' . $kelas . '">'
            . e(mb_strtoupper(mb_substr($orang['nama'], 0, 1))) . '</span>';
    }

    public static function orang(Pengguna $p): array
    {
        return ['id' => $p->idPengguna(), 'nama' => $p->namaLengkap(), 'foto' => $p->fotoProfil()];
    }
}
