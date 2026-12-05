<h1>Ajukan Ulang</h1>
<p class="redup">Khusus mahasiswa UNINDRA. Akun diperiksa admin sebelum dapat dipakai.</p>
<?= Tampilan::render('bagian/pesan', ['pesan' => ['galat', 'Alasan penolakan', (string) $calon->alasanPenolakan()]]) ?>
<form method="post" action="/ajukan-ulang" enctype="multipart/form-data" class="lebar">
  <?= Csrf::bidang() ?>
  <div class="dua">
    <label class="bidang">NIM<input type="text" value="<?= e($calon->nim()) ?>" disabled></label>
    <?= Tampilan::render('bagian/isian', ['nama' => 'namaLengkap', 'label' => 'Nama lengkap', 'nilai' => $lama['namaLengkap'], 'galat' => $galat]) ?>
    <?= Tampilan::render('bagian/isian', ['nama' => 'email', 'label' => 'Email', 'tipe' => 'email', 'nilai' => $lama['email'], 'galat' => $galat, 'maks' => 150]) ?>
    <?= Tampilan::render('bagian/sandi', ['nama' => 'kataSandi', 'label' => 'Kata sandi baru (opsional)', 'isian' => 'Kosongkan bila tetap', 'galat' => $galat, 'auto' => 'new-password', 'wajib' => false]) ?>
  </div>
  <?= Tampilan::render('bagian/ktm', ['galat' => $galat]) ?>
  <button class="tombol utama penuh">Kirim Ulang</button>
</form>
