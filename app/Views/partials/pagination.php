<?php
$q    = service('request')->getGet() ?? [];
$link = static fn (int $n) => esc('?' . http_build_query(array_merge($q, [$page['param'] => $n])), 'attr');
$nums = array_unique(array_filter([1, $page['page'] - 2, $page['page'] - 1, $page['page'], $page['page'] + 1, $page['page'] + 2, $page['pages']],
    static fn ($n) => $n >= 1 && $n <= $page['pages']));
sort($nums);
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mt-3">
  <small class="text-body-secondary">
    <?= $page['total'] ? 'Menampilkan ' . ($page['offset'] + 1) . '–' . ($page['offset'] + count($page['rows'])) . ' dari ' . number_format($page['total'], 0, ',', '.') : 'Belum ada data' ?>
  </small>
  <nav aria-label="Halaman"><ul class="pagination pagination-sm">
    <li class="page-item <?= $page['page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $link(max(1, $page['page'] - 1)) ?>">‹</a></li>
    <?php $prev = 0; foreach ($nums as $n): ?>
      <?php if ($n - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; $prev = $n ?>
      <li class="page-item <?= $n === $page['page'] ? 'active' : '' ?>"><a class="page-link" href="<?= $link($n) ?>"><?= $n ?></a></li>
    <?php endforeach ?>
    <li class="page-item <?= $page['page'] >= $page['pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= $link(min($page['pages'], $page['page'] + 1)) ?>">›</a></li>
  </ul></nav>
</div>
