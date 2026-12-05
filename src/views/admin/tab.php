<div class="lengket">
  <div class="kepala"><h1>Panel Admin</h1></div>
  <nav class="tab">
    <?php foreach (['ringkasan' => ['/admin', 'Ringkasan'], 'verifikasi' => ['/admin/verifikasi', 'Verifikasi Akun'], 'laporan' => ['/admin/laporan', 'Laporan Masuk'], 'akun' => ['/admin/akun', 'Akun Bersanksi']] as $kunci => [$url, $label]): ?>
      <a href="<?= $url ?>" <?= $tab === $kunci ? 'class="aktif"' : '' ?>><span><?= $label ?></span></a>
    <?php endforeach ?>
  </nav>
</div>
