<?= $this->setData(['title' => 'Anggota'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php if (can('members.manage')): ?><div class="d-flex gap-2 mb-3">
  <a class="btn btn-primary" href="<?= site_url('members/new') ?>"><i class="bi bi-person-plus"></i> Tambah anggota</a>
  <a class="btn btn-accent" href="<?= site_url('import/members') ?>"><i class="bi bi-file-earmark-excel"></i> Import Excel</a>
</div><?php endif ?>
<div class="card"><div class="card-body">
  <form class="d-flex gap-2 mb-3" method="get"><input class="form-control" style="max-width:320px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama / kode / instansi"><button class="btn btn-outline-primary" aria-label="Cari"><i class="bi bi-search"></i></button></form>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>L/P</th><th>Instansi/Prodi</th><th>Smt</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($page['rows'] as $m): ?>
      <tr><td><?= esc($m['member_code']) ?></td><td><?= esc($m['name']) ?></td><td><?= esc($m['type'] ?? '—') ?></td><td><?= esc($m['gender'] ?? '—') ?></td><td><?= esc($m['institution'] ?? $m['study_program'] ?? '—') ?></td><td><?= esc($m['semester'] ?? '—') ?></td>
        <td><span class="badge text-bg-<?= $m['active'] ? 'success' : 'secondary' ?>"><?= $m['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td class="text-end text-nowrap"><?php if (can('members.manage')): ?>
          <a class="btn btn-sm btn-outline-primary" href="<?= site_url("members/{$m['id']}/edit") ?>" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
          <form class="d-inline" method="post" action="<?= site_url("members/{$m['id']}/delete") ?>" data-confirm="Hapus anggota ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form>
        <?php endif ?></td></tr>
    <?php endforeach ?>
    </tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
