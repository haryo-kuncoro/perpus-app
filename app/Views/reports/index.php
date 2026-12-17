<?= $this->setData(['title' => 'Laporan Pengunjung'])->extend('layout') ?>
<?= $this->section('content') ?>
<?php $qs = esc('?' . http_build_query($f), 'attr'); ?>
<div class="card mb-3"><div class="card-body">
  <form class="row g-2 align-items-end" method="get">
    <div class="col-md-2"><label class="form-label small">Jenis laporan</label><select class="form-select" name="mode"><?php foreach (\App\Controllers\ReportController::MODES as $k => $v): ?><option value="<?= $k ?>" <?= $f['mode'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Dari</label><input type="date" class="form-control" name="from" value="<?= $f['from'] ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Sampai</label><input type="date" class="form-control" name="to" value="<?= $f['to'] ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Pengunjung</label><select class="form-select" name="type"><option value="">Semua</option><?php foreach ($types as $t): ?><option <?= $f['type'] === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach ?></select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Sesi</label><select class="form-select" name="session"><option value="">Semua</option><?php foreach (['pagi', 'siang', 'malam'] as $s): ?><option value="<?= $s ?>" <?= $f['session'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Tampilkan</button></div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <strong class="me-auto"><?= number_format($total, 0, ',', '.') ?> kunjungan</strong>
    <?php if (can('reports.export')): ?>
      <form id="print-form" class="d-flex flex-wrap gap-2" method="get" action="<?= site_url('reports/print') ?>" target="_blank">
        <?php foreach ($f as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= esc($v, 'attr') ?>"><?php endforeach ?>
        <div class="btn-group btn-group-sm" role="group" aria-label="Cetak berdasarkan">
          <input type="radio" class="btn-check" name="kind" id="kind-table" value="table" checked><label class="btn btn-outline-primary" for="kind-table"><i class="bi bi-table"></i> Tabel laporan</label>
          <input type="radio" class="btn-check" name="kind" id="kind-charts" value="charts"><label class="btn btn-outline-primary" for="kind-charts"><i class="bi bi-bar-chart-line"></i> Grafik</label>
        </div>
        <select class="form-select form-select-sm w-auto" name="template" aria-label="Template (header, footer, kertas)"><?php foreach ($templates as $t): ?><option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select>
        <button class="btn btn-sm btn-accent text-nowrap"><i class="bi bi-printer"></i> Cetak / PDF</button>
      </form>
      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('reports/export') . $qs ?>" data-no-overlay><i class="bi bi-file-earmark-excel"></i> Excel</a>
    <?php endif ?>
  </div>
  <?php if (can('reports.export')): ?>
  <fieldset id="chart-picker" class="border rounded p-3 mb-3 d-none">
    <legend class="float-none w-auto fs-6 px-2 mb-0">Grafik yang dicetak</legend>
    <div class="row g-2">
      <?php foreach ($charts as $id => $label): ?>
        <div class="col-sm-6 col-lg-4"><div class="form-check">
          <input class="form-check-input" type="checkbox" name="charts[]" value="<?= $id ?>" id="ch-<?= $id ?>" form="print-form" <?= in_array($id, $checked, true) ? 'checked' : '' ?>>
          <label class="form-check-label" for="ch-<?= $id ?>"><?= esc($label) ?></label>
        </div></div>
      <?php endforeach ?>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-pick="all">Pilih semua</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-pick="none">Kosongkan</button>
    </div>
    <p class="small text-body-secondary mb-0 mt-2">Grafik memakai periode <b><?= tgl($f['from'], false) ?></b> s.d. <b><?= tgl($f['to'], false) ?></b>; filter jenis pengunjung dan sesi tidak berlaku.
      Grafik “30 hari terakhir”, “Bulan ini dan bulan lalu”, “Tahun ini” serta angka ringkas selalu dihitung per tanggal cetak. Header, footer, kertas, dan margin mengikuti template yang dipilih.</p>
  </fieldset>
  <?php endif ?>
  <div class="table-responsive"><table class="table table-hover table-sm align-middle mb-0">
    <thead><tr><?php foreach ($columns as $c): ?><th><?= esc($c) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($page['rows'] as $r): ?><tr><?php foreach ($r as $v): ?><td><?= esc($v) ?></td><?php endforeach ?></tr><?php endforeach ?>
    </tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?php if (can('reports.export')): ?>
<script>
(function () {
  var form = document.getElementById('print-form'), picker = document.getElementById('chart-picker');
  if (!form || !picker) return;
  var boxes = function () { return picker.querySelectorAll('input[type=checkbox]'); };
  var kind = function () { return form.querySelector('input[name=kind]:checked').value; };
  var sync = function () { picker.classList.toggle('d-none', kind() !== 'charts'); };
  form.querySelectorAll('input[name=kind]').forEach(function (r) { r.addEventListener('change', sync); });
  picker.querySelectorAll('[data-pick]').forEach(function (b) {
    b.addEventListener('click', function () { var on = b.dataset.pick === 'all'; boxes().forEach(function (c) { c.checked = on; }); });
  });
  form.addEventListener('submit', function (e) {
    if (kind() === 'charts' && !picker.querySelector('input:checked')) {
      e.preventDefault();
      Swal.fire({ icon: 'warning', title: 'Pilih grafik', text: 'Centang minimal satu grafik yang akan dicetak.' });
    }
  });
  sync();
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
