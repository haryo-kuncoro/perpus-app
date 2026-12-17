<?= $this->setData(['title' => 'Lupa Kata Sandi'])->extend('auth/shell') ?>
<?= $this->section('content') ?>
<p class="small">Masukkan email akun Anda. Kami akan mengirim tautan atur ulang yang berlaku 60 menit.</p>
<form method="post" action="<?= site_url('forgot') ?>">
  <?= csrf_field() ?>
  <label class="form-label" for="email">Email</label>
  <input class="form-control mb-3" type="email" id="email" name="email" required autofocus>
  <button class="btn btn-primary w-100"><i class="bi bi-envelope"></i> Kirim tautan</button>
  <div class="text-center mt-3"><a href="<?= site_url('login') ?>">Kembali ke halaman masuk</a></div>
</form>
<?= $this->endSection() ?>
