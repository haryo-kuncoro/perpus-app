<?= $this->setData(['title' => 'Template Laporan'])->extend('layout') ?>
<?= $this->section('content') ?>
<a class="btn btn-primary mb-3" href="<?= site_url('templates/new') ?>"><i class="bi bi-plus-lg"></i> Template baru</a>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Nama</th><th>Kertas</th><th>Header</th><th>Footer</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $t): $c = \App\Libraries\ReportTemplate::clean(json_decode($t['config'], true)); ?>
    <tr><td><?= esc($t['name']) ?> <?php if ($t['is_default']): ?><span class="badge text-bg-warning">Utama</span><?php endif ?></td>
      <td><?= $c['paper'] ?> <?= $c['orientation'] === 'landscape' ? 'mendatar' : 'tegak' ?></td>
      <td><?= \App\Libraries\ReportTemplate::MODES[$c['header']['mode']] ?></td><td><?= \App\Libraries\ReportTemplate::MODES[$c['footer']['mode']] ?></td>
      <td class="text-end text-nowrap">
        <?php if (! $t['is_default']): ?><form class="d-inline" method="post" action="<?= site_url("templates/{$t['id']}/default") ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Jadikan utama</button></form><?php endif ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url("templates/{$t['id']}/edit") ?>" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
        <?php if (! $t['is_default']): ?><form class="d-inline" method="post" action="<?= site_url("templates/{$t['id']}/delete") ?>" data-confirm="Hapus template ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form><?php endif ?>
      </td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
