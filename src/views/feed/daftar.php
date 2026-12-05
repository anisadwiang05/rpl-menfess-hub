<?php foreach ($daftar as $p) echo Tampilan::render('bagian/postingan', ['p' => $p, 'aku' => $aku]); ?>
<?php if ($lanjut): ?><div class="muat" data-muat="<?= e($lanjut) ?>"><a class="tombol garis" href="<?= e($lanjut) ?>">Muat lagi</a></div><?php endif ?>
