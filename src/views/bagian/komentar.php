<?php /** @var Komentar $k */
$kp = $k->pembuatPublik(); $kid = $k->idKomentar(); $id = $p->idPostingan(); $admin = $aku->adalahAdmin(); $balasanIni = $k->idInduk() !== null;
$ditakedown = $k->ditakedown(); $tersembunyi = !$k->terlihatOleh($aku); $milik = $k->milik($aku); $menuAdmin = $admin && !$milik;
$bolehUbah = $milik && !$ditakedown && !$p->ditakedown(); ?>
<?php if ($bolehUbah && $editKomentar === $kid): ?>
  <form method="post" action="/komentar/<?= $kid ?>/edit" class="bantalan komentar-edit <?= $balasanIni ? 'balasan' : '' ?>" id="k<?= $kid ?>">
    <?= Csrf::bidang() ?>
    <label class="bidang <?= isset($editKomentarGalat) ? 'salah' : '' ?>">Edit komentar
      <textarea name="isi" rows="3" maxlength="500" required><?= e($editKomentarLama ?? $k->isi()) ?></textarea>
      <?php if (isset($editKomentarGalat['isi'])): ?><em><?= e($editKomentarGalat['isi']) ?></em><?php endif ?>
    </label>
    <div class="aksi kanan-rata"><a class="tombol garis kecil" href="/postingan/<?= $id ?>">Batal</a><button class="tombol utama kecil">Simpan</button></div>
  </form>
<?php else: ?>
  <article class="pos komentar <?= $balasanIni ? 'balasan' : '' ?> <?= $tersembunyi ? 'tersembunyi' : '' ?>" id="k<?= $kid ?>">
    <?= Tampilan::avatar($tersembunyi ? null : $kp, 'kecil') ?>
    <div class="pos-isi">
      <div class="pos-kepala">
        <?php if (!$tersembunyi): ?>
          <?php if ($kp): ?><a class="nama" href="/profil/<?= $kp['id'] ?>"><?= e($k->namaTampil()) ?></a><?php else: ?><span class="nama"><?= e($k->namaTampil()) ?></span><?php endif ?>
          <?php if ($k->punyaLencanaAdmin()): ?><span class="lencana admin">Admin</span><?php endif ?>
        <?php endif ?>
        <span class="redup"><?= $tersembunyi ? '' : '· ' ?><?= e(waktuLalu($k->waktuDibuat())) ?><?= !$tersembunyi && $k->diedit() ? ' · diedit' : '' ?></span>
        <?php if ($milik): ?><span class="lencana milik">Komentar saya</span><?php endif ?>
        <span class="pegas"></span>
        <?php if ($bolehUbah): ?>
          <details class="menu"><summary class="titik" aria-label="Aksi komentar">···</summary><div class="menu-isi">
            <a href="/postingan/<?= $id ?>?edit_komentar=<?= $kid ?>#k<?= $kid ?>"><?= Tampilan::ikon('pensil') ?>Edit Komentar</a>
            <button type="button" class="bahaya" data-buka="dlg-hk<?= $kid ?>"><?= Tampilan::ikon('hapus') ?>Hapus Komentar</button>
          </div></details>
        <?php elseif ($menuAdmin): ?>
          <details class="menu"><summary class="titik" aria-label="Tindakan admin pada komentar">···</summary><div class="menu-isi">
            <?php if ($k->anonim()): ?>
              <form method="post" action="/admin/identitas"><?= Csrf::bidang() ?><input type="hidden" name="objekJenis" value="Komentar"><input type="hidden" name="objekId" value="<?= $kid ?>"><button><?= Tampilan::ikon('mata') ?>Lihat Pembuat</button></form>
            <?php else: ?>
              <a href="/profil/<?= $k->idPembuat() ?>"><?= Tampilan::ikon('profil') ?>Lihat @<?= e($k->namaTampil()) ?></a>
            <?php endif ?>
            <?php if ($ditakedown): ?>
              <button type="button" data-buka="dlg-pk<?= $kid ?>"><?= Tampilan::ikon('centang') ?>Batalkan Takedown</button>
            <?php else: ?>
              <button type="button" class="bahaya" data-buka="dlg-tk<?= $kid ?>"><?= Tampilan::ikon('hapus') ?>Takedown Komentar</button>
            <?php endif ?>
          </div></details>
        <?php endif ?>
      </div>
      <?php if ($tersembunyi): ?>
        <p class="teks tanda-takedown"><?= e(Komentar::TANDA_TAKEDOWN) ?></p>
      <?php else: $s = $k->sebutan(); ?>
        <?php if ($ditakedown) echo Tampilan::render('bagian/catatan-takedown', ['catatan' => Komentar::CATATAN_TAKEDOWN, 'alasan' => $k->alasanTakedown()]); ?>
        <p class="teks"><?php if ($s && $s['id']): ?><a class="sebut" href="/profil/<?= $s['id'] ?>">@<?= e($s['nama']) ?></a> <?php elseif ($s): ?><span class="sebut">@<?= e($s['nama']) ?></span> <?php endif ?><?= e($k->isi()) ?></p>
      <?php endif ?>
      <?php if (!$ditakedown && !$p->ditakedown()): $gagal = $balasKe === $kid; $tujuan = $k->namaTampil(); ?>
        <details class="balas" <?= $gagal ? 'open' : '' ?>>
          <summary><?= Tampilan::ikon('balas') ?>Balas</summary>
          <form method="post" action="/postingan/<?= $id ?>/komentar" class="tulis">
            <?= Csrf::bidang() ?>
            <input type="hidden" name="idDibalas" value="<?= $kid ?>">
            <?= Tampilan::avatar(Tampilan::orang($aku), 'kecil') ?>
            <textarea name="isi" rows="1" maxlength="500" required placeholder="Balas @<?= e($tujuan) ?>..." aria-label="Tulis balasan untuk <?= e($tujuan) ?>"><?= e($gagal ? $balasLama['isi'] : '') ?></textarea>
            <label class="anonim-kecil"><input type="checkbox" class="sakelar" name="anonim" <?= $gagal && $balasLama['anonim'] ? 'checked' : '' ?>> Anonim</label>
            <button class="tombol utama kecil">Balas</button>
            <?php if ($gagal && isset($balasGalat['isi'])): ?><em><?= e($balasGalat['isi']) ?></em><?php endif ?>
          </form>
        </details>
      <?php endif ?>
    </div>
  </article>
  <?php if ($menuAdmin) echo Tampilan::render('bagian/konfirmasi', $ditakedown
      ? ['id' => "dlg-pk$kid", 'judulDialog' => 'Batalkan takedown?', 'teks' => 'Komentar akan tampil kembali untuk semua pengguna. Tindakan ini dicatat pada log.',
          'aksi' => "/admin/komentar/$kid/pulihkan", 'label' => 'Batalkan Takedown', 'gaya' => 'utama']
      : ['id' => "dlg-tk$kid", 'judulDialog' => 'Takedown komentar?', 'teks' => 'Komentar disembunyikan dari pengguna lain tanpa dihapus. Pembuatnya tetap dapat melihatnya. Balasan lain tetap tampil.',
          'aksi' => "/admin/komentar/$kid/takedown", 'label' => 'Takedown', 'gaya' => 'bahaya', 'mintaAlasan' => true]); ?>
  <?php if ($bolehUbah) echo Tampilan::render('bagian/konfirmasi', ['id' => "dlg-hk$kid", 'judulDialog' => 'Hapus komentar?',
      'teks' => $jumlahBalasan ? "Komentar beserta $jumlahBalasan balasannya akan dihapus dan tidak dapat dikembalikan." : 'Komentar akan dihapus dan tidak dapat dikembalikan.',
      'aksi' => "/komentar/$kid/hapus", 'label' => 'Hapus', 'gaya' => 'bahaya']); ?>
<?php endif ?>
