<?php
declare(strict_types=1);

/** Escape semua keluaran HTML (NFR-22). */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

function tanggal(string $waktu): string
{
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function tanggalJam(string $waktu): string
{
    return tanggal($waktu) . ', ' . date('H.i', strtotime($waktu));
}

function waktuLalu(string $waktu): string
{
    $d = time() - strtotime($waktu);
    return match (true) {
        $d < 60 => 'baru saja',
        $d < 3600 => intdiv($d, 60) . ' menit lalu',
        $d < 86400 => intdiv($d, 3600) . ' jam lalu',
        $d < 172800 => 'kemarin',
        $d < 604800 => intdiv($d, 86400) . ' hari lalu',
        default => tanggal($waktu),
    };
}

function lamaBergabung(string $waktu): string
{
    $s = (new DateTimeImmutable($waktu))->diff(new DateTimeImmutable());
    if ($s->y > 0) {
        return $s->y . ' tahun' . ($s->m ? " {$s->m} bulan" : '');
    }
    if ($s->m > 0) {
        return $s->m . ' bulan';
    }
    return max(1, $s->d) . ' hari';
}

/** Merapikan masukan teks (NFR-10): baris baru seragam, karakter kontrol dibuang, spasi tepi dipangkas. */
function bersihkan(mixed $v): string
{
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $v) ?? '';
    return trim($v);
}

function masukan(string $kunci): string
{
    return bersihkan($_POST[$kunci] ?? '');
}

/** Kata sandi tidak dirapikan agar tidak berubah. */
function masukanSandi(string $kunci): string
{
    $v = $_POST[$kunci] ?? '';
    return is_string($v) ? $v : '';
}

function alihkan(string $ke): never
{
    header('Location: ' . $ke, true, 303);
    exit;
}

/** Hanya menerima tujuan lokal agar tidak menjadi pengalihan terbuka. */
function tujuanLokal(mixed $ke, string $cadangan = '/'): string
{
    return is_string($ke) && preg_match('#^/(?![/\\\\])[A-Za-z0-9/_\-?=&.%]*$#', $ke) ? $ke : $cadangan;
}
