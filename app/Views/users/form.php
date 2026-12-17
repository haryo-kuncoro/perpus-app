<?= $this->setData(['title' => $u ? 'Ubah Pengguna' : 'Tambah Pengguna'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php $v = static fn (string $k) => esc((string) old($k, $u[$k] ?? ''), 'attr'); ?>
<div class="card" style="max-width:640px"><div class="card-body">
<form method="post" action="<?= site_url('users/save') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($u['id'] ?? 0) ?>">
  <label class="form-label">Nama</label><input class="form-control mb-3" name="name" value="<?= $v('name') ?>" required>
  <label class="form-label">Username</label><input class="form-control mb-3" name="username" value="<?= $v('username') ?>" required>
  <label class="form-label">Email</label><input type="email" class="form-control mb-3" name="email" value="<?= $v('email') ?>" required>
  <label class="form-label">Role</label><select class="form-select mb-3" name="role_id"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $v('role_id') === (string) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option><?php endforeach ?></select>
  <label class="form-label">Kata sandi <?= $u ? '(kosongkan bila tetap)' : '' ?></label><input type="password" class="form-control mb-3" name="password" minlength="8" autocomplete="new-password" <?= $u ? '' : 'required' ?>>
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="active" name="active" value="1" <?= ($u['active'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="active">Aktif</label></div>
  <button class="btn btn-primary">Simpan</button> <a class="btn btn-outline-secondary" href="<?= site_url('users') ?>">Kembali</a>
</form></div></div>
<?= $this->endSection() ?>
