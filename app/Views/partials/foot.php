<div id="overlay" role="status"><div class="spinner"></div><div>Sedang diproses…</div></div>
<?php $flash = array_filter(['success' => session('success'), 'error' => session('error'), 'warning' => session('warning')]); ?>
<?php if ($flash): ?><script type="application/json" id="flash"><?= json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif ?>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>?v=3"></script>
