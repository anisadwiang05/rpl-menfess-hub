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

<?php foreach (Komentar::berutas($komentar) as [$induk, $balasan]):
    $data = ['p' => $p, 'aku' => $aku, 'editKomentar' => $editKomentar,
        'editKomentarGalat' => $editKomentarGalat ?? null, 'editKomentarLama' => $editKomentarLama ?? null]; ?>
  <div class="utas">
    <?= Tampilan::render('bagian/komentar', $data + ['k' => $induk, 'jumlahBalasan' => count($balasan)]) ?>
    <?php foreach ($balasan as $b): ?><?= Tampilan::render('bagian/komentar', $data + ['k' => $b, 'jumlahBalasan' => 0]) ?><?php endforeach ?>
    <?php if (!$p->ditakedown()): $kid = $induk->idKomentar(); $gagal = ($balasKe ?? 0) === $kid; ?>
      <details class="balas" <?= $gagal ? 'open' : '' ?>>
        <summary><?= Tampilan::ikon('balas') ?>Balas</summary>
        <form method="post" action="/postingan/<?= $id ?>/komentar" class="tulis">
          <?= Csrf::bidang() ?>
          <input type="hidden" name="idInduk" value="<?= $kid ?>">
          <?= Tampilan::avatar(Tampilan::orang($aku), 'kecil') ?>
          <textarea name="isi" rows="1" maxlength="500" required placeholder="Tulis balasan..." aria-label="Tulis balasan"><?= e($gagal ? $balasLama['isi'] : '') ?></textarea>
          <label class="anonim-kecil"><input type="checkbox" class="sakelar" name="anonim" <?= $gagal && $balasLama['anonim'] ? 'checked' : '' ?>> Anonim</label>
          <button class="tombol utama kecil">Balas</button>
          <?php if ($gagal && isset($balasGalat['isi'])): ?><em><?= e($balasGalat['isi']) ?></em><?php endif ?>
        </form>
      </details>
    <?php endif ?>
  </div>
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
