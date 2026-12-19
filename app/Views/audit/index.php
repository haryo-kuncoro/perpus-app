<?= $this->setData(['title' => 'Audit Log'])->extend('layout') ?>
<?= $this->section('content') ?>
<div class="card mb-3"><div class="card-body">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-6 col-md-2"><label class="form-label small" for="af">Dari</label><input type="date" class="form-control" id="af" name="from" value="<?= esc($f['from'], 'attr') ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="at">Sampai</label><input type="date" class="form-control" id="at" name="to" value="<?= esc($f['to'], 'attr') ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="ac">Kategori</label><select class="form-select" id="ac" name="category"><option value="">Semua</option>
      <?php foreach ($categories as $k => $l): ?><option value="<?= esc($k, 'attr') ?>" <?= $f['category'] === $k ? 'selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="as">Status</label><select class="form-select" id="as" name="status">
      <option value="">Semua</option><option value="ok" <?= $f['status'] === 'ok' ? 'selected' : '' ?>>Berhasil</option><option value="fail" <?= $f['status'] === 'fail' ? 'selected' : '' ?>>Gagal</option></select></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="au">Pengguna</label><input type="text" class="form-control" id="au" name="user" value="<?= esc($f['user'], 'attr') ?>" placeholder="username"></div>
    <div class="col-6 col-md-2"><label class="form-label small" for="ai">Alamat IP</label><input type="text" class="form-control" id="ai" name="ip" value="<?= esc($f['ip'], 'attr') ?>"></div>
    <div class="col-12 col-md-6"><label class="form-label small" for="aq">Cari ringkasan / aksi / ID</label><input type="search" class="form-control" id="aq" name="q" value="<?= esc($f['q'], 'attr') ?>"></div>
    <div class="col-12 col-md-6 d-flex gap-2 justify-content-md-end">
      <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
      <a class="btn btn-outline-secondary" href="<?= site_url('audit') ?>">Atur ulang</a>
      <a class="btn btn-outline-primary" data-no-overlay href="<?= site_url('audit/export') . '?' . esc(http_build_query(array_filter($f)), 'url') ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
    </div>
  </form>
</div></div>
<div class="card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Kategori</th><th>Ringkasan</th><th>Status</th><th>IP</th><th></th></tr></thead><tbody>
  <?php foreach ($page['rows'] as $r): ?>
    <tr>
      <td class="text-nowrap small"><?= esc(tgl($r['created_at'])) ?></td>
      <td class="text-nowrap"><?= esc($r['username'] ?? '—') ?></td>
      <td><span class="badge text-bg-secondary"><?= esc($categories[$r['category']] ?? $r['category']) ?></span><div class="small text-body-secondary font-monospace"><?= esc($r['action']) ?></div></td>
      <td><?= esc($r['summary']) ?></td>
      <td><?= $r['status'] === 'ok' ? '<span class="badge text-bg-success">Berhasil</span>' : '<span class="badge text-bg-danger">Gagal</span>' ?></td>
      <td class="small font-monospace"><?= esc($r['ip'] ?? '—') ?></td>
      <td class="text-end"><?php if ($r['details']): ?><button type="button" class="btn btn-sm btn-outline-primary" data-audit="<?= (int) $r['id'] ?>" aria-label="Lihat rincian"><i class="bi bi-eye"></i></button><?php endif ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (! $page['rows']): ?><tr><td colspan="7" class="text-center text-body-secondary py-4">Tidak ada catatan pada filter ini.</td></tr><?php endif ?>
  </tbody></table></div>
  <?= view('partials/pagination', ['page' => $page]) ?>
  <p class="small text-body-secondary mt-3 mb-0">Catatan bersifat hanya-baca: tidak bisa diubah atau dihapus dari aplikasi. Kata sandi, token, dan kunci tidak pernah disimpan.
    <?= $keep > 0 ? "Catatan lebih dari {$keep} hari dihapus otomatis (atur di Pengaturan)." : 'Catatan disimpan selamanya.' ?> Total tersimpan: <?= number_format($total, 0, ',', '.') ?>.
    Restore database mengembalikan audit log ke isi backup tersebut.</p>
</div></div>
<div class="modal fade" id="auditModal" tabindex="-1" aria-labelledby="auditTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title fs-5" id="auditTitle">Rincian catatan</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
  <div class="modal-body"><dl class="row small mb-3" id="auditMeta"></dl><div id="auditBody"></div></div>
</div></div></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
  const modal = new bootstrap.Modal(document.getElementById('auditModal'));
  const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  const fmt = (v) => (v === null || v === undefined ? '∅' : typeof v === 'object' ? JSON.stringify(v, null, 1) : String(v));
  const block = (title, obj) => {
    const wrap = el('div', 'mb-3'); wrap.append(el('h3', 'fs-6', title));
    const t = el('table', 'table table-sm table-bordered mb-0 small'); const tb = el('tbody');
    Object.entries(obj).forEach(([k, v]) => {
      const tr = el('tr'); tr.append(el('th', 'text-nowrap', k));
      if (Array.isArray(v) && v.length === 2 && title === 'Perubahan') { tr.append(el('td', 'font-monospace text-break', fmt(v[0])), el('td', 'font-monospace text-break', fmt(v[1]))); }
      else { const td = el('td', 'font-monospace text-break', fmt(v)); if (title === 'Perubahan') td.colSpan = 2; td.style.whiteSpace = 'pre-wrap'; tr.append(td); }
      tb.append(tr);
    });
    if (title === 'Perubahan') { const h = el('thead'); const hr = el('tr'); ['Kolom', 'Sebelum', 'Sesudah'].forEach((x) => hr.append(el('th', '', x))); h.append(hr); t.append(h); }
    t.append(tb); wrap.append(t); return wrap;
  };
  document.querySelectorAll('[data-audit]').forEach((b) => b.addEventListener('click', async () => {
    const res = await fetch(`<?= site_url('audit') ?>/${b.dataset.audit}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    if (!res.ok) { Swal.fire({ icon: 'error', title: 'Gagal memuat rincian' }); return; }
    const d = await res.json();
    const meta = document.getElementById('auditMeta'); meta.replaceChildren();
    [['Waktu', d.created_at], ['Pengguna', d.username || '—'], ['Aksi', d.action], ['Status', d.status === 'ok' ? 'Berhasil' : 'Gagal'], ['Entitas', [d.entity, d.entity_id].filter(Boolean).join(' #') || '—'], ['IP', d.ip || '—'], ['Perangkat', d.user_agent || '—'], ['Ringkasan', d.summary]]
      .forEach(([k, v]) => { meta.append(el('dt', 'col-sm-3', k), el('dd', 'col-sm-9 text-break', v)); });
    const body = document.getElementById('auditBody'); body.replaceChildren();
    const x = d.details || {};
    [['changes', 'Perubahan'], ['before', 'Sebelum'], ['after', 'Sesudah'], ['meta', 'Keterangan']].forEach(([k, t]) => { if (x[k] && Object.keys(x[k]).length) body.append(block(t, x[k])); });
    modal.show();
  }));
})();
</script>
<?= $this->endSection() ?>
