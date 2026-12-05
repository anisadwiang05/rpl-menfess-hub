<h1>Masuk</h1>
<p class="redup">Gunakan NIM dan kata sandi akun MenfessHub Anda.</p>
<?php if (isset($pesan)) echo Tampilan::render('bagian/pesan', ['pesan' => $pesan]); ?>
<?php if (!empty($ditolak)): ?>
  <a class="tombol utama penuh" href="/ajukan-ulang">Ajukan Ulang</a>
  <p class="tengah"><a href="/masuk">Kembali</a></p>
<?php else: ?>
<form method="post" action="/masuk">
  <?= Csrf::bidang() ?>
  <?= Tampilan::render('bagian/isian', ['nama' => 'nim', 'label' => 'NIM', 'isian' => 'Masukkan NIM', 'nilai' => $lama['nim'] ?? '', 'galat' => $galat, 'maks' => 20, 'angka' => true]) ?>
  <?= Tampilan::render('bagian/sandi', ['nama' => 'kataSandi', 'label' => 'Kata sandi', 'isian' => 'Masukkan kata sandi', 'galat' => $galat, 'auto' => 'current-password']) ?>
  <p class="kanan-rata"><a href="/lupa-sandi">Lupa kata sandi?</a></p>
  <button class="tombol utama penuh">Masuk</button>
</form>
<p class="tengah redup">Belum punya akun? <a href="/daftar">Daftar</a></p>
<?php endif ?>
