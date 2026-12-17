<?= $this->setData(['title' => 'Data Pengunjung'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <?php if (can('visits.create')): ?><a class="btn btn-primary" href="<?= site_url('visits/new') ?>"><i class="bi bi-plus-lg"></i> Input kunjungan</a><?php endif ?>
  <?php if (can('visits.import')): ?><a class="btn btn-accent" href="<?= site_url('import/visits') ?>"><i class="bi bi-file-earmark-excel"></i> Import Excel</a><?php endif ?>
</div>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><input class="form-control" name="q" value="<?= esc($f['q'], 'attr') ?>" placeholder="Nama / kode / instansi"></div>
    <div class="col-6 col-md-2"><input type="date" class="form-control" name="from" value="<?= $f['from'] ?>" aria-label="Dari"></div>
    <div class="col-6 col-md-2"><input type="date" class="form-control" name="to" value="<?= $f['to'] ?>" aria-label="Sampai"></div>
    <div class="col-6 col-md-2"><select class="form-select" name="type" aria-label="Jenis"><option value="">Semua jenis</option>
      <?php foreach ($types as $t): ?><option <?= $f['type'] === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach ?></select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="source" aria-label="Sumber"><option value="">Semua sumber</option>
      <?php foreach (['manual' => 'Manual', 'import' => 'Import', 'api' => 'API', 'db' => 'Database'] as $k => $v): ?><option value="<?= $k ?>" <?= $f['source'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-md-1"><button class="btn btn-outline-primary w-100" aria-label="Cari"><i class="bi bi-search"></i></button></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>No</th><th>Waktu</th><th>Kode</th><th>Nama</th><th>Jenis</th><th>Instansi/Prodi</th><th>Smt</th><th>Keperluan</th><th>Sumber</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($page['rows'] as $i => $r): ?>
      <tr>
        <td><?= $page['offset'] + $i + 1 ?></td><td class="text-nowrap"><?= tgl($r['visited_at']) ?></td><td><?= esc($r['member_code'] ?? '—') ?></td>
        <td><?= esc($r['name']) ?></td><td><?= esc($r['visitor_type'] ?? '—') ?></td><td><?= esc($r['institution'] ?? $r['study_program'] ?? '—') ?></td><td><?= esc($r['semester'] ?? '—') ?></td><td><?= esc($r['purpose'] ?? '—') ?></td>
        <td><span class="badge text-bg-secondary"><?= esc($r['source']) ?></span></td>
        <td class="text-end text-nowrap">
          <?php if (can('visits.edit')): ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url("visits/{$r['id']}/edit") ?>" aria-label="Ubah"><i class="bi bi-pencil"></i></a><?php endif ?>
          <?php if (can('visits.delete')): ?><form class="d-inline" method="post" action="<?= site_url("visits/{$r['id']}/delete") ?>" data-confirm="Hapus data kunjungan ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form><?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
