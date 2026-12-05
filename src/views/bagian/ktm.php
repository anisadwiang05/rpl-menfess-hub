<div class="bidang <?= isset($galat['fotoKtm']) ? 'salah' : '' ?>">Foto KTM
  <label class="zona tinggi"><?= Tampilan::ikon('unggah') ?><b data-nama-berkas>Unggah foto KTM</b><small>JPG atau PNG, maksimal 2 MB</small>
    <input type="file" name="fotoKtm" accept="image/jpeg,image/png" required data-berkas></label>
  <?php if (isset($galat['fotoKtm'])): ?><em><?= e($galat['fotoKtm']) ?></em><?php endif ?>
</div>
