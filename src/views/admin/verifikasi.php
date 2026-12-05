<?= Tampilan::render('admin/tab', ['tab' => $tab]) ?>
<?php if (!$daftar) { echo Tampilan::render('bagian/kosong', ['ikon' => 'centang', 'judulKosong' => 'Tidak ada akun menunggu', 'teks' => 'Semua pendaftar sudah diperiksa.']); return; } ?>
<h2 class="judul-bagian"><?= count($daftar) ?> akun menunggu verifikasi</h2>
<?php foreach ($daftar as $a): ?>
  <div class="baris"><?= Tampilan::avatar(Tampilan::orang($a)) ?>
    <span class="isi-baris"><b><?= e($a->namaLengkap()) ?></b><small>NIM <?= e($a->nim()) ?> · Daftar <?= e(tanggal($a->tanggalBergabung())) ?></small></span>
    <span class="lencana tunggu">Menunggu verifikasi</span>
    <a class="tombol garis kecil" href="/admin/verifikasi/<?= $a->idPengguna() ?>">Periksa</a></div>
<?php endforeach ?>
