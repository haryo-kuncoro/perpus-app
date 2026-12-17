<?= $this->setData(['title' => 'Migrasi Database'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
  <i class="bi bi-<?= $pending ? 'exclamation-triangle text-warning' : 'check-circle text-success' ?> fs-1"></i>
  <div class="me-auto"><div class="h5 mb-0"><?= $pending ? "{$pending} migrasi belum dijalankan" : 'Database sudah versi terbaru' ?></div>
    <div class="small text-body-secondary">Setelah menimpa berkas aplikasi dengan versi baru, jalankan migrasi dari sini. Backup dibuat otomatis lebih dulu.</div></div>
  <form method="post" action="<?= site_url('migrations/run') ?>" data-confirm="Jalankan migrasi? Backup akan dibuat lebih dulu.">
    <?= csrf_field() ?><button class="btn btn-accent" <?= $pending ? '' : 'disabled' ?>><i class="bi bi-database-up"></i> Jalankan migrasi</button></form>
</div></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Versi</th><th>Nama</th><th>Status</th><th>Dijalankan</th><th class="text-end">Batch</th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $m): ?>
    <tr><td class="font-monospace small"><?= esc($m['version']) ?></td><td><?= esc($m['name']) ?></td>
      <td><span class="badge text-bg-<?= $m['applied_at'] ? 'success' : 'warning' ?>"><?= $m['applied_at'] ? 'Sudah' : 'Menunggu' ?></span></td>
      <td><?= tgl($m['applied_at']) ?></td><td class="text-end"><?= esc($m['batch'] ?? '—') ?></td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
