<dialog id="<?= e($id) ?>" class="sempit">
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => $judulDialog]) ?>
  <p class="redup"><?= e($teks) ?></p>
  <form method="post" action="<?= e($aksi) ?>" class="tumpuk">
    <?= Csrf::bidang() ?>
    <?php foreach ($bidang ?? [] as $n => $v): ?><input type="hidden" name="<?= e($n) ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <button class="tombol <?= e($gaya) ?> penuh"><?= e($label) ?></button>
    <button type="button" class="tombol garis penuh" data-tutup>Batal</button>
  </form>
</dialog>
