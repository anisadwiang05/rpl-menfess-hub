<?php $id = $p->idPostingan(); $milik = $p->milik($aku); $admin = $aku->adalahAdmin(); ?>
<div class="kepala lengket"><a href="/" aria-label="Kembali" data-kembali><?= Tampilan::ikon('kembali') ?></a><h1>Postingan</h1></div>
<?php if ($p->ditakedown()): ?><div class="bantalan"><?= Tampilan::render('bagian/pesan', ['pesan' => ['awas', 'Postingan sudah di-takedown', 'Hanya Admin yang dapat membukanya.']]) ?></div><?php endif ?>
<?= Tampilan::render('bagian/postingan', ['p' => $p, 'aku' => $aku, 'detail' => true]) ?>

<?php if ($admin && (!$p->ditakedown() || $p->anonim())): ?>
<section class="tindakan">
  <h2>Tindakan Admin <span class="lencana tunggu">Admin</span></h2>
  <div class="aksi">
    <?php if ($p->anonim()): ?>
      <form method="post" action="/admin/identitas"><?= Csrf::bidang() ?><input type="hidden" name="objekJenis" value="Postingan"><input type="hidden" name="objekId" value="<?= $id ?>"><button class="tombol garis"><?= Tampilan::ikon('mata') ?>Lihat Pembuat</button></form>
    <?php endif ?>
    <?php if (!$p->ditakedown()): ?><button type="button" class="tombol bahaya" data-buka="dlg-takedown">Takedown</button><?php endif ?>
  </div>
</section>
<?php endif ?>

<?php if (!$p->ditakedown()): ?>
<form method="post" action="/postingan/<?= $id ?>/komentar" class="tulis">
  <?= Csrf::bidang() ?>
  <?= Tampilan::avatar(Tampilan::orang($aku), 'kecil') ?>
  <textarea name="isi" rows="1" maxlength="500" required placeholder="Tulis komentar..." aria-label="Tulis komentar"><?= e($komentarLama['isi'] ?? '') ?></textarea>
  <label class="anonim-kecil"><input type="checkbox" class="sakelar" name="anonim" <?= !empty($komentarLama['anonim']) ? 'checked' : '' ?>> Anonim</label>
  <button class="tombol utama kecil">Kirim</button>
  <?php if (isset($komentarGalat['isi'])): ?><em><?= e($komentarGalat['isi']) ?></em><?php endif ?>
</form>
<?php endif ?>

<?php foreach ($komentar as $k): $kp = $k->pembuatPublik(); $kid = $k->idKomentar(); ?>
  <?php if ($k->milik($aku) && $editKomentar === $kid): ?>
    <form method="post" action="/komentar/<?= $kid ?>/edit" class="bantalan komentar-edit" id="k<?= $kid ?>">
      <?= Csrf::bidang() ?>
      <label class="bidang <?= isset($editKomentarGalat) ? 'salah' : '' ?>">Edit komentar
        <textarea name="isi" rows="3" maxlength="500" required><?= e($editKomentarLama ?? $k->isi()) ?></textarea>
        <?php if (isset($editKomentarGalat['isi'])): ?><em><?= e($editKomentarGalat['isi']) ?></em><?php endif ?>
      </label>
      <div class="aksi kanan-rata"><a class="tombol garis kecil" href="/postingan/<?= $id ?>">Batal</a><button class="tombol utama kecil">Simpan</button></div>
    </form>
  <?php else: ?>
    <article class="pos komentar" id="k<?= $kid ?>">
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
    <?php if ($k->milik($aku)) echo Tampilan::render('bagian/konfirmasi', ['id' => "dlg-hk$kid", 'judulDialog' => 'Hapus komentar?', 'teks' => 'Komentar akan dihapus dan tidak dapat dikembalikan.', 'aksi' => "/komentar/$kid/hapus", 'label' => 'Hapus', 'gaya' => 'bahaya']); ?>
  <?php endif ?>
<?php endforeach ?>

<?php if ($milik && !$p->ditakedown()): ?>
  <?= Tampilan::render('bagian/form-postingan', ['id' => 'dlg-edit', 'aksi' => "/postingan/$id/edit", 'judulDialog' => 'Edit Postingan', 'galat' => $editGalat ?? [], 'lama' => $editLama ?? [], 'p' => $p]) ?>
  <?= Tampilan::render('bagian/konfirmasi', ['id' => 'dlg-hapus', 'judulDialog' => 'Hapus postingan?', 'teks' => 'Postingan beserta komentarnya akan dihapus dan tidak dapat dikembalikan.', 'aksi' => "/postingan/$id/hapus", 'label' => 'Hapus', 'gaya' => 'bahaya']) ?>
<?php endif ?>

<?php if (!$milik && !$admin): ?>
<dialog id="dlg-lapor" <?= !empty($laporGalat) ? 'data-terbuka' : '' ?>>
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => 'Laporkan Postingan']) ?>
  <p class="redup">Pilih alasan pelaporan. Postingan tetap tayang sampai admin memutuskan.</p>
  <form method="post" action="/postingan/<?= $id ?>/lapor">
    <?= Csrf::bidang() ?>
    <div class="radio">
      <?php foreach (AlasanLaporan::cases() as $a): ?>
        <label><input type="radio" name="alasan" value="<?= $a->value ?>" required <?= ($laporLama['alasan'] ?? '') === $a->value ? 'checked' : '' ?>> <?= e($a->label()) ?></label>
      <?php endforeach ?>
    </div>
    <?php if (isset($laporGalat['alasan'])): ?><em><?= e($laporGalat['alasan']) ?></em><?php endif ?>
    <label class="bidang">Keterangan (opsional)<textarea name="keterangan" rows="3" maxlength="500" placeholder="Jelaskan masalahnya..."><?= e($laporLama['keterangan'] ?? '') ?></textarea>
      <?php if (isset($laporGalat['keterangan'])): ?><em><?= e($laporGalat['keterangan']) ?></em><?php endif ?></label>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button><button class="tombol bahaya"><?= Tampilan::ikon('bendera') ?>Kirim Laporan</button></div>
  </form>
</dialog>
<?php endif ?>

<?php if ($admin && !$p->ditakedown()) echo Tampilan::render('bagian/konfirmasi', ['id' => 'dlg-takedown', 'judulDialog' => 'Takedown postingan?', 'teks' => 'Postingan akan hilang dari feed dan tidak dapat dibuka pengguna lain. Keputusan dicatat pada log.', 'aksi' => "/admin/postingan/$id/takedown", 'label' => 'Takedown', 'gaya' => 'bahaya']); ?>
