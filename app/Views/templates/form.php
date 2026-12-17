<?= $this->setData(['title' => $tpl['id'] ? 'Ubah Template' : 'Template Baru'])->extend('layout') ?>
<?= $this->section('content') ?>
<link href="<?= base_url('assets/css/report.css') ?>?v=2" rel="stylesheet">
<div class="row g-3">
<div class="col-xl-6">
<form method="post" action="<?= site_url('templates/save') ?>" enctype="multipart/form-data" id="tpl">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $tpl['id'] ?>">
  <div class="card mb-3"><div class="card-header">Umum</div><div class="card-body"><div class="row g-2">
    <div class="col-12"><label class="form-label small">Nama template</label><input class="form-control" name="name" value="<?= esc(old('name', $tpl['name']), 'attr') ?>" required></div>
    <div class="col-6"><label class="form-label small">Kertas</label><select class="form-select" name="config[paper]"><?php foreach (\App\Libraries\ReportTemplate::PAPERS as $k => [$w, $h]): ?><option value="<?= $k ?>" <?= $config['paper'] === $k ? 'selected' : '' ?>><?= "{$k} ({$w}×{$h} mm)" ?></option><?php endforeach ?></select></div>
    <div class="col-6"><label class="form-label small">Orientasi</label><select class="form-select" name="config[orientation]"><option value="portrait">Tegak</option><option value="landscape" <?= $config['orientation'] === 'landscape' ? 'selected' : '' ?>>Mendatar</option></select></div>
    <?php foreach (['margin_top' => 'Margin atas', 'margin_bottom' => 'Margin bawah', 'margin_left' => 'Margin kiri', 'margin_right' => 'Margin kanan'] as $k => $l): ?>
      <div class="col-6 col-md-3"><label class="form-label small"><?= $l ?> (mm)</label><input type="number" step="0.5" min="0" max="50" class="form-control" name="config[<?= $k ?>]" value="<?= $config[$k] ?>"></div>
    <?php endforeach ?>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="pn" name="config[page_number]" value="1" <?= $config['page_number'] ? 'checked' : '' ?>><label class="form-check-label" for="pn">Nomor halaman</label></div></div>
  </div></div></div>

  <?php foreach (['header' => 'Header', 'footer' => 'Footer'] as $part => $label): $c = $config[$part]; ?>
  <div class="card mb-3" data-part="<?= $part ?>"><div class="card-header"><?= $label ?></div><div class="card-body"><div class="row g-2">
    <div class="col-md-5"><label class="form-label small">Bentuk</label><select class="form-select" name="config[<?= $part ?>][mode]" data-mode><?php foreach (\App\Libraries\ReportTemplate::MODES as $k => $v): ?><option value="<?= $k ?>" <?= $c['mode'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-md-4" data-for="text logo logo_text"><label class="form-label small">Perataan</label><select class="form-select" name="config[<?= $part ?>][align]"><?php foreach (['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'] as $k => $v): ?><option value="<?= $k ?>" <?= $c['align'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><label class="form-label small">Jarak ke isi (mm)</label><input type="number" step="0.5" min="0" max="60" class="form-control" name="config[<?= $part ?>][gap]" value="<?= $c['gap'] ?>"></div>
    <div class="col-12" data-for="text logo_text"><label class="form-label small">Baris 1 (judul)</label><input class="form-control mb-2" name="config[<?= $part ?>][title]" value="<?= esc($c['title'], 'attr') ?>">
      <label class="form-label small">Baris 2</label><input class="form-control mb-2" name="config[<?= $part ?>][subtitle]" value="<?= esc($c['subtitle'], 'attr') ?>">
      <label class="form-label small">Keterangan / alamat</label><textarea class="form-control" rows="2" name="config[<?= $part ?>][note]"><?= esc($c['note']) ?></textarea></div>
    <?php foreach (['logo' => ['Logo', 'logo logo_text'], 'image' => ['Gambar penuh', 'image']] as $key => [$fl, $for]): ?>
      <div class="col-md-8" data-for="<?= $for ?>"><label class="form-label small"><?= $fl ?> (PNG/JPG/WEBP, maks 4 MB)</label>
        <input type="file" class="form-control" name="<?= "{$part}_{$key}" ?>" accept="image/png,image/jpeg,image/webp" data-file="<?= "{$part}.{$key}" ?>">
        <?php if ($c[$key]): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_<?= "{$part}_{$key}" ?>" value="1" id="rm<?= $part . $key ?>" data-remove="<?= "{$part}.{$key}" ?>"><label class="form-check-label small" for="rm<?= $part . $key ?>">Hapus gambar tersimpan</label></div><?php endif ?>
      </div>
    <?php endforeach ?>
    <div class="col-md-4" data-for="logo logo_text"><label class="form-label small">Tinggi logo (mm)</label><input type="number" min="5" max="60" class="form-control" name="config[<?= $part ?>][logo_height]" value="<?= $c['logo_height'] ?>"></div>
    <div class="col-12" data-for="image"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="bl<?= $part ?>" name="config[<?= $part ?>][borderless]" value="1" <?= $c['borderless'] ? 'checked' : '' ?>><label class="form-check-label" for="bl<?= $part ?>">Tanpa border (borderless): gambar menempel ke tepi kertas</label></div></div>
    <div class="col-12" data-for="text logo logo_text"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="ln<?= $part ?>" name="config[<?= $part ?>][line]" value="1" <?= $c['line'] ? 'checked' : '' ?>><label class="form-check-label" for="ln<?= $part ?>">Garis pemisah</label></div></div>
  </div></div></div>
  <?php endforeach ?>

  <div class="card mb-3"><div class="card-header">Tanda tangan</div><div class="card-body"><div class="row g-2">
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="sg" name="config[sign_show]" value="1" <?= $config['sign_show'] ? 'checked' : '' ?>><label class="form-check-label" for="sg">Tampilkan blok tanda tangan</label></div></div>
    <?php foreach (['sign_place' => 'Tempat', 'sign_title' => 'Jabatan', 'sign_name' => 'Nama', 'sign_id' => 'NIP/NIDN'] as $k => $l): ?>
      <div class="col-md-6"><label class="form-label small"><?= $l ?></label><input class="form-control" name="config[<?= $k ?>]" value="<?= esc($config[$k], 'attr') ?>"></div>
    <?php endforeach ?>
  </div></div></div>
  <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan template</button> <a class="btn btn-outline-secondary" href="<?= site_url('templates') ?>">Kembali</a>
</form>
</div>
<div class="col-xl-6"><div class="position-sticky" style="top:70px">
  <div class="small text-body-secondary mb-1">Pratinjau langsung (ukuran kertas asli, diperkecil)</div>
  <div class="preview-frame"><div id="doc"></div></div>
</div></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script id="data" type="application/json"><?= json_encode(['config' => $config, 'media' => site_url('media')], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= base_url('assets/js/report-render.js') ?>?v=2"></script>
<script src="<?= base_url('assets/js/template-editor.js') ?>?v=1"></script>
<?= $this->endSection() ?>
