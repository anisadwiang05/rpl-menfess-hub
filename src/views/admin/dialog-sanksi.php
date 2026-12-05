<?php $oid = $orang->idPengguna(); $baru = $orang->poinPelanggaran() + 1; $jenis = Sanksi::tentukanDariPoin($baru);
$otomatis = match ($jenis) { JenisSanksi::Peringatan => 'peringatan', JenisSanksi::PeringatanAkhir => 'peringatan akhir', JenisSanksi::Suspend => 'suspend ' . Sanksi::hariDariPoin($baru) . ' hari', JenisSanksi::NonaktifPermanen => 'nonaktif permanen' }; ?>
<dialog id="dlg-poin">
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => 'Tambah Poin Pelanggaran']) ?>
  <dl class="data rapat"><div><dt>Akun</dt><dd><?= e($orang->namaLengkap()) ?></dd></div><div><dt>Poin saat ini</dt><dd><?= $orang->poinPelanggaran() ?></dd></div><div><dt>Poin setelah ditambah</dt><dd><?= $baru ?></dd></div></dl>
  <?= Tampilan::render('bagian/pesan', ['pesan' => ['awas', "Sanksi otomatis: $otomatis", $baru >= 3 ? 'Email pemberitahuan dengan alasan dikirim ke pemilik akun.' : 'Hanya dicatat, tanpa pembatasan akun.']]) ?>
  <form method="post" action="/admin/akun/<?= $oid ?>/poin">
    <?= Csrf::bidang() ?>
    <label class="bidang">Alasan (wajib)<textarea name="alasan" rows="3" maxlength="500" required placeholder="Tuliskan alasan pelanggaran"></textarea></label>
    <small class="redup">1 poin: peringatan · 2: peringatan akhir · 3: suspend 3 hari · 4: suspend 7 hari · 5: nonaktif permanen</small>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button><button class="tombol utama">Tambah Poin</button></div>
  </form>
</dialog>
<dialog id="dlg-sanksi">
  <?= Tampilan::render('bagian/kepala-dialog', ['judulDialog' => 'Sanksi Langsung']) ?>
  <form method="post" action="/admin/akun/<?= $oid ?>/sanksi">
    <?= Csrf::bidang() ?>
    <div class="radio"><label><input type="radio" name="jenis" value="Suspend" required checked> Suspend sementara</label><label><input type="radio" name="jenis" value="NonaktifPermanen"> Nonaktif permanen</label></div>
    <label class="bidang">Jumlah hari suspend<input type="number" name="hari" min="1" max="365" value="7"><small>Isi jika memilih suspend.</small></label>
    <label class="bidang">Alasan (wajib)<textarea name="alasan" rows="3" maxlength="500" required placeholder="Tuliskan alasan sanksi"></textarea></label>
    <?= Tampilan::render('bagian/pesan', ['pesan' => ['info', 'Email pemberitahuan', 'Email dengan alasan dikirim ke pemilik akun.']]) ?>
    <div class="aksi kanan-rata"><button type="button" class="tombol garis" data-tutup>Batal</button><button class="tombol bahaya">Terapkan Sanksi</button></div>
  </form>
</dialog>
