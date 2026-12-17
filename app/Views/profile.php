<?= $this->setData(['title' => 'Profil'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card" style="max-width:560px"><div class="card-body">
<form method="post" action="<?= site_url('profile') ?>">
  <?= csrf_field() ?>
  <label class="form-label">Nama</label><input class="form-control mb-3" name="name" value="<?= esc($user['name'], 'attr') ?>" required>
  <label class="form-label">Username / email</label><input class="form-control mb-3" value="<?= esc($user['username'] . ' · ' . $user['email'], 'attr') ?>" disabled>
  <hr><p class="small text-body-secondary"><?= $user['must_change_password'] ? 'Anda wajib mengganti kata sandi bawaan.' : 'Kosongkan bila tidak ingin mengganti kata sandi.' ?></p>
  <label class="form-label">Kata sandi saat ini</label><input class="form-control mb-3" type="password" name="current" autocomplete="current-password">
  <label class="form-label">Kata sandi baru</label><input class="form-control mb-3" type="password" name="password" minlength="8" autocomplete="new-password">
  <label class="form-label">Ulangi kata sandi baru</label><input class="form-control mb-3" type="password" name="password_confirm" autocomplete="new-password">
  <button class="btn btn-primary">Simpan</button>
</form></div></div>
<?= $this->endSection() ?>
