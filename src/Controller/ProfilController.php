<?php
declare(strict_types=1);

final class ProfilController
{
    /** UC-23 */
    public static function tampil(?int $id = null, array $extra = []): void
    {
        $aku = Auth::wajib();
        $orang = $id === null || $id === $aku->idPengguna() ? $aku : Pengguna::cari($id);
        if (!$orang || in_array($orang->statusAkun(), [StatusAkun::MenungguVerifikasi, StatusAkun::Ditolak], true)) {
            throw new GalatHttp(404, 'Profil tidak tersedia.');
        }
        $sendiri = $orang->idPengguna() === $aku->idPengguna();
        // FR-36: postingan anonim hanya tampil bagi pemiliknya, juga disembunyikan dari Admin di sini.
        $syarat = 'p.idPembuat = ?' . ($sendiri ? '' : ' AND p.anonim = 0' . ($aku->adalahAdmin() ? '' : ' AND p.ditakedown = 0'));
        Tampilan::tampil('profil/profil', $extra + [
            'judul' => $orang->namaLengkap(), 'menu' => 'profil', 'orang' => $orang->lihatProfil(), 'sendiri' => $sendiri,
            'daftar' => Postingan::daftar($syarat, [$orang->idPengguna()]), 'aku' => $aku,
        ]);
    }

    /** UC-24 */
    public static function gantiFoto(): void
    {
        $aku = Auth::wajib();
        try {
            $aku->gantiFotoProfil($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (GalatValidasi) {
            Sesi::kilas('galat', 'Foto harus JPG atau PNG, maksimal 2 MB. Foto lama tetap dipakai.');
            alihkan('/profil');
        }
        Sesi::kilas('sukses', 'Foto profil diperbarui.');
        alihkan('/profil');
    }
}
