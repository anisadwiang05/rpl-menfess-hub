<?php $admin = $aku->adalahAdmin(); $oid = $orang->idPengguna(); ?>
<div class="kepala lengket"><?php if (!$sendiri): ?><a href="/" aria-label="Kembali" data-kembali><?= Tampilan::ikon('kembali') ?></a><?php endif ?><h1><?= e($orang->namaLengkap()) ?></h1></div>
<div class="sampul"></div>
<section class="profil">
  <div class="profil-atas">
    <?= Tampilan::avatar(Tampilan::orang($orang), 'raksasa') ?>
    <div class="aksi">
      <?php if ($sendiri): ?>
        <?php if ($admin): ?><a class="tombol utama kecil" href="/admin"><?= Tampilan::ikon('perisai') ?>Buka Panel Admin</a><?php endif ?>
        <button type="button" class="tombol garis kecil" data-buka="dlg-foto"><?= Tampilan::ikon('kamera') ?>Ganti Foto Profil</button>
        <button type="button" class="tombol garis kecil" data-buka="dlg-keluar"><?= Tampilan::ikon('keluar') ?>Keluar</button>
      <?php elseif ($admin && !$orang->adalahAdmin()): ?>
        <button type="button" class="tombol utama kecil" data-buka="dlg-poin">Tambah Poin Pelanggaran</button>
        <button type="button" class="tombol garis kecil" data-buka="dlg-sanksi">Sanksi Langsung</button>
      <?php endif ?>
    </div>
  </div>
  <h2><?= e($orang->namaLengkap()) ?> <?php if ($orang->adalahAdmin()): ?><span class="lencana admin">Admin</span><?php endif ?></h2>
  <?php if ($sendiri || $admin): ?><p class="redup">NIM <?= e($orang->nim()) ?></p><?php endif ?>
  <p class="redup">Bergabung <?= e(lamaBergabung($orang->tanggalBergabung())) ?>
    <?php if ($sendiri || $admin): ?> · Poin pelanggaran <span class="lencana <?= $orang->poinPelanggaran() ? 'tunggu' : 'baik' ?>"><?= $orang->poinPelanggaran() ?> poin</span><?php endif ?>
    <?php if ($admin && !$sendiri && $orang->statusAkun() !== StatusAkun::Terverifikasi): ?> <span class="lencana merah"><?= e($orang->statusAkun()->label()) ?></span><?php endif ?>
  </p>
</section>
<div class="tab satu"><a class="aktif"><span>Postingan</span></a></div>
<?php if (!$sendiri): ?><div class="bantalan"><?= Tampilan::render('bagian/pesan', ['pesan' => ['info', 'Postingan anonim tidak ditampilkan', 'Hanya postingan atas nama yang muncul di profil pengguna lain.']]) ?></div><?php endif ?>
<?php if (!$daftar) echo Tampilan::render('bagian/kosong', ['ikon' => 'berkas', 'judulKosong' => 'Belum ada postingan', 'teks' => $sendiri ? 'Postingan yang Anda buat akan muncul di sini.' : 'Belum ada postingan atas nama pengguna ini.']); ?>
<?php foreach ($daftar as $p) echo Tampilan::render('bagian/postingan', ['p' => $p, 'aku' => $aku]); ?>

<?php if ($sendiri): ?>
<dialog id="dlg-foto" class="sempit">
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => 'Ganti Foto Profil']) ?>
  <form method="post" action="/profil/foto" enctype="multipart/form-data">
    <?= Csrf::bidang() ?>
    <label class="zona tinggi"><?= Tampilan::ikon('unggah') ?><b data-nama-berkas>Pilih foto dari komputer</b><small>JPG atau PNG, maksimal 2 MB</small><input type="file" name="foto" accept="image/jpeg,image/png" required data-berkas></label>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button><button class="tombol utama">Simpan Foto</button></div>
  </form>
</dialog>
<?php elseif ($admin && !$orang->adalahAdmin()): ?>
  <?= Tampilan::render('admin/dialog-sanksi', ['orang' => $orang]) ?>
<?php endif ?>
