<!doctype html>
<html lang="id">
<head>
  <?= view('partials/head') ?>
  <title>Pemasangan selesai · PustakaPantau</title>
</head>
<body>
<div class="auth-bg d-flex align-items-center justify-content-center p-3">
  <div class="card w-100" style="max-width:520px">
    <div class="card-body p-4 text-center">
      <div class="display-5 text-success mb-2"><i class="bi bi-check-circle-fill"></i></div>
      <h1 class="h4">Pemasangan selesai</h1>
      <p class="text-body-secondary">Masuk dengan username <strong><?= esc($username) ?></strong> dan kata sandi yang baru Anda buat.</p>
      <a class="btn btn-primary" href="<?= esc($base . 'login', 'attr') ?>"><i class="bi bi-box-arrow-in-right"></i> Ke halaman masuk</a>
      <p class="small text-body-secondary mt-3 mb-0">Halaman pemasangan sudah ditutup otomatis. Untuk sinkron dan backup terjadwal, pasang cron seperti di README.</p>
    </div>
  </div>
</div>
<?= view('partials/foot') ?>
</body>
</html>
