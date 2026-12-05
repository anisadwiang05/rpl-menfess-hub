<label class="bidang <?= isset($galat[$nama]) ? 'salah' : '' ?>"><?= e($label) ?>
  <input type="<?= e($tipe ?? 'text') ?>" name="<?= e($nama) ?>" value="<?= e($nilai ?? '') ?>" placeholder="<?= e($isian ?? '') ?>" required maxlength="<?= (int) ($maks ?? 100) ?>" <?= isset($angka) ? 'inputmode="numeric"' : '' ?>>
  <?php if (isset($galat[$nama])): ?><em><?= e($galat[$nama]) ?></em><?php endif ?>
</label>
