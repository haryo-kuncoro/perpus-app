<?= $this->setData(['title' => 'Pratinjau ' . $t['title']])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <div class="me-auto"><strong><?= $total - $bad ?></strong> baris siap diimpor, <strong class="text-danger"><?= $bad ?></strong> bermasalah (dilewati).
      <?php if ($bad): ?><a href="?only=<?= service('request')->getGet('only') === 'error' ? '' : 'error' ?>"><?= service('request')->getGet('only') === 'error' ? 'Tampilkan semua' : 'Lihat yang bermasalah' ?></a><?php endif ?></div>
    <form method="post" action="<?= site_url("import/{$t['key']}/{$token}") ?>" data-confirm="Impor <?= $total - $bad ?> baris?"><?= csrf_field() ?><button class="btn btn-primary" <?= $total === $bad ? 'disabled' : '' ?>><i class="bi bi-check2-all"></i> Impor sekarang</button></form>
    <a class="btn btn-outline-secondary" href="<?= site_url("import/{$t['key']}") ?>">Batal</a>
  </div>
  <div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Baris</th><?php foreach ($t['columns'] as $c): ?><th><?= $c ?></th><?php endforeach ?><th>Keterangan</th></tr></thead><tbody>
    <?php foreach ($page['rows'] as $r): ?>
      <tr class="<?= $r['error'] ? 'table-danger' : '' ?>"><td><?= (int) $r['line'] ?></td>
        <?php foreach ($t['columns'] as $c): ?><td><?= esc($r['data'][$c]) ?></td><?php endforeach ?>
        <td><?= esc($r['error'] ?? $r['note'] ?? 'OK') ?></td></tr>
    <?php endforeach ?>
    </tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
</div></div>
<?= $this->endSection() ?>
