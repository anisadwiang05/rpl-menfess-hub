<?php
declare(strict_types=1);

final class NotifikasiController
{
    public static function daftar(): void
    {
        $aku = Auth::wajib();
        Tampilan::tampil('notifikasi/daftar', ['judul' => 'Notifikasi', 'menu' => 'notifikasi', 'aku' => $aku,
            'daftar' => $aku->lihatNotifikasi(), 'belum' => Notifikasi::jumlahBelumDibaca($aku->idPengguna()),
            'tidakTersedia' => isset($_GET['tidak_tersedia'])]);
    }

    /** Menandai dibaca lalu membuka postingan terkait bila masih tersedia. */
    public static function buka(int $id): void
    {
        $n = Notifikasi::cari($id) ?? throw new GalatHttp(404, 'Notifikasi tidak ditemukan.');
        Auth::wajib()->bacaNotifikasi($n);
        alihkan($n->tautan() ?? ($n->terkaitPostingan() ? '/notifikasi?tidak_tersedia=1' : '/notifikasi'));
    }

    public static function bacaSemua(): void
    {
        Auth::wajib()->tandaiSemuaDibaca();
        alihkan('/notifikasi');
    }
}
