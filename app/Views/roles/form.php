<?= $this->setData(['title' => $role ? 'Atur Hak Akses' : 'Role Baru'])->extend('layout') ?>
<?= $this->section('content') ?>
<form method="post" action="<?= site_url('roles/save') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($role['id'] ?? 0) ?>">
  <div class="card mb-3"><div class="card-body"><div class="row g-2">
    <div class="col-md-4"><label class="form-label">Nama role</label><input class="form-control" name="name" value="<?= esc(old('name', $role['name'] ?? ''), 'attr') ?>" required></div>
    <div class="col-md-8"><label class="form-label">Keterangan</label><input class="form-control" name="description" value="<?= esc(old('description', $role['description'] ?? ''), 'attr') ?>"></div>
  </div></div></div>
  <div class="row g-3">
  <?php foreach ($groups as $group => $items): ?>
    <div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-header"><?= esc($group) ?></div><div class="card-body">
      <?php foreach ($items as $key => $label): ?>
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="perms[]" value="<?= $key ?>" id="<?= $key ?>" <?= in_array($key, $perms, true) ? 'checked' : '' ?> <?= can($key) ? '' : 'disabled' ?>><label class="form-check-label" for="<?= $key ?>"><?= esc($label) ?></label></div>
      <?php endforeach ?>
    </div></div></div>
  <?php endforeach ?>
  </div>
  <button class="btn btn-primary mt-3">Simpan</button> <a class="btn btn-outline-secondary mt-3" href="<?= site_url('roles') ?>">Kembali</a>
</form>
<?= $this->endSection() ?>
