<?php
$nav = [['beranda', '/', 'Beranda', 'beranda'], ['notifikasi', '/notifikasi', 'Notifikasi', 'lonceng'], ['komentar', '/komentar-saya', 'Komentar Saya', 'komentar'], ['profil', '/profil', 'Profil', 'profil']];
if ($aku->adalahAdmin()) {
    $nav[] = ['admin', '/admin', 'Panel Admin', 'perisai'];
}
$belumDibaca = Notifikasi::jumlahBelumDibaca($aku->idPengguna());
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'MenfessHub') ?> · MenfessHub</title>
<link rel="icon" href="/assets/ikon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<div class="rangka">
  <header class="sisi">
    <a class="merek" href="/"><img src="/assets/ikon.svg" alt="" width="30" height="30"><span>Menfess<b>Hub</b></span></a>
    <nav aria-label="Menu utama">
      <?php foreach ($nav as [$kunci, $url, $label, $ikon]): ?>
        <a href="<?= $url ?>" <?= ($menu ?? '') === $kunci ? 'class="aktif" aria-current="page"' : '' ?>><?= Tampilan::ikon($ikon) ?><span><?= $label ?></span><?php if ($kunci === 'notifikasi' && $belumDibaca): ?><b class="angka-notif" aria-label="<?= $belumDibaca ?> belum dibaca"><?= $belumDibaca > 99 ? '99+' : $belumDibaca ?></b><?php endif ?></a>
      <?php endforeach ?>
    </nav>
    <button type="button" class="tombol utama besar buat" data-buka="dlg-buat"><?= Tampilan::ikon('tambah') ?><span>Buat Postingan</span></button>
    <details class="saya menu">
      <summary><?= Tampilan::avatar(Tampilan::orang($aku)) ?><span class="ident"><b><?= e($aku->namaLengkap()) ?></b><small><?= e($aku->nim()) ?></small></span><span class="titik">···</span></summary>
      <div class="menu-isi atas">
        <a href="/profil"><?= Tampilan::ikon('profil') ?>Profil</a>
        <button type="button" data-buka="dlg-keluar"><?= Tampilan::ikon('keluar') ?>Keluar</button>
      </div>
    </details>
  </header>
  <main class="kolom"><?= $isi ?></main>
  <div class="kanan"></div>
</div>
<?php if ($k = Sesi::ambilKilas()): ?>
  <div class="toast <?= e($k[0]) ?>" role="status"><?= Tampilan::ikon($k[0] === 'galat' ? 'awas' : 'centang') ?><?= e($k[1]) ?></div>
<?php endif ?>
<?= Tampilan::render('bagian/form-postingan', ['id' => 'dlg-buat', 'aksi' => '/postingan', 'judulDialog' => 'Buat Postingan',
    'galat' => $buatGalat ?? [], 'lama' => $buatLama ?? [], 'p' => null]) ?>
<?= Tampilan::render('bagian/konfirmasi', ['id' => 'dlg-keluar', 'judulDialog' => 'Keluar dari akun?',
    'teks' => 'Anda perlu masuk kembali dengan NIM dan kata sandi.', 'aksi' => '/keluar', 'label' => 'Keluar', 'gaya' => 'utama']) ?>
</body>
</html>
