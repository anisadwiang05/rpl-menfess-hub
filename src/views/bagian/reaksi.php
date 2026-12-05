<?php /** @var Postingan $p */
$r = Reaksi::ringkasan($p->idPostingan(), $aku->idPengguna()); $terkunci = $p->ditakedown(); ?>
<form method="post" action="/postingan/<?= $p->idPostingan() ?>/reaksi" class="reaksi" data-reaksi>
  <?= Csrf::bidang() ?>
  <?php foreach (JenisReaksi::cases() as $j): if (empty($r['jumlah'][$j->value])) continue; $saya = $r['milikSaya'] === $j->value; ?>
    <button name="jenis" value="<?= $j->value ?>" class="keping" aria-pressed="<?= $saya ? 'true' : 'false' ?>" aria-label="<?= $j->label() ?>, <?= $r['jumlah'][$j->value] ?> reaksi" title="<?= $j->label() ?>" <?= $terkunci ? 'disabled' : '' ?>><span aria-hidden="true"><?= $j->emoji() ?></span><b><?= $r['jumlah'][$j->value] ?></b></button>
  <?php endforeach ?>
  <?php if (!$terkunci): ?>
    <details class="pilih-reaksi"><summary aria-label="Beri reaksi" title="Beri reaksi"><?= Tampilan::ikon('senyum') ?></summary><div class="pilihan">
      <?php foreach (JenisReaksi::cases() as $j): ?>
        <button name="jenis" value="<?= $j->value ?>" aria-label="<?= $j->label() ?>" title="<?= $j->label() ?>" class="opsi<?= $r['milikSaya'] === $j->value ? ' dipilih' : '' ?>"><?= $j->emoji() ?></button>
      <?php endforeach ?>
    </div></details>
  <?php endif ?>
</form>
