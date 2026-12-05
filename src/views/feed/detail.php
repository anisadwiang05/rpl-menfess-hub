<?php $id = $p->idPostingan(); $milik = $p->milik($aku); $admin = $aku->adalahAdmin(); ?>
<div class="kepala lengket"><a href="/" aria-label="Kembali" data-kembali><?= Tampilan::ikon('kembali') ?></a><h1>Postingan</h1></div>
<?= Tampilan::render('bagian/postingan', ['p' => $p, 'aku' => $aku, 'detail' => true]) ?>

<?php if ($admin): ?>
<section class="tindakan">
  <h2>Tindakan Admin <span class="lencana tunggu">Admin</span></h2>
  <div class="aksi">
    <?php if ($p->anonim()): ?>
      <form method="post" action="/admin/identitas"><?= Csrf::bidang() ?><input type="hidden" name="objekJenis" value="Postingan"><input type="hidden" name="objekId" value="<?= $id ?>"><button class="tombol garis"><?= Tampilan::ikon('mata') ?>Lihat Pembuat</button></form>
    <?php endif ?>
    <?php if ($p->ditakedown()): ?>
      <button type="button" class="tombol garis" data-buka="dlg-pulih">Batalkan Takedown</button>
    <?php else: ?><button type="button" class="tombol bahaya" data-buka="dlg-takedown">Takedown</button><?php endif ?>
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

<?php foreach (Komentar::berutas($komentar) as [$utama, $balasan]):
    $data = ['p' => $p, 'aku' => $aku, 'editKomentar' => $editKomentar,
        'editKomentarGalat' => $editKomentarGalat ?? null, 'editKomentarLama' => $editKomentarLama ?? null,
        'balasKe' => $balasKe ?? 0, 'balasGalat' => $balasGalat ?? null, 'balasLama' => $balasLama ?? null]; ?>
  <div class="utas">
    <?= Tampilan::render('bagian/komentar', $data + ['k' => $utama, 'jumlahBalasan' => count($balasan)]) ?>
    <?php $awal = array_slice($balasan, 0, Komentar::BALASAN_TAMPIL); $sisa = array_slice($balasan, Komentar::BALASAN_TAMPIL); ?>
    <?php foreach ($awal as $b): ?><?= Tampilan::render('bagian/komentar', $data + ['k' => $b, 'jumlahBalasan' => 0]) ?><?php endforeach ?>
    <?php if ($sisa):
        // Grup dibuka dari server bila balasan yang dituju, diedit, atau gagal dikirim ada di bagian tersembunyi.
        $dicari = array_filter([$lihat, $editKomentar, $balasKe ?? 0]);
        $terbuka = (bool) array_filter($sisa, static fn (Komentar $b) => in_array($b->idKomentar(), $dicari, true)); ?>
      <details class="lainnya" <?= $terbuka ? 'open' : '' ?>>
        <summary><span class="saat-tutup">Lihat <?= count($sisa) ?> balasan lainnya</span><span class="saat-buka">Sembunyikan</span></summary>
        <?php foreach ($sisa as $b): ?><?= Tampilan::render('bagian/komentar', $data + ['k' => $b, 'jumlahBalasan' => 0]) ?><?php endforeach ?>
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

<?php if ($admin) echo Tampilan::render('bagian/konfirmasi', $p->ditakedown()
    ? ['id' => 'dlg-pulih', 'judulDialog' => 'Batalkan takedown?', 'teks' => 'Postingan akan tampil kembali untuk semua pengguna. Tindakan ini dicatat pada log.',
        'aksi' => "/admin/postingan/$id/pulihkan", 'label' => 'Batalkan Takedown', 'gaya' => 'utama']
    : ['id' => 'dlg-takedown', 'judulDialog' => 'Takedown postingan?', 'teks' => 'Postingan disembunyikan dari pengguna lain tanpa dihapus. Pembuatnya tetap dapat melihatnya. Keputusan dicatat pada log.',
        'aksi' => "/admin/postingan/$id/takedown", 'label' => 'Takedown', 'gaya' => 'bahaya', 'mintaAlasan' => true]); ?>
