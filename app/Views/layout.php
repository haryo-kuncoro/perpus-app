<?php
$user = \App\Libraries\Auth::user();
$seg  = service('uri')->getSegment(1);
$menu = [
    '' => [['', 'speedometer2', 'Dashboard', null], ['live', 'broadcast', 'Live Monitor', 'live.view']],
    'DATA' => [
        ['visits', 'people', 'Data Pengunjung', 'visits.view'], ['members', 'person-vcard', 'Anggota', 'members.view'],
        ['reports', 'file-earmark-bar-graph', 'Laporan', 'reports.view'], ['templates', 'layout-text-window', 'Template Laporan', 'templates.manage'],
    ],
    'SINKRONISASI' => [['sync', 'arrow-repeat', 'Sinkronisasi & Log', 'sync.run'], ['sources', 'hdd-network', 'Sumber Data', 'sources.manage']],
    'SISTEM' => [['users', 'person-gear', 'Pengguna', 'users.manage'], ['roles', 'shield-lock', 'Role & Hak Akses', 'roles.manage'], ['settings', 'gear', 'Pengaturan', 'settings.manage'],
        ['backups', 'database-down', 'Backup Database', 'database.manage'], ['migrations', 'database-up', 'Migrasi Database', 'database.manage'],
        ['audit', 'journal-text', 'Audit Log', 'audit.view']],
];
?><!doctype html>
<html lang="id">
<head>
  <?= view('partials/head') ?>
  <title><?= esc($title ?? 'Dashboard') ?> · <?= esc(setting('app_name')) ?></title>
</head>
<body>
<aside class="sidebar offcanvas-lg offcanvas-start p-3" tabindex="-1" id="sidebar">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="brand"><i class="bi bi-book-half"></i> <?= esc(setting('app_name')) ?></div>
    <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
  </div>
  <div class="small opacity-75 mb-2"><?= esc(setting('institution')) ?></div>
  <nav class="nav flex-column gap-1">
    <?php foreach ($menu as $section => $items): ?>
      <?php $items = array_filter($items, static fn ($i) => $i[3] === null || can($i[3])); if (! $items) continue; ?>
      <?php if ($section !== ''): ?><div class="section"><?= $section ?></div><?php endif ?>
      <?php foreach ($items as [$url, $icon, $label]): ?>
        <a class="nav-link <?= $seg === $url ? 'active' : '' ?>" href="<?= site_url($url) ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a>
      <?php endforeach ?>
    <?php endforeach ?>
  </nav>
</aside>
<div class="main">
  <header class="topbar d-flex align-items-center gap-2 px-3 py-2">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu"><i class="bi bi-list"></i></button>
    <h1 class="h5 mb-0 me-auto text-truncate"><?= esc($title ?? 'Dashboard') ?></h1>
    <button class="btn btn-sm btn-outline-secondary" data-theme-toggle aria-label="Ganti mode gelap/terang"><i class="bi bi-moon-stars"></i></button>
    <div class="dropdown">
      <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <span class="d-none d-sm-inline"><?= esc($user['name']) ?></span></button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item-text small text-body-secondary"><?= esc($user['role_name']) ?></span></li>
        <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person"></i> Profil</a></li>
        <li><button type="button" class="dropdown-item d-none" data-pwa-install><i class="bi bi-download"></i> Pasang aplikasi</button></li>
        <li><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Keluar</button></form></li>
      </ul>
    </div>
  </header>
  <main class="p-3 p-md-4">
    <?php if ($seg !== 'migrations' && can('database.manage') && \App\Libraries\Migrator::pending()): ?>
      <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Struktur database perlu diperbarui. <a class="alert-link" href="<?= site_url('migrations') ?>">Buka Migrasi Database</a></div>
    <?php endif ?><?= $this->renderSection('content') ?></main>
</div>
<?= view('partials/foot') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
