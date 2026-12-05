<label class="bidang <?= isset($galat[$nama]) ? 'salah' : '' ?>"><?= e($label) ?>
  <span class="sandi"><input type="password" name="<?= e($nama) ?>" placeholder="<?= e($isian) ?>" <?= ($wajib ?? true) ? 'required' : '' ?> maxlength="72" autocomplete="<?= e($auto) ?>">
  <button type="button" data-intip aria-label="Tampilkan kata sandi"><?= Tampilan::ikon('mata') ?></button></span>
  <?php if (isset($galat[$nama])): ?><em><?= e($galat[$nama]) ?></em><?php endif ?>
</label>
