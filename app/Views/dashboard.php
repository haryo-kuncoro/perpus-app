<?= $this->setData(['title' => 'Dashboard'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <div class="small text-body-secondary me-auto"><span id="status">Memuat data…</span></div>
  <button class="btn btn-sm btn-outline-primary" id="refresh"><i class="bi bi-arrow-clockwise"></i> Muat ulang</button>
</div>

<div class="row g-3 mb-3">
  <?php foreach (['today' => ['Hari ini', 'vs kemarin (jam sama)'], 'month' => ['Bulan ini', 'vs bulan lalu (s.d. tanggal sama)'],
      'lastMonth' => ['Bulan lalu', 'total satu bulan'], 'year' => ['Tahun ini', 'vs tahun lalu (periode sama)'], 'last30' => ['30 hari terakhir', 'vs 30 hari sebelumnya']] as $k => [$label, $sub]): ?>
  <div class="col-6 col-md-4 col-xl col-stat">
    <div class="card stat h-100"><div class="card-body py-3">
      <div class="label"><?= $label ?></div><div class="value" id="c-<?= $k ?>">–</div>
      <div class="small" id="d-<?= $k ?>"></div><div class="label"><?= $sub ?></div>
    </div></div>
  </div>
  <?php endforeach ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-xl-8"><div class="card h-100"><div class="card-header">Bulan ini dan bulan lalu (per tanggal)</div><div class="card-body"><div class="chart-box"><canvas id="ch-compare"></canvas></div></div></div></div>
  <div class="col-xl-4"><div class="card h-100"><div class="card-header">Tahun ini (per bulan)</div><div class="card-body"><div class="chart-box"><canvas id="ch-year"></canvas></div></div></div></div>
  <div class="col-12"><div class="card"><div class="card-header">30 hari terakhir</div><div class="card-body"><div class="chart-box"><canvas id="ch-last30"></canvas></div></div></div></div>
</div>

<div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
  <strong class="me-2"><i class="bi bi-graph-up"></i> Analisis tren</strong>
  <select class="form-select form-select-sm w-auto" id="range" aria-label="Periode">
    <option value="30d">30 hari terakhir</option><option value="this_month">Bulan ini</option><option value="last_month">Bulan lalu</option>
    <option value="this_year">Tahun ini</option><option value="custom">Rentang sendiri</option>
  </select>
  <span id="custom" class="d-none d-flex gap-2"><input type="date" class="form-control form-control-sm" id="from" aria-label="Dari"><input type="date" class="form-control form-control-sm" id="to" aria-label="Sampai"></span>
  <small class="text-body-secondary ms-auto" id="range-info"></small>
</div></div>

<div class="row g-3">
  <?php $mode = setting('composition_chart'); ?>
  <?php foreach (['semester' => 'Perbandingan semester pengunjung', 'prodi' => 'Perbandingan program studi pengunjung'] as $k => $label): ?>
    <?php if ($mode !== $k && $mode !== 'both') continue; ?>
    <div class="<?= $mode === 'both' ? 'col-xl-6' : 'col-12' ?>"><div class="card h-100"><div class="card-header"><?= $label ?></div><div class="card-body">
      <div class="row g-3 align-items-center">
        <div class="col-sm-6"><div class="chart-box" style="height:240px"><canvas id="ch-<?= $k ?>" role="img" aria-label="<?= $label ?>"></canvas></div></div>
        <div class="col-sm-6"><table class="table table-sm mb-0"><tbody id="lg-<?= $k ?>"></tbody></table></div>
      </div>
    </div></div></div>
  <?php endforeach ?>
  <?php foreach (['pagi' => ['Pagi', 'sunrise', 'series-1', 'morning_start', 'afternoon_start'], 'siang' => ['Siang', 'sun', 'series-3', 'afternoon_start', 'night_start'], 'malam' => ['Malam', 'moon-stars', 'series-2', 'night_start', 'morning_start']] as $k => [$label, $icon, $color, $a, $b]): ?>
  <div class="col-md-4"><div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
    <i class="bi bi-<?= $icon ?> fs-1" style="color:var(--<?= $color ?>)"></i>
    <div><div class="small text-body-secondary">Rata-rata <?= $label ?> (<?= sprintf('%02d.00–%02d.00', (int) setting($a), (int) setting($b)) ?>)</div>
    <div class="h3 mb-0"><span id="s-<?= $k ?>">–</span> <small class="fs-6 text-body-secondary">orang/hari</small></div></div>
  </div></div></div>
  <?php endforeach ?>
  <div class="col-xl-6"><div class="card h-100"><div class="card-header">Rata-rata pengunjung per hari</div><div class="card-body"><div class="chart-box"><canvas id="ch-weekday"></canvas></div></div></div></div>
  <div class="col-xl-6"><div class="card h-100"><div class="card-header">Rata-rata per sesi pada tiap hari</div><div class="card-body"><div class="chart-box"><canvas id="ch-session"></canvas></div></div></div></div>
  <div class="col-12"><div class="card"><div class="card-header">Detail rata-rata per hari</div><div class="card-body table-responsive">
    <table class="table table-sm align-middle mb-0"><thead><tr><th>Hari</th><th class="text-end">Jumlah hari</th><th class="text-end">Total</th><th class="text-end">Pagi</th><th class="text-end">Siang</th><th class="text-end">Malam</th><th class="text-end">Rata-rata/hari</th></tr></thead><tbody id="tbl"></tbody></table>
    <div class="small text-body-secondary mt-2">Rata-rata dibagi dengan jumlah hari yang memiliki kunjungan.</div>
  </div></div></div>
  <div class="col-12"><div class="card"><div class="card-header">Tren harian periode terpilih</div><div class="card-body"><div class="chart-box"><canvas id="ch-daily"></canvas></div></div></div></div>
  <div class="col-xl-6"><div class="card h-100"><div class="card-header">Sebaran jam kunjungan (total)</div><div class="card-body"><div class="chart-box"><canvas id="ch-hours"></canvas></div></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card h-100"><div class="card-header">Jenis pengunjung</div><div class="card-body"><div class="chart-box"><canvas id="ch-types"></canvas></div></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card h-100"><div class="card-header">Jenis kelamin</div><div class="card-body"><div class="chart-box"><canvas id="ch-genders"></canvas></div></div></div></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script id="cfg" type="application/json"><?= json_encode(['data' => site_url('dashboard/data'), 'poll' => site_url('dashboard/poll'), 'seconds' => $pollSeconds]) ?></script>
<script src="<?= base_url('assets/js/dashboard.js') ?>?v=3"></script>
<?= $this->endSection() ?>
