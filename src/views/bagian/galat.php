<?php if ($pesan === 'tidak-tersedia'): ?>
  <?php if ($aku): ?><div class="kepala"><a href="/" aria-label="Kembali"><?= Tampilan::ikon('kembali') ?></a><h1>Postingan</h1></div><?php endif ?>
  <?= Tampilan::render('bagian/kosong', ['ikon' => 'berkas', 'judulKosong' => 'Postingan tidak tersedia', 'teks' => 'Postingan ini sudah dihapus atau diturunkan oleh admin.']) ?>
<?php else: ?>
  <?php if ($aku): ?><div class="kepala"><h1>Galat <?= (int) $status ?></h1></div><?php endif ?>
  <?= Tampilan::render('bagian/kosong', ['ikon' => 'awas', 'judulKosong' => match ($status) { 403 => 'Akses ditolak', 404 => 'Tidak ditemukan', 419 => 'Formulir kedaluwarsa', default => 'Permintaan tidak dapat diproses' }, 'teks' => $pesan ?: 'Halaman tidak tersedia.']) ?>
<?php endif ?>
<p class="tengah"><a class="tombol garis" href="/">Kembali ke Beranda</a></p>
