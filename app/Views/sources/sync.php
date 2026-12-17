<?= $this->setData(['title' => 'Sinkronisasi'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card mb-3"><div class="card-header">Tarik data sekarang</div><div class="card-body">
  <p class="small text-body-secondary">Kosongkan tanggal untuk melanjutkan dari sinkron terakhir, atau isi rentang untuk menarik ulang periode tertentu. Data yang sudah ada tidak digandakan.</p>
  <?php if (! $sources['total']): ?><p class="mb-0">Belum ada sumber aktif. <?php if (can('sources.manage')): ?><a href="<?= site_url('sources/new') ?>">Tambah sumber data</a><?php endif ?></p><?php endif ?>
  <?php foreach ($sources['rows'] as $s): ?>
    <form class="row g-2 align-items-center border-top py-2" method="post" action="<?= site_url("sync/{$s['id']}") ?>">
      <?= csrf_field() ?>
      <div class="col-md-4"><strong><?= esc($s['name']) ?></strong><div class="small text-body-secondary">Terakhir berhasil: <?= tgl($s['last_success_at']) ?></div></div>
      <div class="col-6 col-md-3"><input type="date" class="form-control form-control-sm" name="from" aria-label="Dari"></div>
      <div class="col-6 col-md-3"><input type="date" class="form-control form-control-sm" name="to" aria-label="Sampai"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-arrow-repeat"></i> Sinkronkan</button></div>
    </form>
  <?php endforeach ?>
  <?php if ($sources['pages'] > 1): ?><?= view('partials/pagination', ['page' => $sources]) ?><?php endif ?>
</div></div>
<div class="card"><div class="card-header">Log sinkronisasi</div><div class="card-body">
  <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Waktu</th><th>Sumber</th><th>Pemicu</th><th>Status</th><th class="text-end">Diambil</th><th class="text-end">Baru</th><th>Pesan</th></tr></thead><tbody>
  <?php foreach ($logs['rows'] as $l): ?>
    <tr><td class="text-nowrap"><?= tgl($l['started_at']) ?></td><td><?= esc($l['name']) ?></td><td><?= esc($l['run_by']) ?></td>
      <td><span class="badge text-bg-<?= $l['status'] === 'ok' ? 'success' : 'danger' ?>"><?= $l['status'] === 'ok' ? 'Berhasil' : 'Gagal' ?></span></td>
      <td class="text-end"><?= (int) $l['fetched'] ?></td><td class="text-end"><?= (int) $l['inserted'] ?></td><td class="small"><?= esc($l['message']) ?></td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $logs]) ?>
</div></div>
<?= $this->endSection() ?>
