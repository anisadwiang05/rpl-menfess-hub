<div class="kepala lengket"><h1>Komentar Saya</h1></div>
<?php if (!$daftar) echo Tampilan::render('bagian/kosong', ['ikon' => 'komentar', 'judulKosong' => 'Belum ada komentar', 'teks' => 'Komentar yang Anda tulis, termasuk yang anonim, akan muncul di sini.']); ?>
<?php foreach ($daftar as $k): $kat = $k['kategori'] ? Kategori::from($k['kategori']) : null;
    $tertutup = $k['ditakedown'] && (int) $k['idPembuatPostingan'] !== $aku->idPengguna() && !$aku->adalahAdmin(); ?>
  <a class="baris-komentar" href="/postingan/<?= (int) $k['idPostingan'] ?>?lihat=<?= (int) $k['idKomentar'] ?>#k<?= (int) $k['idKomentar'] ?>">
    <span class="pos-kepala"><span class="redup"><?= $k['idInduk'] === null ? 'Pada postingan' : 'Balasan pada postingan' ?></span><?php if ($kat && !$tertutup): ?><span class="lencana kat-<?= $kat->value ?>"><?= e($kat->label()) ?></span><?php endif ?><span class="pegas"></span><?= Tampilan::ikon('lanjut') ?></span>
    <span class="kutip"><?= $tertutup ? 'Postingan tidak tersedia' : e(mb_strimwidth($k['teksPostingan'], 0, 70, '...')) ?></span>
    <span class="teks"><?= e($k['isi']) ?></span>
    <?php if ($k['komentarDitakedown']) echo Tampilan::render('bagian/catatan-takedown', ['catatan' => Komentar::CATATAN_TAKEDOWN, 'alasan' => $k['alasanKomentar']]); ?>
    <span class="redup kecil-teks"><?= e(waktuLalu($k['waktuDibuat'])) ?><?= $k['diedit'] ? ' · diedit' : '' ?> <?php if ($k['anonim']): ?><span class="lencana anon">Anonim</span><?php endif ?></span>
  </a>
<?php endforeach ?>
