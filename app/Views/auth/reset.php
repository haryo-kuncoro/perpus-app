<?= $this->setData(['title' => 'Atur Ulang Kata Sandi'])->extend('auth/shell') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= site_url('reset/' . $token) ?>">
  <?= csrf_field() ?>
  <label class="form-label" for="password">Kata sandi baru</label>
  <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
  <label class="form-label" for="password_confirm">Ulangi kata sandi</label>
  <input class="form-control mb-3" type="password" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
  <button class="btn btn-primary w-100">Simpan kata sandi</button>
</form>
<?= $this->endSection() ?>
