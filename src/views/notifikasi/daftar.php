<div class="kepala lengket"><h1>Notifikasi</h1><span class="pegas"></span>
  <?php if ($belum): ?><form method="post" action="/notifikasi/baca-semua"><?= Csrf::bidang() ?><button class="tombol garis kecil"><?= Tampilan::ikon('centang') ?>Tandai semua dibaca</button></form><?php endif ?>
</div>
<?php if (!$daftar) echo Tampilan::render('bagian/kosong', ['ikon' => 'lonceng', 'judulKosong' => 'Belum ada notifikasi', 'teks' => 'Komentar pada postingan Anda dan keputusan Admin akan muncul di sini.']); ?>
<?php foreach ($daftar as $n): $ikon = ['KomentarBaru' => 'komentar', 'HasilVerifikasi' => 'centang', 'Sanksi' => 'awas', 'Takedown' => 'hapus', 'KeputusanLaporan' => 'bendera'][$n->jenis()->value]; ?>
  <form method="post" action="/notifikasi/<?= $n->idNotifikasi() ?>/buka" class="notif-form"><?= Csrf::bidang() ?>
    <button class="notif <?= $n->sudahDibaca() ? '' : 'baru' ?>">
      <?php if ($n->jenis() === JenisNotifikasi::KomentarBaru): ?><?= Tampilan::avatar($n->pelakuPublik()) ?>
      <?php else: ?><span class="avatar sistem"><?= Tampilan::ikon($ikon) ?></span><?php endif ?>
      <span class="isi-baris">
        <span class="redup kecil-teks"><?= e($n->jenis()->label()) ?> · <?= e(waktuLalu($n->waktuDibuat())) ?></span>
        <span class="notif-pesan"><?= e($n->pesan()) ?></span>
      </span>
      <?php if (!$n->sudahDibaca()): ?><span class="titik-baru" role="img" aria-label="Belum dibaca"></span><?php endif ?>
    </button>
  </form>
<?php endforeach ?>
