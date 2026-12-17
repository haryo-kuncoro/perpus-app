<?= $this->setData(['title' => $member ? 'Ubah Anggota' : 'Tambah Anggota'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php $v = static fn (string $k) => esc((string) old($k, $member[$k] ?? ''), 'attr'); ?>
<div class="card" style="max-width:640px"><div class="card-body">
<form method="post" action="<?= site_url('members/save') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($member['id'] ?? 0) ?>">
  <label class="form-label">Kode anggota</label><input class="form-control mb-3" name="member_code" value="<?= $v('member_code') ?>" required>
  <label class="form-label">Nama</label><input class="form-control mb-3" name="name" value="<?= $v('name') ?>" required>
  <label class="form-label">Jenis</label><input class="form-control mb-3" name="type" value="<?= $v('type') ?>" placeholder="Mahasiswa, Dosen, Umum…">
  <label class="form-label">Jenis kelamin</label><select class="form-select mb-3" name="gender"><option value="">—</option><option value="L" <?= $v('gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $v('gender') === 'P' ? 'selected' : '' ?>>Perempuan</option></select>
  <label class="form-label">Instansi/Prodi</label><input class="form-control mb-3" name="institution" value="<?= $v('institution') ?>">
  <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="study_program">Program studi</label><input class="form-control" id="study_program" name="study_program" value="<?= $v('study_program') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="semester">Semester</label><input type="number" min="1" max="30" class="form-control" id="semester" name="semester" value="<?= $v('semester') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="class_name">Kelas</label><input class="form-control" id="class_name" name="class_name" value="<?= $v('class_name') ?>"></div>
  </div>
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="active" value="1" id="active" <?= ($member['active'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="active">Aktif</label></div>
  <button class="btn btn-primary">Simpan</button> <a class="btn btn-outline-secondary" href="<?= site_url('members') ?>">Kembali</a>
</form></div></div>
<?= $this->endSection() ?>
