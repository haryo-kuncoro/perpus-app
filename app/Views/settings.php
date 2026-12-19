<?= $this->setData(['title' => 'Pengaturan'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php $v = static fn (string $k) => esc((string) old($k, $s[$k]), 'attr'); $days = explode(',', $s['service_days']); ?>
<form method="post" action="<?= site_url('settings') ?>">
<?= csrf_field() ?>
<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Aplikasi</div><div class="card-body"><div class="row g-2">
    <div class="col-md-6"><label class="form-label small">Nama aplikasi</label><input class="form-control" name="app_name" value="<?= $v('app_name') ?>"></div>
    <div class="col-md-6"><label class="form-label small">Nama lembaga</label><input class="form-control" name="institution" value="<?= $v('institution') ?>"></div>
    <div class="col-md-6"><label class="form-label small">Data per halaman</label><input type="number" class="form-control" name="per_page" min="5" max="200" value="<?= $v('per_page') ?>"></div>
  </div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Pengambilan data otomatis</div><div class="card-body"><div class="row g-2">
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="se" name="sync_enabled" value="1" <?= $s['sync_enabled'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="se">Aktifkan sinkronisasi otomatis</label></div></div>
    <div class="col-6"><label class="form-label small">Ambil data API/database setiap</label><input type="number" min="1" class="form-control" name="sync_every" value="<?= $v('sync_every') ?>"></div>
    <div class="col-6"><label class="form-label small">Satuan</label><select class="form-select" name="sync_unit"><option value="minute">Menit</option><option value="hour" <?= $s['sync_unit'] === 'hour' ? 'selected' : '' ?>>Jam</option></select></div>
    <div class="col-6"><label class="form-label small">Dashboard memeriksa data tiap (detik)</label><input type="number" min="15" max="3600" class="form-control" name="poll_seconds" value="<?= $v('poll_seconds') ?>"></div>
    <div class="col-12 small text-body-secondary">Agar tetap berjalan saat tidak ada yang membuka dashboard, pasang cron setiap menit: <code>php spark sync:run</code></div>
  </div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Sesi & hari layanan</div><div class="card-body"><div class="row g-2">
    <?php foreach (['morning_start' => 'Pagi mulai jam', 'afternoon_start' => 'Siang mulai jam', 'night_start' => 'Malam mulai jam'] as $k => $l): ?>
      <div class="col-4"><label class="form-label small"><?= $l ?></label><input type="number" min="0" max="23" class="form-control" name="<?= $k ?>" value="<?= $v($k) ?>"></div>
    <?php endforeach ?>
    <div class="col-12"><label class="form-label small d-block">Hari layanan</label>
      <?php foreach (\App\Libraries\VisitStats::DAYS as $n => $d): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="service_days[]" value="<?= $n ?>" id="d<?= $n ?>" <?= in_array((string) $n, $days, true) ? 'checked' : '' ?>><label class="form-check-label" for="d<?= $n ?>"><?= $d ?></label></div><?php endforeach ?>
    </div>
  </div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-shield-lock"></i> Keamanan login</div><div class="card-body"><div class="row g-2">
    <?php $envSec = (int) (\App\Libraries\Installer::currentEnv()['session.expiration'] ?? 7200); ?>
    <div class="col-md-7"><label class="form-label small" for="sm">Lama sesi login (menit tanpa aktivitas)</label>
      <input type="number" min="5" max="43200" class="form-control" id="sm" name="session_minutes" value="<?= $v('session_minutes') ?>" placeholder="<?= intdiv($envSec, 60) ?> (dari .env)" aria-describedby="smh"></div>
    <div class="col-12 small text-body-secondary" id="smh">Pengguna otomatis keluar bila tidak ada aktivitas selama waktu ini (5–43200 menit; 1440 = 1 hari).
      Kosongkan untuk mengikuti <code>session.expiration</code> di <code>.env</code> (saat ini <?= intdiv($envSec, 60) ?> menit). Berlaku mulai permintaan berikutnya.
      Halaman <b>Dashboard</b> dan <b>Live Monitor</b> yang dibiarkan terbuka dianggap aktivitas, jadi layar lobi tidak ikut keluar.</div>
    <div class="col-md-7 mt-2"><label class="form-label small" for="akd">Simpan audit log (hari)</label>
      <input type="number" min="0" max="3650" class="form-control" id="akd" name="audit_keep_days" value="<?= $v('audit_keep_days') ?>" aria-describedby="akh"></div>
    <div class="col-12 small text-body-secondary" id="akh">Catatan audit yang lebih lama dari ini dihapus otomatis (30–3650 hari). Isi <b>0</b> untuk menyimpan selamanya.</div>
  </div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-broadcast"></i> Live monitor</div><div class="card-body"><div class="row g-2">
    <div class="col-6"><label class="form-label small" for="lps">Ambil data API tiap (detik)</label><input type="number" min="0" max="3600" class="form-control" id="lps" name="live_pull_seconds" value="<?= $v('live_pull_seconds') ?>"></div>
    <div class="col-6"><label class="form-label small" for="lpo">Layar memeriksa tiap (detik)</label><input type="number" min="2" max="60" class="form-control" id="lpo" name="live_poll_seconds" value="<?= $v('live_poll_seconds') ?>"></div>
    <div class="col-6"><label class="form-label small" for="lsh">Tampil per orang (detik)</label><input type="number" min="3" max="60" class="form-control" id="lsh" name="live_show_seconds" value="<?= $v('live_show_seconds') ?>"></div>
    <div class="col-6"><label class="form-label small" for="lma">Check-in lebih lama dari (menit)</label><input type="number" min="1" max="1440" class="form-control" id="lma" name="live_max_age" value="<?= $v('live_max_age') ?>"></div>
    <div class="col-12 small text-body-secondary">Isi 0 pada "Ambil data API" untuk mematikan penarikan oleh live monitor (layar tetap menampilkan data yang masuk lewat sinkronisasi biasa). Check-in yang lebih lama dari batas menit tidak ditampilkan bergantian, hanya masuk riwayat.</div>
  </div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header">Email SMTP (lupa kata sandi)</div><div class="card-body"><div class="row g-2">
    <div class="col-md-8"><label class="form-label small">Host SMTP</label><input class="form-control" name="smtp_host" value="<?= $v('smtp_host') ?>" placeholder="smtp.gmail.com"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Port</label><input class="form-control" name="smtp_port" value="<?= $v('smtp_port') ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Enkripsi</label><select class="form-select" name="smtp_crypto"><?php foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => '—'] as $k => $l): ?><option value="<?= $k ?>" <?= $s['smtp_crypto'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
    <div class="col-md-6"><label class="form-label small">Username</label><input class="form-control" name="smtp_user" value="<?= $v('smtp_user') ?>" autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label small">Kata sandi</label><input type="password" class="form-control" name="smtp_pass" autocomplete="new-password" placeholder="<?= $s['smtp_pass'] ? 'Tersimpan — kosongkan bila tetap' : '' ?>"></div>
    <div class="col-md-6"><label class="form-label small">Email pengirim</label><input type="email" class="form-control" name="mail_from" value="<?= $v('mail_from') ?>"></div>
    <div class="col-md-6"><label class="form-label small">Nama pengirim</label><input class="form-control" name="mail_from_name" value="<?= $v('mail_from_name') ?>"></div>
  </div></div></div></div>
</div>
<div class="row g-3 mt-0">
  <div class="col-lg-6"><div class="card"><div class="card-header">Grafik donat di dashboard</div><div class="card-body">
    <label class="form-label small" for="composition_chart">Perbandingan pengunjung berdasarkan</label>
    <select class="form-select" name="composition_chart" id="composition_chart">
      <?php foreach (['semester' => 'Semester', 'prodi' => 'Program studi', 'both' => 'Semester dan program studi (dua grafik terpisah)', 'none' => 'Tidak ditampilkan'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $s['composition_chart'] === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach ?>
    </select>
  </div></div></div>
</div>
<button class="btn btn-primary mt-3"><i class="bi bi-save"></i> Simpan pengaturan</button>
</form>
<form method="post" action="<?= site_url('settings/mail-test') ?>" class="mt-2"><?= csrf_field() ?><button class="btn btn-outline-primary"><i class="bi bi-envelope-check"></i> Kirim email uji ke akun saya (simpan dulu)</button></form>
<?= $this->endSection() ?>
