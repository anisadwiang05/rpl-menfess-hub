<?= Tampilan::render('admin/tab', ['tab' => $tab]) ?>
<?php foreach ([[$menunggu, '/admin/verifikasi', 'Verifikasi Akun', 'Menunggu diperiksa'], [$laporan, '/admin/laporan', 'Laporan Masuk', 'Belum ditinjau'], [$bersanksi, '/admin/akun', 'Akun Bersanksi', 'Sedang disanksi']] as [$n, $url, $j, $s]): ?>
  <a class="angka" href="<?= $url ?>"><strong><?= (int) $n ?></strong><span><b><?= $j ?></b><small><?= $s ?></small></span><?= Tampilan::ikon('lanjut') ?></a>
<?php endforeach ?>
<div class="bantalan"><?= Tampilan::render('bagian/pesan', ['pesan' => ['info', 'Catatan', 'Identitas pembuat anonim hanya dapat dilihat admin untuk penindakan, dan setiap akses dicatat pada log.']]) ?></div>
<h2 class="judul-bagian">Log akses dan keputusan Admin</h2>
<?php if (!$log): ?><p class="bantalan redup">Belum ada catatan.</p><?php endif ?>
<?php foreach ($log as $l): ?>
  <div class="baris-log"><b><?= e(JenisAksi::from($l['jenisAksi'])->label()) ?></b>
    <small><?= e($l['namaAdmin']) ?> · <?= e(tanggalJam($l['waktu'])) ?> · <?= e($l['objekJenis']) ?> #<?= (int) $l['objekId'] ?></small>
    <?php if ($l['keterangan'] && $l['jenisAksi'] !== JenisAksi::HapusKomentar->value): ?><small><?= e($l['keterangan']) ?></small><?php endif ?></div>
<?php endforeach ?>
