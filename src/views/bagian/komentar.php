<?php /** @var Komentar $k */
$kp = $k->pembuatPublik(); $kid = $k->idKomentar(); $id = $p->idPostingan(); $admin = $aku->adalahAdmin(); $balasanIni = $k->idInduk() !== null; ?>
<?php if ($k->milik($aku) && $editKomentar === $kid): ?>
  <form method="post" action="/komentar/<?= $kid ?>/edit" class="bantalan komentar-edit <?= $balasanIni ? 'balasan' : '' ?>" id="k<?= $kid ?>">
    <?= Csrf::bidang() ?>
    <label class="bidang <?= isset($editKomentarGalat) ? 'salah' : '' ?>">Edit komentar
      <textarea name="isi" rows="3" maxlength="500" required><?= e($editKomentarLama ?? $k->isi()) ?></textarea>
      <?php if (isset($editKomentarGalat['isi'])): ?><em><?= e($editKomentarGalat['isi']) ?></em><?php endif ?>
    </label>
    <div class="aksi kanan-rata"><a class="tombol garis kecil" href="/postingan/<?= $id ?>">Batal</a><button class="tombol utama kecil">Simpan</button></div>
  </form>
<?php else: ?>
  <article class="pos komentar <?= $balasanIni ? 'balasan' : '' ?>" id="k<?= $kid ?>">
    <?= Tampilan::avatar($kp, 'kecil') ?>
    <div class="pos-isi">
      <div class="pos-kepala">
        <?php if ($kp): ?><a class="nama" href="/profil/<?= $kp['id'] ?>"><?= e($k->namaTampil()) ?></a><?php else: ?><span class="nama"><?= e($k->namaTampil()) ?></span><?php endif ?>
        <?php if ($k->punyaLencanaAdmin()): ?><span class="lencana admin">Admin</span><?php endif ?>
        <span class="redup">· <?= e(waktuLalu($k->waktuDibuat())) ?><?= $k->diedit() ? ' · diedit' : '' ?></span>
        <?php if ($k->milik($aku)): ?><span class="lencana milik">Komentar saya</span><?php endif ?>
        <span class="pegas"></span>
        <?php if ($admin && $k->anonim()): ?>
          <form method="post" action="/admin/identitas"><?= Csrf::bidang() ?><input type="hidden" name="objekJenis" value="Komentar"><input type="hidden" name="objekId" value="<?= $kid ?>"><button class="tombol garis kecil"><?= Tampilan::ikon('mata') ?>Lihat Pembuat</button></form>
        <?php endif ?>
        <?php if ($k->milik($aku) && !$p->ditakedown()): ?>
          <details class="menu"><summary class="titik" aria-label="Aksi komentar">···</summary><div class="menu-isi">
            <a href="/postingan/<?= $id ?>?edit_komentar=<?= $kid ?>#k<?= $kid ?>"><?= Tampilan::ikon('pensil') ?>Edit Komentar</a>
            <button type="button" class="bahaya" data-buka="dlg-hk<?= $kid ?>"><?= Tampilan::ikon('hapus') ?>Hapus Komentar</button>
          </div></details>
        <?php endif ?>
      </div>
      <p class="teks"><?= e($k->isi()) ?></p>
    </div>
  </article>
  <?php if ($k->milik($aku)) echo Tampilan::render('bagian/konfirmasi', ['id' => "dlg-hk$kid", 'judulDialog' => 'Hapus komentar?',
      'teks' => $jumlahBalasan ? "Komentar beserta $jumlahBalasan balasannya akan dihapus dan tidak dapat dikembalikan." : 'Komentar akan dihapus dan tidak dapat dikembalikan.',
      'aksi' => "/komentar/$kid/hapus", 'label' => 'Hapus', 'gaya' => 'bahaya']); ?>
<?php endif ?>
