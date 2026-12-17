<?= $this->setData(['title' => 'Role & Hak Akses'])->extend('layout') ?>
<?= $this->section('content') ?>
<a class="btn btn-primary mb-3" href="<?= site_url('roles/new') ?>"><i class="bi bi-plus-lg"></i> Role baru</a>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Role</th><th>Keterangan</th><th class="text-end">Pengguna</th><th class="text-end">Hak akses</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $r): $locked = $r['slug'] === 'superadmin' || (! \App\Libraries\Auth::isSuper() && ((int) \App\Libraries\Auth::user()['role_id'] === (int) $r['id'] || ! \App\Libraries\Auth::canAssign($r))); ?>
    <tr><td><?= esc($r['name']) ?> <?php if ($r['is_system']): ?><span class="badge text-bg-secondary">bawaan</span><?php endif ?></td><td class="small"><?= esc($r['description'] ?? '') ?></td>
      <td class="text-end"><?= (int) $r['users_count'] ?></td><td class="text-end"><?= $r['slug'] === 'superadmin' ? 'Semua' : (int) $r['perms_count'] ?></td>
      <td class="text-end text-nowrap"><?php if ($locked): ?><i class="bi bi-lock text-body-secondary" title="Terkunci"></i><?php else: ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url("roles/{$r['id']}/edit") ?>"><i class="bi bi-shield-check"></i> Atur akses</a>
        <?php if (! $r['is_system']): ?><form class="d-inline" method="post" action="<?= site_url("roles/{$r['id']}/delete") ?>" data-confirm="Hapus role ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form><?php endif ?>
      <?php endif ?></td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
