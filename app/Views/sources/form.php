<?= $this->setData(['title' => $src['id'] ? 'Ubah Sumber Data' : 'Tambah Sumber Data'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php
$v    = static fn (string $k, string $d = '') => esc((string) old($k, $cfg[$k] ?? $d), 'attr');
$type = old('type', $src['type']);
$in   = static function (string $k, string $label, string $col, string $d = '', string $ph = '') use ($v) {
    echo "<div class=\"{$col}\"><label class=\"form-label small\">{$label}</label><input class=\"form-control\" name=\"{$k}\" value=\"" . $v($k, $d) . '" placeholder="' . esc($ph, 'attr') . '"></div>';
};
$sel = static function (string $k, string $label, string $col, array $opts, string $d) use ($v) {
    echo "<div class=\"{$col}\"><label class=\"form-label small\">{$label}</label><select class=\"form-select\" name=\"{$k}\">";
    foreach ($opts as $o => $t) {
        echo '<option value="' . $o . '"' . ($v($k, $d) === (string) $o ? ' selected' : '') . ">{$t}</option>";
    }
    echo '</select></div>';
};
?>
<form method="post" action="<?= site_url('sources/save') ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $src['id'] ?>">
  <div class="card mb-3"><div class="card-header">Umum</div><div class="card-body"><div class="row g-2">
    <div class="col-md-5"><label class="form-label small">Nama sumber</label><input class="form-control" name="name" value="<?= esc(old('name', $src['name']), 'attr') ?>" required></div>
    <div class="col-md-3"><label class="form-label small">Tipe</label><select class="form-select" name="type" id="type"><option value="api">API (HTTP/JSON)</option><option value="database" <?= $type === 'database' ? 'selected' : '' ?>>Database langsung</option></select></div>
    <?php $in('initial_days', 'Tarik awal (hari ke belakang)', 'col-md-2', '30'); $in('overlap_minutes', 'Toleransi terlambat (menit)', 'col-md-2', '5'); ?>
    <div class="col-12 d-flex gap-4 flex-wrap">
      <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="active" name="active" value="1" <?= $src['active'] ? 'checked' : '' ?>><label class="form-check-label" for="active">Aktif</label></div>
      <?php if ($src['cursor_time']): ?><div class="form-check"><input class="form-check-input" type="checkbox" id="rc" name="reset_cursor" value="1"><label class="form-check-label" for="rc">Ulangi dari awal (posisi sekarang: <?= tgl($src['cursor_time']) ?>)</label></div><?php endif ?>
    </div>
  </div></div></div>

  <div class="card mb-3" data-type="api"><div class="card-header">Koneksi API</div><div class="card-body"><div class="row g-2">
    <div class="col-12"><button type="button" class="btn btn-sm btn-outline-primary" id="preset"><i class="bi bi-magic"></i> Isi pemetaan untuk mesin RFID perpustakaan (NIRM, NAMA, CHECKTIME…)</button></div>
    <?php $sel('method', 'Metode', 'col-md-2', ['GET' => 'GET', 'POST' => 'POST'], 'GET'); $in('url', 'URL', 'col-md-10', '', 'https://contoh.ac.id/api/visitors'); ?>
    <?php $sel('auth_type', 'Autentikasi', 'col-md-3', ['none' => 'Tanpa', 'bearer' => 'Bearer token', 'apikey' => 'API key di header', 'basic' => 'Basic (user/sandi)'], 'none'); $in('auth_name', 'Nama header / username', 'col-md-4', '', 'X-API-Key'); ?>
    <div class="col-md-5"><label class="form-label small">Token / kata sandi</label><input type="password" class="form-control" name="auth_secret" autocomplete="new-password" placeholder="<?= ! empty($cfg['auth_secret']) ? 'Tersimpan — kosongkan bila tetap' : '' ?>"></div>
    <div class="col-md-6"><label class="form-label small">Header tambahan (Nama: nilai)</label><textarea class="form-control font-monospace" rows="2" name="headers"><?= esc(old('headers', $cfg['headers'] ?? '')) ?></textarea></div>
    <div class="col-md-6"><label class="form-label small">Parameter tambahan (nama=nilai)</label><textarea class="form-control font-monospace" rows="2" name="query"><?= esc(old('query', $cfg['query'] ?? '')) ?></textarea></div>
    <?php $in('from_param', 'Parameter “dari”', 'col-md-3', 'since'); $in('to_param', 'Parameter “sampai”', 'col-md-3', 'until'); $in('date_format', 'Format waktu (PHP)', 'col-md-3', 'Y-m-d H:i:s'); $in('data_path', 'Path data di JSON', 'col-md-3', 'data', 'mis. data.items'); ?>
    <?php $in('page_param', 'Parameter halaman', 'col-md-3', '', 'page'); $in('limit_param', 'Parameter limit', 'col-md-3', '', 'limit'); $in('limit', 'Jumlah per halaman', 'col-md-3', '100'); ?>
    <div class="col-md-4"><label class="form-label small">Jenis pengunjung bila kosong</label><input class="form-control" name="default_type_api" value="<?= $v('default_type') ?>" placeholder="mis. Mahasiswa"></div>
  </div></div></div>

  <div class="card mb-3" data-type="database"><div class="card-header">Koneksi database</div><div class="card-body"><div class="row g-2">
    <?php $sel('db_driver', 'Jenis', 'col-md-3', ['MySQLi' => 'MySQL / MariaDB', 'Postgre' => 'PostgreSQL'], 'MySQLi'); $in('db_host', 'Host', 'col-md-6', '', '192.168.1.10'); $in('db_port', 'Port', 'col-md-3', '3306'); ?>
    <?php $in('db_name', 'Nama database', 'col-md-4'); $in('db_user', 'Username (disarankan hanya-baca)', 'col-md-4'); ?>
    <div class="col-md-4"><label class="form-label small">Kata sandi</label><input type="password" class="form-control" name="db_pass" autocomplete="new-password" placeholder="<?= ! empty($cfg['db_pass']) ? 'Tersimpan — kosongkan bila tetap' : '' ?>"></div>
    <?php $in('db_table', 'Tabel atau view', 'col-md-6', '', 'v_kunjungan'); ?>
    <div class="col-md-6"><label class="form-label small">Jenis pengunjung bila kosong</label><input class="form-control" name="default_type_database" value="<?= $v('default_type') ?>" placeholder="mis. Mahasiswa"></div>
  </div></div></div>

  <div class="card mb-3"><div class="card-header">Pemetaan field</div><div class="card-body">
    <p class="small text-body-secondary">Isi nama field JSON (boleh bertingkat, mis. <code>member.name</code>) atau nama kolom tabel. Waktu kunjungan wajib; ID unik wajib untuk database. Jam diisi hanya bila tanggal dan jam terpisah.</p>
    <div class="row g-2">
      <?php $defaults = $src['id'] ? [] : ['external_id' => 'id', 'member_code' => 'member_code', 'name' => 'name', 'visited_at' => 'visited_at'];
      foreach (\App\Libraries\SyncService::FIELDS as $k => $label): ?>
        <div class="col-md-4"><label class="form-label small"><?= $label ?></label><input class="form-control font-monospace" name="map_<?= $k ?>" value="<?= esc(old("map_{$k}", $cfg['map'][$k] ?? $defaults[$k] ?? ''), 'attr') ?>"></div>
      <?php endforeach ?>
    </div>
  </div></div>
  <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
  <?php if ($src['id']): ?><button type="button" class="btn btn-accent" id="test" data-url="<?= site_url("sources/{$src['id']}/test") ?>"><i class="bi bi-plug"></i> Uji koneksi (yang tersimpan)</button><?php endif ?>
  <a class="btn btn-outline-secondary" href="<?= site_url('sources') ?>">Kembali</a>
</form>
<pre class="card mt-3 p-3 d-none" id="result" style="max-height:320px;overflow:auto"></pre>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const type = document.getElementById('type');
const sync = () => document.querySelectorAll('[data-type]').forEach((c) => c.classList.toggle('d-none', c.dataset.type !== type.value));
type.addEventListener('change', sync); sync();
document.getElementById('preset').addEventListener('click', () => {
  const set = (name, value) => { document.querySelector(`[name="${name}"]`).value = value; };
  const map = { external_id: '', member_code: 'NIRM', name: 'NAMA', visitor_type: '', gender: 'JENISKELAMIN', semester: 'SEMESTER',
    study_program: 'KETPRODI', class_name: 'KELAS', institution: '', purpose: '', visited_at: 'CHECKTIME', visit_time: '' };
  for (const [field, value] of Object.entries(map)) set('map_' + field, value);
  set('data_path', 'data'); set('from_param', 'since'); set('to_param', ''); set('page_param', ''); set('limit_param', '');
  set('default_type_api', 'Mahasiswa');
  Swal.fire({ toast: true, position: 'top-end', icon: 'success', text: 'Pemetaan diisi. Lengkapi URL dan autentikasi, lalu simpan.', showConfirmButton: false, timer: 4000 });
});
document.getElementById('test')?.addEventListener('click', async (e) => {
  Overlay.show();
  const out = document.getElementById('result');
  try {
    const r = await postJson(e.currentTarget.dataset.url);
    out.classList.remove('d-none');
    out.textContent = r.ok ? JSON.stringify(r.rows, null, 2) : r.message;
    Swal.fire({ icon: r.ok ? (r.warning ? 'warning' : 'success') : 'error', title: r.ok ? 'Koneksi berhasil' : 'Koneksi gagal', text: r.ok ? (r.warning || `Diterima ${r.total} baris; contoh ditampilkan di bawah.`) : r.message, confirmButtonColor: '#6d28d9' });
  } catch (err) {
    Swal.fire({ icon: 'error', text: 'Permintaan gagal: ' + err.message });
  }
  Overlay.hide();
});
</script>
<?= $this->endSection() ?>
