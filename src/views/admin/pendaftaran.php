<?php $id = $calon->idPengguna(); ?>
<div class="kepala lengket"><a href="/admin/verifikasi" aria-label="Kembali"><?= Tampilan::ikon('kembali') ?></a><h1>Detail Pendaftaran</h1></div>
<h2 class="judul-bagian">Data pendaftar</h2>
<dl class="data">
  <div><dt>Nama</dt><dd><?= e($calon->namaLengkap()) ?></dd></div>
  <div><dt>NIM</dt><dd><?= e($calon->nim()) ?></dd></div>
  <div><dt>Email</dt><dd><?= e($calon->email()) ?></dd></div>
  <div><dt>Tanggal daftar</dt><dd><?= e(tanggal($calon->tanggalBergabung())) ?></dd></div>
  <div><dt>Status</dt><dd><?= e($calon->statusAkun()->label()) ?></dd></div>
</dl>
<h2 class="judul-bagian">Foto KTM</h2>
<div class="bantalan">
  <?php if ($calon->fotoKtm()): ?><img class="foto ktm" src="/admin/ktm/<?= $id ?>" alt="Foto KTM pendaftar"><?php else: ?><p class="redup">Foto KTM tidak tersedia.</p><?php endif ?>
  <p class="redup">Cocokkan NIM, nama, dan foto pada KTM dengan data pendaftaran.</p>
  <div class="aksi">
    <form method="post" action="/admin/verifikasi/<?= $id ?>"><?= Csrf::bidang() ?><input type="hidden" name="keputusan" value="setuju"><button class="tombol utama"><?= Tampilan::ikon('centang') ?>Setujui</button></form>
    <button type="button" class="tombol bahaya" data-buka="dlg-tolak">Tolak</button>
  </div>
</div>
<dialog id="dlg-tolak" <?= $galat ? 'data-terbuka' : '' ?>>
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => 'Tolak Pendaftaran']) ?>
  <form method="post" action="/admin/verifikasi/<?= $id ?>">
    <?= Csrf::bidang() ?><input type="hidden" name="keputusan" value="tolak">
    <label class="bidang <?= $galat ? 'salah' : '' ?>">Alasan penolakan (wajib)<textarea name="alasan" rows="3" maxlength="500" required placeholder="Contoh: foto KTM tidak terbaca"></textarea>
      <?php if (isset($galat['alasan'])): ?><em><?= e($galat['alasan']) ?></em><?php endif ?></label>
    <p class="redup">Alasan dikirim ke email pendaftar dan foto KTM dihapus permanen.</p>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button><button class="tombol bahaya">Tolak Pendaftaran</button></div>
  </form>
</dialog>
