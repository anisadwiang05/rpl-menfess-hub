<div class="pesan <?= e($pesan[0]) ?>" role="alert">
  <?= Tampilan::ikon(['sukses' => 'centang', 'info' => 'berkas'][$pesan[0]] ?? 'awas') ?>
  <div><b><?= e($pesan[1]) ?></b><?php if ($pesan[2] !== ''): ?><p><?= e($pesan[2]) ?></p><?php endif ?></div>
</div>
