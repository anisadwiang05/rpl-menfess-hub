<?php
$teks = $lama['teks'] ?? $p?->teks() ?? '';
$kat = $lama['kategori'] ?? $p?->kategori()?->value ?? '';
$anonim = $p ? $p->anonim() : !empty($lama['anonim']);
?>
<dialog id="<?= e($id) ?>" <?= $galat ? 'data-terbuka' : '' ?>>
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => $judulDialog]) ?>
  <form method="post" action="<?= e($aksi) ?>" enctype="multipart/form-data">
    <?= Csrf::bidang() ?>
    <label class="bidang <?= isset($galat['teks']) ? 'salah' : '' ?>">Isi postingan
      <textarea name="teks" rows="4" maxlength="1000" required placeholder="Tulis postingan Anda..." data-hitung><?= e($teks) ?></textarea>
      <small class="hitung"><span><?= mb_strlen($teks) ?></span> / 1.000 karakter</small>
      <?php if (isset($galat['teks'])): ?><em><?= e($galat['teks']) ?></em><?php endif ?>
    </label>
    <fieldset><legend>Kategori (opsional)</legend>
      <div class="pil">
        <?php foreach (Kategori::cases() as $k): ?>
          <label><input type="checkbox" name="kategori" value="<?= $k->value ?>" data-tunggal <?= $kat === $k->value ? 'checked' : '' ?>><span><?= e($k->label()) ?></span></label>
        <?php endforeach ?>
      </div>
      <?php if (isset($galat['kategori'])): ?><em><?= e($galat['kategori']) ?></em><?php endif ?>
    </fieldset>
    <fieldset class="<?= isset($galat['foto']) ? 'salah' : '' ?>"><legend>Foto (opsional)</legend>
      <label class="zona"><?= Tampilan::ikon('kamera') ?><b data-nama-berkas><?= $p?->foto() ? 'Ganti foto' : 'Tambah satu foto' ?></b>
        <input type="file" name="foto" accept="image/jpeg,image/png" data-berkas></label>
      <small>JPG atau PNG, maksimal 2 MB.</small>
      <?php if (isset($galat['foto'])): ?><em><?= e($galat['foto']) ?></em><?php endif ?>
      <?php if ($p?->foto()): ?><label class="centang"><input type="checkbox" name="hapusFoto" value="1"> Hapus foto saat ini</label><?php endif ?>
    </fieldset>
    <label class="kotak-anonim">
      <span><b>Posting sebagai Anonim</b><small><?= $p ? 'Pilihan anonim tidak dapat diubah setelah postingan dibuat.' : 'Nama dan NIM disembunyikan dari pengguna lain. Pilihan ini tidak dapat diubah setelah diposting.' ?></small></span>
      <input type="checkbox" class="sakelar" <?= $p ? 'disabled' : 'name="anonim"' ?> <?= $anonim ? 'checked' : '' ?>>
    </label>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button>
      <button class="tombol utama"><?= $p ? 'Simpan Perubahan' : 'Kirim' ?></button></div>
  </form>
</dialog>
