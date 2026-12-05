<div class="kepala lengket"><a href="/postingan/<?= $objek->idPostingan() ?>" aria-label="Kembali" data-kembali><?= Tampilan::ikon('kembali') ?></a><h1>Identitas Pembuat</h1></div>
<div class="bantalan"><?= Tampilan::render('bagian/pesan', ['pesan' => ['awas', 'Khusus penindakan', 'Identitas hanya tampil di Panel Admin. Akses ini dicatat pada log dan tidak dapat diubah.']]) ?></div>
<div class="baris tanpa-garis"><?= Tampilan::avatar(Tampilan::orang($pembuat)) ?><span class="isi-baris"><b class="besar-teks"><?= e($objek->namaTampil($aku)) ?></b><small>NIM <?= e($pembuat->nim()) ?></small></span></div>
<dl class="data">
  <div><dt>Poin pelanggaran</dt><dd><?= $pembuat->poinPelanggaran() ?> poin</dd></div>
  <div><dt>Status akun</dt><dd><?= e($pembuat->statusAkun()->label()) ?></dd></div>
  <div><dt>Objek</dt><dd><?= $objek instanceof Postingan ? 'Postingan' : 'Komentar' ?> (anonim)</dd></div>
</dl>
<div class="bantalan">
  <p class="redup">“<?= e(mb_strimwidth($objek instanceof Postingan ? $objek->teks() : $objek->isi(), 0, 120, '...')) ?>”</p>
  <?php if (!$pembuat->adalahAdmin()): ?>
  <div class="aksi"><button type="button" class="tombol utama" data-buka="dlg-poin">Tambah Poin Pelanggaran</button><button type="button" class="tombol garis" data-buka="dlg-sanksi">Sanksi Langsung</button></div>
  <?php else: ?><p class="redup">Akun Admin tidak dapat dikenai sanksi lewat aplikasi.</p><?php endif ?>
</div>
<?php if (!$pembuat->adalahAdmin()) echo Tampilan::render('admin/dialog-sanksi', ['orang' => $pembuat]); ?>
