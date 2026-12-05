<div class="kepala lengket"><h1>Notifikasi</h1><span class="pegas"></span>
  <?php if ($belum): ?><form method="post" action="/notifikasi/baca-semua"><?= Csrf::bidang() ?><button class="tombol garis kecil">Tandai semua dibaca</button></form><?php endif ?>
</div>
<?php if ($tidakTersedia): ?><p class="spanduk" role="alert">Postingan ini sudah tidak tersedia.</p><?php endif ?>
<?php if (!$daftar) echo Tampilan::render('bagian/kosong', ['ikon' => 'lonceng', 'judulKosong' => 'Belum ada notifikasi', 'teks' => 'Notifikasi tentang komentar, verifikasi, sanksi, dan laporan akan muncul di sini.']); ?>
<?php foreach ($daftar as $n): ?>
  <form method="post" action="/notifikasi/<?= $n->idNotifikasi() ?>/buka" class="notif-form"><?= Csrf::bidang() ?>
    <button class="notif <?= $n->sudahDibaca() ? '' : 'baru' ?>">
      <span class="notif-kepala">
        <?php if (!$n->sudahDibaca()): ?><span class="titik-baru" role="img" aria-label="Belum dibaca"></span><?php endif ?>
        <b><?= e($n->jenis()->label()) ?></b><span class="pegas"></span><span><?= e(waktuLalu($n->waktuDibuat())) ?></span>
      </span>
      <span class="notif-pesan"><?= e($n->pesan()) ?></span>
    </button>
  </form>
<?php endforeach ?>
