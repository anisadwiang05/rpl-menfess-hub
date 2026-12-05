<h1>Daftar Akun</h1>
<p class="redup">Khusus mahasiswa UNINDRA. Akun diperiksa admin sebelum dapat dipakai.</p>
<form method="post" action="/daftar" enctype="multipart/form-data" class="lebar">
  <?= Csrf::bidang() ?>
  <div class="dua">
    <?= Tampilan::render('bagian/isian', ['nama' => 'nim', 'label' => 'NIM', 'isian' => 'Contoh: 202112345', 'nilai' => $lama['nim'] ?? '', 'galat' => $galat, 'maks' => 20, 'angka' => true]) ?>
    <?= Tampilan::render('bagian/isian', ['nama' => 'namaLengkap', 'label' => 'Nama lengkap', 'isian' => 'Sesuai KTM', 'nilai' => $lama['namaLengkap'] ?? '', 'galat' => $galat]) ?>
    <?= Tampilan::render('bagian/isian', ['nama' => 'email', 'label' => 'Email', 'tipe' => 'email', 'isian' => 'nama@email.com', 'nilai' => $lama['email'] ?? '', 'galat' => $galat, 'maks' => 150]) ?>
    <?= Tampilan::render('bagian/sandi', ['nama' => 'kataSandi', 'label' => 'Kata sandi', 'isian' => 'Minimal 8 karakter', 'galat' => $galat, 'auto' => 'new-password']) ?>
  </div>
  <?= Tampilan::render('bagian/ktm', ['galat' => $galat]) ?>
  <details class="aturan"><summary>Aturan komunitas dan sanksi</summary>
    <p>Dilarang memuat SARA, hoaks, spam, atau pelecehan. Admin menambah poin pelanggaran dengan sanksi: 1 poin peringatan, 2 peringatan akhir, 3 suspend 3 hari, 4 suspend 7 hari, 5 nonaktif permanen. Admin juga dapat menetapkan sanksi langsung. Nama pada postingan anonim disembunyikan dari pengguna lain, tetapi dapat dilihat Admin untuk penindakan dan setiap akses dicatat.</p>
  </details>
  <button class="tombol utama penuh">Daftar</button>
</form>
<p class="tengah redup">Sudah punya akun? <a href="/masuk">Masuk</a></p>
