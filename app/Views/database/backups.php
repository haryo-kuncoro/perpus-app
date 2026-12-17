<?= $this->setData(['title' => 'Backup Database'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="alert alert-warning small"><i class="bi bi-shield-exclamation"></i> Berkas backup berisi <strong>seluruh data</strong>, termasuk data pengunjung dan hash kata sandi. Simpan di tempat aman. Salin juga berkas <code>.env</code> secara terpisah: tanpa <em>encryption key</em> yang sama, sandi SMTP/API harus diisi ulang.</div>
<div class="card mb-3"><div class="card-header">Backup otomatis</div><div class="card-body">
  <form method="post" action="<?= site_url('backups/schedule') ?>" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="backup_enabled" name="backup_enabled" value="1" <?= $s['backup_enabled'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="backup_enabled">Aktifkan backup otomatis</label></div></div>
    <div class="col-md-3"><label class="form-label small" for="backup_every">Jadwal</label><select class="form-select" name="backup_every" id="backup_every">
      <?php foreach (['daily' => 'Setiap hari', 'weekly' => 'Setiap minggu', 'hours' => 'Setiap beberapa jam'] as $k => $l): ?><option value="<?= $k ?>" <?= $s['backup_every'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
    <div class="col-md-2" data-for="weekly"><label class="form-label small" for="backup_weekday">Hari</label><select class="form-select" name="backup_weekday" id="backup_weekday">
      <?php foreach (\App\Libraries\VisitStats::DAYS as $n => $d): ?><option value="<?= $n ?>" <?= (int) $s['backup_weekday'] === $n ? 'selected' : '' ?>><?= $d ?></option><?php endforeach ?></select></div>
    <div class="col-md-2" data-for="daily weekly"><label class="form-label small" for="backup_time">Jam</label><input type="time" class="form-control" name="backup_time" id="backup_time" value="<?= esc($s['backup_time'], 'attr') ?>"></div>
    <div class="col-md-2" data-for="hours"><label class="form-label small" for="backup_hours">Tiap (jam)</label><input type="number" min="1" max="168" class="form-control" name="backup_hours" id="backup_hours" value="<?= esc($s['backup_hours'], 'attr') ?>"></div>
    <div class="col-md-3"><label class="form-label small" for="backup_keep">Simpan berkas otomatis terbaru</label><input type="number" min="1" max="365" class="form-control" name="backup_keep" id="backup_keep" value="<?= esc($s['backup_keep'], 'attr') ?>"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-save"></i> Simpan</button></div>
  </form>
  <hr>
  <div class="small">
    <div>Pasang <strong>sekali</strong> di cron server (cPanel → Cron Jobs):</div>
    <code class="d-block my-1">* * * * * cd <?= esc(rtrim(ROOTPATH, '\\/')) ?> &amp;&amp; php spark backup:run</code>
    <div class="text-body-secondary">Cron terakhir memanggil: <?= $s['backup_cron_seen'] ? tgl($s['backup_cron_seen']) : 'belum pernah' ?> · Backup otomatis terakhir: <?= tgl($s['backup_last_run']) ?> <?= esc($s['backup_last_status']) ?></div>
    <?php if ($s['backup_enabled'] === '1' && (! $s['backup_cron_seen'] || strtotime($s['backup_cron_seen']) < time() - 7200)): ?>
      <div class="text-danger mt-1"><i class="bi bi-exclamation-triangle"></i> Cron tidak terdeteksi dalam 2 jam terakhir; backup otomatis tidak akan berjalan.</div>
    <?php endif ?>
  </div>
</div></div>
<form method="post" action="<?= site_url('backups') ?>" class="mb-3"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-database-down"></i> Buat backup sekarang</button></form>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Berkas</th><th>Dibuat</th><th>Jenis</th><th class="text-end">Ukuran</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $b): ?>
    <tr><td class="font-monospace small"><?= esc($b['name']) ?></td><td class="text-nowrap"><?= tgl($b['time']) ?></td>
      <?php [$label, $color] = ['manual' => ['Manual', 'primary'], 'otomatis' => ['Otomatis', 'success'], 'pramigrasi' => ['Sebelum migrasi', 'warning'], 'prarestore' => ['Sebelum restore', 'secondary']][$b['kind']]; ?>
      <td><span class="badge text-bg-<?= $color ?>"><?= $label ?></span></td>
      <td class="text-end text-nowrap"><?= $b['size'] >= 1048576 ? number_format($b['size'] / 1048576, 1, ',', '.') . ' MB' : number_format($b['size'] / 1024, 1, ',', '.') . ' KB' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url("backups/{$b['name']}/download") ?>" data-no-overlay aria-label="Unduh"><i class="bi bi-download"></i></a>
        <?php if (\App\Libraries\Auth::isSuper()): ?><form class="d-inline" method="post" action="<?= site_url("backups/{$b['name']}/restore") ?>" data-restore="<?= tgl($b['time']) ?>"><?= csrf_field() ?><input type="hidden" name="password"><button type="button" class="btn btn-sm btn-outline-warning" aria-label="Restore"><i class="bi bi-arrow-counterclockwise"></i> Restore</button></form><?php endif ?>
        <form class="d-inline" method="post" action="<?= site_url("backups/{$b['name']}/delete") ?>" data-confirm="Hapus berkas backup ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bi bi-trash"></i></button></form>
      </td></tr>
  <?php endforeach ?></tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
  <p class="small text-body-secondary mt-3 mb-0"><strong>Restore</strong> menimpa seluruh data dengan isi berkas; kondisi saat ini dibackup lebih dulu. Berkas dari luar server bisa disalin ke <code>writable/backups/</code> (nama berkas jangan diubah) agar muncul di daftar.</p>
</div></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const every = document.getElementById('backup_every');
const show = () => document.querySelectorAll('[data-for]').forEach((e) => e.classList.toggle('d-none', !e.dataset.for.split(' ').includes(every.value)));
every.addEventListener('change', show); show();
document.querySelectorAll('form[data-restore] button').forEach((button) => button.addEventListener('click', async () => {
  const form = button.form;
  const r = await Swal.fire({
    icon: 'warning', title: 'Pulihkan database?', input: 'password', inputPlaceholder: 'Kata sandi Anda',
    inputAttributes: { autocomplete: 'current-password' },
    text: `Seluruh data akan diganti dengan backup ${form.dataset.restore}. Perubahan setelah itu hilang dari aplikasi.`,
    showCancelButton: true, confirmButtonText: 'Ya, pulihkan', cancelButtonText: 'Batal', confirmButtonColor: '#c2530a',
    inputValidator: (v) => (v ? undefined : 'Masukkan kata sandi')
  });
  if (!r.isConfirmed) return;
  form.querySelector('[name=password]').value = r.value;
  form.requestSubmit();
}));
</script>
<?= $this->endSection() ?>
