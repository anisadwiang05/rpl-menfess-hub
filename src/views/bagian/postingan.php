<?php /** @var Postingan $p */
$pembuat = $p->pembuatPublik(); $detail = $detail ?? false; $milik = $p->milik($aku); ?>
<article class="pos <?= $detail ? 'rinci' : '' ?>">
  <?= Tampilan::avatar($pembuat) ?>
  <div class="pos-isi">
    <div class="pos-kepala">
      <?php if ($pembuat): ?><a class="nama" href="/profil/<?= $pembuat['id'] ?>"><?= e($p->namaTampil()) ?></a>
      <?php else: ?><span class="nama"><?= e($p->namaTampil()) ?></span><?php endif ?>
      <?php if ($p->punyaLencanaAdmin()): ?><span class="lencana admin">Admin</span><?php endif ?>
      <span class="redup">· <?= e(waktuLalu($p->waktuDibuat())) ?><?= $p->diedit() ? ' · diedit' : '' ?></span>
      <span class="pegas"></span>
      <?php if ($p->kategori()): ?><span class="lencana kat-<?= $p->kategori()->value ?>"><?= e($p->kategori()->label()) ?></span><?php endif ?>
      <?php if ($detail && $milik && !$p->ditakedown()): ?>
        <details class="menu"><summary class="titik" aria-label="Aksi postingan">···</summary><div class="menu-isi">
          <button type="button" data-buka="dlg-edit"><?= Tampilan::ikon('pensil') ?>Edit Postingan</button>
          <button type="button" class="bahaya" data-buka="dlg-hapus"><?= Tampilan::ikon('hapus') ?>Hapus Postingan</button>
        </div></details>
      <?php endif ?>
    </div>
    <?php if ($p->ditakedown() && $p->terlihatOleh($aku)) echo Tampilan::render('bagian/catatan-takedown', ['catatan' => Postingan::CATATAN_TAKEDOWN, 'alasan' => $p->alasanTakedown()]); ?>
    <?php if ($detail): ?>
      <p class="teks"><?= e($p->teks()) ?></p>
    <?php else: ?>
      <a class="tautan-pos" href="/postingan/<?= $p->idPostingan() ?>"><p class="teks"><?= e(mb_strimwidth($p->teks(), 0, 280, '…')) ?></p></a>
    <?php endif ?>
    <?php if ($p->foto()): ?>
      <?php if (!$detail): ?><a href="/postingan/<?= $p->idPostingan() ?>"><?php endif ?>
      <img class="foto" src="/media/foto/<?= $p->idPostingan() ?>?v=<?= e(substr($p->foto(), 0, 8)) ?>" alt="Foto postingan" loading="lazy">
      <?php if (!$detail): ?></a><?php endif ?>
    <?php endif ?>
    <div class="pos-kaki">
      <a href="/postingan/<?= $p->idPostingan() ?>" aria-label="Komentar"><?= Tampilan::ikon('komentar') ?><?= $p->jumlahKomentar() ?></a>
      <span class="dilihat" role="img" aria-label="Dilihat <?= $p->jumlahDilihat() ?> orang" title="Dilihat <?= $p->jumlahDilihat() ?> orang"><?= Tampilan::ikon('mata') ?><?= $p->jumlahDilihat() ?></span>
      <?= Tampilan::render('bagian/reaksi', ['p' => $p, 'aku' => $aku]) ?>
      <span class="pegas"></span>
      <?php if ($milik): ?><span class="lencana milik">Postingan saya</span>
      <?php elseif ($detail && !$aku->adalahAdmin()): ?><button type="button" class="polos" data-buka="dlg-lapor"><?= Tampilan::ikon('bendera') ?>Laporkan</button><?php endif ?>
    </div>
  </div>
</article>
