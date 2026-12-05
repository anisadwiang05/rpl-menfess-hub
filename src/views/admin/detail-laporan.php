<?php $id = $p->idPostingan(); ?>
<div class="kepala lengket"><a href="/admin/laporan" aria-label="Kembali"><?= Tampilan::ikon('kembali') ?></a><h1>Detail Laporan</h1></div>
<h2 class="judul-bagian">Postingan yang dilaporkan<?php if ($p->ditakedown()): ?> <span class="lencana merah">Sudah di-takedown</span><?php endif ?></h2>
<?= Tampilan::render('bagian/postingan', ['p' => $p, 'aku' => $aku]) ?>
<h2 class="judul-bagian">Ringkasan laporan</h2>
<div class="bantalan">
  <?php if ($terbuka): $hitung = array_count_values(array_map(fn (Laporan $l) => $l->alasan()->value, $terbuka)); ?>
    <p><?php foreach ($hitung as $a => $n): ?><span class="lencana merah"><?= e($a) ?> (<?= $n ?>)</span> <?php endforeach ?></p>
    <p class="redup"><?= $p->jumlahPelapor() ?> pelapor · Status: Belum ditinjau</p>
    <?php foreach ($terbuka as $l): if ($l->keterangan()): ?><p class="teks">Keterangan pelapor: “<?= e($l->keterangan()) ?>”</p><?php endif; endforeach ?>
  <?php else: ?><p class="redup"><?= $p->jumlahPelapor() ?> pelapor · Semua laporan sudah diputuskan.</p><?php endif ?>
  <div class="aksi">
    <?php if ($terbuka && !$p->ditakedown()): ?>
      <button type="button" class="tombol bahaya" data-buka="dlg-takedown">Takedown Postingan</button>
      <form method="post" action="/admin/laporan/<?= $terbuka[0]->idLaporan() ?>/keputusan"><?= Csrf::bidang() ?><input type="hidden" name="keputusan" value="Tolak"><button class="tombol garis">Tolak Laporan</button></form>
    <?php endif ?>
    <?php if ($p->ditakedown()): ?><a class="tombol garis" href="/postingan/<?= $id ?>">Buka Postingan</a><?php endif ?>
    <?php if ($p->anonim()): ?>
      <form method="post" action="/admin/identitas"><?= Csrf::bidang() ?><input type="hidden" name="objekJenis" value="Postingan"><input type="hidden" name="objekId" value="<?= $id ?>"><button class="tombol garis"><?= Tampilan::ikon('mata') ?>Lihat Pembuat</button></form>
    <?php else: ?><a class="tombol garis" href="/profil/<?= $p->pembuatPublik()['id'] ?>">Buka Profil Pembuat</a><?php endif ?>
  </div>
</div>
<?php if ($terbuka && !$p->ditakedown()) echo Tampilan::render('bagian/konfirmasi', ['id' => 'dlg-takedown', 'judulDialog' => 'Takedown postingan?', 'mintaAlasan' => true, 'teks' => 'Postingan disembunyikan dari pengguna lain tanpa dihapus. Pembuatnya tetap dapat melihatnya. Keputusan dicatat pada log.', 'aksi' => '/admin/laporan/' . $terbuka[0]->idLaporan() . '/keputusan', 'bidang' => ['keputusan' => 'Takedown'], 'label' => 'Takedown', 'gaya' => 'bahaya']); ?>
