<?= Tampilan::render('admin/tab', ['tab' => $tab]) ?>
<?php if (!$daftar) { echo Tampilan::render('bagian/kosong', ['ikon' => 'perisai', 'judulKosong' => 'Tidak ada akun bersanksi', 'teks' => 'Tidak ada akun yang sedang disanksi.']); return; } ?>
<h2 class="judul-bagian"><?= count($daftar) ?> akun sedang disanksi</h2>
<?php foreach ($daftar as $a): $id = $a->idPengguna(); ?>
  <div class="baris"><?= Tampilan::avatar(Tampilan::orang($a)) ?>
    <span class="isi-baris"><a href="/profil/<?= $id ?>"><b><?= e($a->namaLengkap()) ?></b></a>
      <small><span class="lencana merah"><?= $a->statusAkun() === StatusAkun::Nonaktif ? 'Nonaktif permanen' : 'Suspend sampai ' . e(tanggal($a->suspendSampai())) ?></span> <?= $a->poinPelanggaran() ?> poin</small></span>
    <button type="button" class="tombol garis kecil" data-buka="dlg-pulih<?= $id ?>">Pulihkan Akun</button></div>
  <?= Tampilan::render('bagian/konfirmasi', ['id' => "dlg-pulih$id", 'judulDialog' => 'Pulihkan akun?', 'teks' => "{$a->namaLengkap()} dapat masuk kembali. Keputusan dicatat pada log.", 'aksi' => "/admin/akun/$id/pulihkan", 'label' => 'Pulihkan', 'gaya' => 'utama']) ?>
<?php endforeach ?>
