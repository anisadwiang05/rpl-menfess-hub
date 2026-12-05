<?= Tampilan::render('admin/tab', ['tab' => $tab]) ?>
<?php if (!$daftar) { echo Tampilan::render('bagian/kosong', ['ikon' => 'bendera', 'judulKosong' => 'Tidak ada laporan', 'teks' => 'Belum ada laporan masuk.']); return; } ?>
<h2 class="judul-bagian"><?= count($daftar) ?> postingan dilaporkan, belum ditinjau</h2>
<?php foreach ($daftar as $l): ?>
  <div class="baris"><span class="isi-baris"><b><?= e(mb_strimwidth($l['teks'], 0, 55, '...')) ?></b>
      <small><?php foreach (explode(',', $l['daftarAlasan']) as $a): ?><span class="lencana merah"><?= e($a) ?></span> <?php endforeach ?><?= (int) $l['jumlahPelapor'] ?> pelapor · Pembuat: <?= e($l['anonim'] ? 'Anonim' : $l['namaPembuat']) ?></small></span>
    <span class="lencana tunggu">Belum ditinjau</span>
    <a class="tombol garis kecil" href="/admin/laporan/<?= (int) $l['idPostingan'] ?>">Tinjau</a></div>
<?php endforeach ?>
