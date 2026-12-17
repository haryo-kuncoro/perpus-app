<!doctype html>
<html lang="id">
<head>
  <?= view('partials/head') ?>
  <title><?= esc($title) ?> · <?= esc(setting('app_name')) ?></title>
</head>
<body>
<div class="auth-bg d-flex align-items-center justify-content-center p-3">
  <div class="card w-100" style="max-width:420px">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <div class="h4 mb-0"><i class="bi bi-book-half" style="color:var(--orange)"></i> <?= esc(setting('app_name')) ?></div>
          <div class="text-body-secondary small">Monitoring Pengunjung · <?= esc(setting('institution')) ?></div>
        </div>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-theme-toggle aria-label="Ganti tema"><i class="bi bi-moon-stars"></i></button>
      </div>
      <?php $open = \App\Libraries\BaseUrl::detect(); $conf = config('App')->baseURL; ?>
      <?php if ($open && \App\Libraries\BaseUrl::authority($open) !== \App\Libraries\BaseUrl::authority($conf)): ?>
        <div class="alert alert-warning small">
          <i class="bi bi-exclamation-triangle"></i> Alamat yang dibuka (<code><?= esc($open) ?></code>) berbeda dengan <code>app.baseURL</code> di <code>.env</code> (<code><?= esc($conf) ?></code>).
          Login akan gagal sampai keduanya disamakan.
        </div>
      <?php endif ?>
      <?= $this->renderSection('content') ?>
    </div>
  </div>
</div>
<?= view('partials/foot') ?>
<script src="<?= base_url('assets/js/auth.js') ?>?v=1"></script>
</body>
</html>
