<?= $this->setData(['title' => 'Masuk'])->extend('auth/shell') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= site_url('login') ?>">
  <?= csrf_field() ?>
  <label class="form-label" for="login">Username atau email</label>
  <input class="form-control mb-3" id="login" name="login" value="<?= esc(session('login') ?? '', 'attr') ?>" required autofocus autocomplete="username">
  <label class="form-label" for="password">Kata sandi</label>
  <input class="form-control mb-3" type="password" id="password" name="password" required autocomplete="current-password">
  <div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="captcha-box mb-3">
    <div class="form-check mb-0">
      <input class="form-check-input" type="checkbox" id="not_robot" name="not_robot" value="1" data-url="<?= site_url('captcha') ?>">
      <label class="form-check-label" for="not_robot">Saya bukan robot</label>
    </div>
    <div class="small text-body-secondary" id="captcha-info" aria-live="polite"></div>
  </div>
  <input type="hidden" name="captcha_token" id="captcha_token">
  <button class="btn btn-primary w-100" id="btn-login" disabled><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
  <div class="text-center mt-3"><a href="<?= site_url('forgot') ?>">Lupa kata sandi?</a></div>
</form>
<?= $this->endSection() ?>
