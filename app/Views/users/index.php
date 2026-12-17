<?= $this->setData(['title' => 'Pengguna'])->extend('layout') ?>
<?= $this->section('content') ?>
<a class="btn btn-primary mb-3" href="<?= site_url('users/new') ?>"><i class="bi bi-person-plus"></i> Tambah pengguna</a>
<div class="card"><div class="card-body">
  <form class="d-flex gap-2 mb-3" method="get"><input class="form-control" style="max-width:320px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama / username / email"><button class="btn btn-outline-primary" aria-label="Cari"><i class="bi bi-search"></i></button></form>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Masuk terakhir</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $u): $allowed = \App\Libraries\Auth::canAssign(['id' => $u['role_id'], 'slug' => $u['role_slug']]); ?>
    <tr><td><?= esc($u['name']) ?></td><td><?= esc($u['username']) ?></td><td><?= esc($u['email']) ?></td><td><span class="badge text-bg-primary"><?= esc($u['role_name']) ?></span></td>
      <td><span class="badge text-bg-<?= $u['active'] ? 'success' : 'secondary' ?>"><?= $u['active'] ? 'Aktif' : 'Nonaktif' ?></span></td><td><?= tgl($u['last_login_at']) ?></td>
      <td class="text-end text-nowrap"><?php if ($allowed): ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url("users/{$u['id']}/edit") ?>" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
        <form class="d-inline" method="post" action="<?= site_url("users/{$u['id']}/delete") ?>" data-confirm="Hapus pengguna ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form><?php endif ?></td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
