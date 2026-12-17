<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cetak Laporan</title>
  <link href="<?= base_url('assets/css/report.css') ?>?v=2" rel="stylesheet">
  <style>
    body { margin:0; background:#8b90a8; font-family:system-ui,sans-serif; }
    .toolbar { position:sticky; top:0; z-index:5; background:#0f1b4c; color:#fff; padding:10px 16px; display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
    .toolbar button { background:#c2530a; color:#fff; border:0; padding:8px 18px; border-radius:6px; font-weight:600; cursor:pointer; }
    .toolbar button:disabled { opacity:.5; }
    .preview-frame { padding:12px; }
  </style>
</head>
<body>
<div class="toolbar no-print">
  <button id="print" disabled>Cetak / Simpan PDF</button>
  <span id="info">Menyusun halaman…</span>
  <small>Di dialog cetak pilih skala 100% dan margin “Tidak ada/None”<?= $charts ? ', aktifkan “Grafik latar belakang”' : '' ?>.</small>
  <?php if ($cut): ?><small style="color:#ffd9a8">Dibatasi 10.000 baris pertama; persempit periode atau gunakan rekap.</small><?php endif ?>
</div>
<div class="preview-frame"><div id="doc"></div></div>
<script id="data" type="application/json"><?= json_encode(['config' => $config, 'report' => $report, 'charts' => $charts, 'media' => site_url('media')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php if ($charts): ?><script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script src="<?= base_url('assets/js/report-charts.js') ?>?v=1"></script><?php endif ?>
<script src="<?= base_url('assets/js/report-render.js') ?>?v=2"></script>
<script>
(async () => {
  const d = JSON.parse(document.getElementById('data').textContent);
  const src = (part, key) => d.config[part][key] ? d.media + '/' + d.config[part][key] : '';
  if (d.charts) d.report.items = ReportCharts.items(d.charts);
  const n = await ReportRender.render(document.getElementById('doc'), d.config, d.report, src);
  document.getElementById('info').textContent = n + ' halaman';
  const b = document.getElementById('print');
  b.disabled = false;
  b.addEventListener('click', () => window.print());
})();
</script>
</body>
</html>
