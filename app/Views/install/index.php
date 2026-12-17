<!doctype html>
<html lang="id">
<head>
  <?= view('partials/head') ?>
  <title>Pemasangan · PustakaPantau</title>
</head>
<body>
<div class="auth-bg d-flex align-items-start align-items-md-center justify-content-center p-3">
  <div class="card w-100 my-3" style="max-width:760px">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <div class="h4 mb-0"><i class="bi bi-book-half" style="color:var(--orange)"></i> PustakaPantau</div>
          <div class="text-body-secondary small">Pemasangan aplikasi · PHP <?= esc($phpVersion) ?></div>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-theme-toggle aria-label="Ganti tema"><i class="bi bi-moon-stars"></i></button>
      </div>

      <h2 class="h6 text-uppercase text-body-secondary">1. Pemeriksaan sistem</h2>
      <?php $allOk = ! array_filter($req, static fn ($r) => ! $r['ok']); ?>
      <?php if ($allOk): ?>
        <details class="mb-2"><summary class="small"><i class="bi bi-check-circle-fill text-success"></i> Semua <?= count($req) ?> pemeriksaan lolos <span class="text-body-secondary">(klik untuk melihat rincian)</span></summary>
      <?php endif ?>
      <div class="table-responsive mb-2">
        <table class="table table-sm align-middle mb-0">
          <tbody>
          <?php foreach ($req as $r): ?>
            <tr>
              <td style="width:2rem"><?php if ($r['ok']): ?><i class="bi bi-check-circle-fill text-success"></i><?php elseif ($r['critical']): ?><i class="bi bi-x-circle-fill text-danger"></i><?php else: ?><i class="bi bi-exclamation-triangle-fill text-warning"></i><?php endif ?></td>
              <td><?= esc($r['label']) ?></td>
              <td class="small <?= $r['ok'] ? 'text-body-secondary' : ($r['critical'] ? 'text-danger' : 'text-warning-emphasis') ?>"><?= esc($r['detail']) ?></td>
            </tr>
          <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php if ($allOk): ?></details><?php endif ?>

      <?php if ($blocked): ?>
        <div class="alert alert-danger mt-3 mb-0"><i class="bi bi-x-octagon"></i> Perbaiki item bertanda merah, lalu <a href="">muat ulang halaman ini</a>. Formulir muncul setelah semuanya lolos.</div>
      <?php else: ?>
        <hr>
        <form method="post" action="<?= site_url('install') ?>" autocomplete="off">
          <?= csrf_field() ?>
          <h2 class="h6 text-uppercase text-body-secondary">2. Situs</h2>
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label small" for="base_url">Alamat situs (app.baseURL)</label>
              <input class="form-control" id="base_url" name="base_url" value="<?= esc($v['base_url'], 'attr') ?>" required>
              <div class="form-text">Sudah diisi sesuai alamat yang sedang Anda buka. Ubah hanya bila perlu.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label small" for="timezone">Zona waktu</label>
              <select class="form-select" id="timezone" name="timezone">
                <?php foreach (['Asia/Jakarta' => 'WIB (Jakarta)', 'Asia/Makassar' => 'WITA (Makassar)', 'Asia/Jayapura' => 'WIT (Jayapura)'] as $k => $t): ?>
                  <option value="<?= $k ?>" <?= $v['timezone'] === $k ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label small" for="institution">Nama perpustakaan / institusi</label>
              <input class="form-control" id="institution" name="institution" value="<?= esc($v['institution'], 'attr') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small" for="session_minutes">Lama sesi login (menit)</label>
              <input class="form-control" type="number" min="5" max="43200" id="session_minutes" name="session_minutes" value="<?= esc($v['session_minutes'], 'attr') ?>" required aria-describedby="smhelp">
              <div class="form-text" id="smhelp">Keluar otomatis bila tidak aktif. Disimpan di .env.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label small" for="environment">Mode</label>
              <select class="form-select" id="environment" name="environment" aria-describedby="envhelp">
                <option value="production" <?= $v['environment'] === 'production' ? 'selected' : '' ?>>Produksi</option>
                <option value="development" <?= $v['environment'] === 'development' ? 'selected' : '' ?>>Pengembangan</option>
              </select>
              <div class="form-text" id="envhelp">Pengembangan menampilkan detail error.</div>
            </div>
          </div>

          <h2 class="h6 text-uppercase text-body-secondary">3. Database MySQL</h2>
          <div class="row g-3 mb-2">
            <div class="col-md-5"><label class="form-label small" for="db_host">Host</label><input class="form-control" id="db_host" name="db_host" value="<?= esc($v['db_host'], 'attr') ?>" required></div>
            <div class="col-md-3"><label class="form-label small" for="db_port">Port</label><input class="form-control" id="db_port" name="db_port" value="<?= esc($v['db_port'], 'attr') ?>" required inputmode="numeric"></div>
            <div class="col-md-4"><label class="form-label small" for="db_name">Nama database</label><input class="form-control" id="db_name" name="db_name" value="<?= esc($v['db_name'], 'attr') ?>" required></div>
            <div class="col-md-6"><label class="form-label small" for="db_user">Username</label><input class="form-control" id="db_user" name="db_user" value="<?= esc($v['db_user'], 'attr') ?>" required></div>
            <div class="col-md-6"><label class="form-label small" for="db_pass">Kata sandi</label><input class="form-control" type="password" id="db_pass" name="db_pass" autocomplete="new-password"><div class="form-text">Laragon: username <code>root</code>, kata sandi kosong.</div></div>
          </div>
          <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="create_db" name="create_db" value="1" <?= ! empty($v['create_db']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="create_db">Buat database bila belum ada</label>
          </div>

          <h2 class="h6 text-uppercase text-body-secondary">4. Akun superadmin</h2>
          <div class="row g-3 mb-2">
            <div class="col-md-6"><label class="form-label small" for="admin_name">Nama</label><input class="form-control" id="admin_name" name="admin_name" value="<?= esc($v['admin_name'], 'attr') ?>" required></div>
            <div class="col-md-6"><label class="form-label small" for="admin_username">Username</label><input class="form-control" id="admin_username" name="admin_username" value="<?= esc($v['admin_username'], 'attr') ?>" required></div>
            <div class="col-md-12"><label class="form-label small" for="admin_email">Email</label><input class="form-control" type="email" id="admin_email" name="admin_email" value="<?= esc($v['admin_email'], 'attr') ?>" required></div>
            <div class="col-md-6"><label class="form-label small" for="admin_password">Kata sandi (min. 8 karakter)</label><input class="form-control" type="password" id="admin_password" name="admin_password" minlength="8" required autocomplete="new-password"></div>
            <div class="col-md-6"><label class="form-label small" for="admin_confirm">Ulangi kata sandi</label><input class="form-control" type="password" id="admin_confirm" name="admin_confirm" minlength="8" required autocomplete="new-password"></div>
          </div>
          <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="demo" name="demo" value="1" <?= ! empty($v['demo']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="demo">Isi dengan data contoh (untuk mencoba; bisa dihapus nanti)</label>
          </div>
          <button class="btn btn-primary w-100"><i class="bi bi-download"></i> Pasang aplikasi</button>
        </form>
      <?php endif ?>
    </div>
  </div>
</div>
<?= view('partials/foot') ?>
</body>
</html>
