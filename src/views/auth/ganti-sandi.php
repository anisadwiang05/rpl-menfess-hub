<h1>Ganti kata sandi</h1>
<?= Tampilan::render('bagian/pesan', ['pesan' => ['info', 'Penggantian wajib', 'Anda masuk dengan kata sandi sementara. Buat kata sandi baru untuk melanjutkan.']]) ?>
<form method="post" action="/ganti-sandi">
  <?= Csrf::bidang() ?>
  <?= Tampilan::render('bagian/sandi', ['nama' => 'kataSementara', 'label' => 'Kata sandi sementara', 'isian' => 'Masukkan kata sandi sementara', 'galat' => $galat, 'auto' => 'current-password']) ?>
  <?= Tampilan::render('bagian/sandi', ['nama' => 'kataBaru', 'label' => 'Kata sandi baru', 'isian' => 'Minimal 8 karakter', 'galat' => $galat, 'auto' => 'new-password']) ?>
  <?= Tampilan::render('bagian/sandi', ['nama' => 'ulangi', 'label' => 'Ulangi kata sandi baru', 'isian' => 'Ulangi kata sandi baru', 'galat' => $galat, 'auto' => 'new-password']) ?>
  <button class="tombol utama penuh">Simpan Kata Sandi</button>
</form>
<form method="post" action="/keluar" class="tengah"><?= Csrf::bidang() ?><button class="polos">Keluar</button></form>
