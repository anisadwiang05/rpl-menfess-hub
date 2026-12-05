<dialog id="<?= e($id) ?>" class="sempit">
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => $judulDialog]) ?>
  <p class="redup"><?= e($teks) ?></p>
  <form method="post" action="<?= e($aksi) ?>" class="tumpuk">
    <?= Csrf::bidang() ?>
    <?php foreach ($bidang ?? [] as $n => $v): ?><input type="hidden" name="<?= e($n) ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <?php if (!empty($mintaAlasan)): ?>
      <label class="bidang">Alasan takedown
        <textarea name="alasan" rows="3" minlength="5" maxlength="255" required placeholder="Tuliskan alasannya (5 sampai 255 karakter)"></textarea>
        <small>Alasan ditampilkan kepada pembuatnya.</small>
      </label>
    <?php endif ?>
    <button class="tombol <?= e($gaya) ?> penuh"><?= e($label) ?></button>
    <button type="button" class="tombol garis penuh" data-tutup>Batal</button>
  </form>
</dialog>
