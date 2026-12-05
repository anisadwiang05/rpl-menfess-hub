<div class="lengket">
  <div class="kepala"><h1>Beranda</h1></div>
  <nav class="tab" aria-label="Filter kategori">
    <a href="/" <?= !$kategori ? 'class="aktif"' : '' ?>><span>Semua</span></a>
    <?php foreach (Kategori::cases() as $k): ?>
      <a href="/?kategori=<?= $k->value ?>" <?= $kategori === $k ? 'class="aktif"' : '' ?>><span><?= e($k->label()) ?></span></a>
    <?php endforeach ?>
  </nav>
</div>
<?php if ($gagal): ?>
  <div class="bantalan"><?= Tampilan::render('bagian/pesan', ['pesan' => ['galat', 'Gagal memuat postingan', 'Periksa koneksi Anda lalu coba lagi.']]) ?><a class="tombol garis" href="">Muat ulang</a></div>
<?php elseif (!$daftar): ?>
  <?= Tampilan::render('bagian/kosong', ['ikon' => 'komentar', 'judulKosong' => 'Belum ada postingan', 'teks' => $kategori ? 'Belum ada postingan pada kategori ini. Jadilah yang pertama memposting.' : 'Feed masih kosong. Jadilah yang pertama memposting.']) ?>
<?php else: ?>
  <div id="feed"><?= Tampilan::render('feed/daftar', ['daftar' => $daftar, 'lanjut' => $lanjut, 'aku' => $aku]) ?></div>
<?php endif ?>
