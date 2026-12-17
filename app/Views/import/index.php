<?= $this->setData(['title' => $t['title']])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card" style="max-width:720px"><div class="card-body">
  <ol class="small">
    <li>Unduh <a href="<?= site_url("import/{$t['key']}/template") ?>" data-no-overlay><i class="bi bi-download"></i> template Excel</a> lalu isi. Kolom: <code><?= implode(', ', $t['columns']) ?></code>.</li>
    <?php if ($t['key'] === 'visits'): ?><li>Untuk anggota terdaftar cukup isi <code>kode_anggota</code>, <code>tanggal</code> (2026-12-31 atau 31/12/2026), dan <code>jam</code> (09:30).</li><?php else: ?><li>Kode yang sudah ada akan diperbarui.</li><?php endif ?>
    <li>Unggah, periksa pratinjau, lalu konfirmasi.</li>
  </ol>
  <form method="post" action="<?= site_url("import/{$t['key']}/upload") ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input class="form-control mb-3" type="file" name="file" accept=".xlsx,.csv" required aria-label="Berkas">
    <button class="btn btn-primary"><i class="bi bi-upload"></i> Unggah & pratinjau</button>
    <a class="btn btn-outline-secondary" href="<?= site_url($t['back']) ?>">Kembali</a>
  </form>
</div></div>
<?= $this->endSection() ?>
