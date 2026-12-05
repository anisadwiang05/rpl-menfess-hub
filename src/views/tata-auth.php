<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'MenfessHub') ?> · MenfessHub</title>
<link rel="icon" href="/assets/ikon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/app.js" defer></script>
</head>
<body class="halaman-auth">
<main class="auth">
  <a class="merek" href="/masuk"><img src="/assets/ikon.svg" alt="" width="30" height="30">Menfess<b>Hub</b></a>
  <div class="kartu">
    <?php if ($k = Sesi::ambilKilas()): ?><?= Tampilan::render('bagian/pesan', ['pesan' => [$k[0], $k[1], '']]) ?><?php endif ?>
    <?= $isi ?>
  </div>
</main>
</body>
</html>
