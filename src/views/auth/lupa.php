<h1>Atur ulang kata sandi</h1>
<?php if (isset($pesan)) echo Tampilan::render('bagian/pesan', ['pesan' => $pesan]); else echo '<p class="redup">Masukkan NIM Anda. Kata sandi sementara dikirim ke email yang terdaftar.</p>'; ?>
<form method="post" action="/lupa-sandi">
  <?= Csrf::bidang() ?>
  <?= Tampilan::render('bagian/isian', ['nama' => 'nim', 'label' => 'NIM', 'isian' => 'Masukkan NIM', 'nilai' => $lama['nim'] ?? '', 'galat' => $galat, 'maks' => 20, 'angka' => true]) ?>
  <button class="tombol <?= empty($terkirim) ? 'utama' : 'garis' ?> penuh"><?= empty($terkirim) ? 'Kirim Kata Sandi Sementara' : 'Kirim Ulang' ?></button>
</form>
<?php if (empty($terkirim)): ?><p class="tengah redup">Ingat kata sandi? <a href="/masuk">Masuk</a></p>
<?php else: ?><a class="tombol utama penuh" href="/masuk">Kembali ke Halaman Masuk</a><?php endif ?>
