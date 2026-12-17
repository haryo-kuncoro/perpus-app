<?= $this->setData(['title' => 'Sumber Data'])->extend('layout') ?>
<?= $this->section('content') ?>
<a class="btn btn-primary mb-3" href="<?= site_url('sources/new') ?>"><i class="bi bi-plus-lg"></i> Tambah sumber</a>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Nama</th><th>Tipe</th><th>Status</th><th>Sinkron terakhir</th><th>Hasil</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $s): ?>
    <tr><td><?= esc($s['name']) ?></td><td><?= $s['type'] === 'api' ? 'API' : 'Database' ?></td>
      <td><span class="badge text-bg-<?= $s['active'] ? 'success' : 'secondary' ?>"><?= $s['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
      <td><?= tgl($s['last_success_at']) ?></td><td class="small <?= $s['last_status'] === 'error' ? 'text-danger' : '' ?>"><?= esc($s['last_message'] ?? '—') ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url("sources/{$s['id']}/edit") ?>" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
        <form class="d-inline" method="post" action="<?= site_url("sources/{$s['id']}/delete") ?>" data-confirm="Hapus sumber ini beserta log sinkronnya?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
