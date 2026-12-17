(function () {
  const cfg = JSON.parse(document.getElementById('cfg').textContent);
  const $ = (id) => document.getElementById(id);
  const fmt = (n) => Number(n).toLocaleString('id-ID');
  const charts = {};
  let last = null, busy = false, seq = 0, quiet = false;

  const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();

  function draw(id, type, labels, datasets, extra = {}) {
    const round = type === 'bar';
    datasets.forEach((d) => {
      if (round) Object.assign(d, { borderRadius: 4, maxBarThickness: 28 }, extra.stacked ? { borderWidth: 1, borderColor: css('--surface') } : {});
      if (type === 'line') Object.assign(d, { borderWidth: 2, tension: .25, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 5, backgroundColor: d.borderColor });
    });
    const donut = type === 'doughnut';
    const horizontal = extra.horizontal;
    const options = {
      animation: !quiet,
      responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
      interaction: donut ? {} : { mode: 'index', intersect: false },
      plugins: {
        legend: { display: datasets.length > 1 || donut, position: donut ? 'bottom' : 'top', labels: { color: css('--ink-2'), boxWidth: 12 } }
      },
      scales: donut ? {} : {
        x: { stacked: !!extra.stacked, grid: { display: !!horizontal, color: css('--grid') }, ticks: { color: css('--ink-2'), maxRotation: 0, autoSkip: true, precision: 0 } },
        y: { stacked: !!extra.stacked, beginAtZero: true, grid: { display: !horizontal, color: css('--grid') }, ticks: { color: css('--ink-2'), precision: 0 } }
      }
    };
    if (charts[id]) charts[id].destroy();
    charts[id] = new Chart($(id), { type, data: { labels, datasets }, options });
  }

  // Palet kategorikal tervalidasi, urutannya tetap
  const PALETTE = {
    light: ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'],
    dark: ['#338ced', '#e76624', '#00a888', '#d28e05', '#e24d8b', '#0aac23', '#9887ef', '#eb6263']
  };

  function composition(key, { items, blank }) {
    if (!$('ch-' + key)) return;
    const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const color = (i) => i.slot === -1 ? '#8b90a8' : PALETTE[dark ? 'dark' : 'light'][i.slot];
    const total = items.reduce((n, i) => n + i.value, 0);
    if (charts['ch-' + key]) charts['ch-' + key].destroy();
    charts['ch-' + key] = new Chart($('ch-' + key), {
      type: 'doughnut',
      data: { labels: items.map((i) => i.label), datasets: [{ data: items.map((i) => i.value), backgroundColor: items.map(color), borderColor: css('--surface'), borderWidth: 2 }] },
      options: { animation: !quiet, responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { display: false } } }
    });
    const body = $('lg-' + key);
    body.textContent = '';
    if (!items.length) {
      body.insertRow().insertCell().textContent = 'Belum ada data pada periode ini.';
    }
    for (const i of items) {
      const tr = body.insertRow();
      const name = tr.insertCell();
      const dot = document.createElement('span');
      dot.style.cssText = `display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:6px;background:${color(i)}`;
      name.append(dot, i.label);
      for (const text of [fmt(i.value), Math.round(i.value / total * 100) + '%']) {
        const td = tr.insertCell(); td.textContent = text; td.className = 'text-end';
      }
    }
    if (blank) {
      const td = body.insertRow().insertCell();
      td.colSpan = 3;
      td.className = 'small text-body-secondary border-0';
      td.textContent = `${fmt(blank)} kunjungan tanpa data ${key === 'prodi' ? 'program studi' : 'semester'} tidak dihitung.`;
    }
  }

  function render(d) {
    last = d;
    for (const [k, [now, before]] of Object.entries(d.cards)) {
      $('c-' + k).textContent = fmt(now);
      const el = $('d-' + k);
      if (before === null || before === 0) { el.textContent = before === 0 ? 'Belum ada pembanding' : ' '; el.className = 'small text-body-secondary'; continue; }
      const p = Math.round((now - before) / before * 100);
      el.innerHTML = `<i class="bi bi-arrow-${p >= 0 ? 'up' : 'down'}-right"></i> ${Math.abs(p)}% ${p >= 0 ? 'naik' : 'turun'}`;
      el.className = 'small ' + (p >= 0 ? 'text-success' : 'text-danger');
    }
    const s1 = css('--series-1'), s2 = css('--series-2'), s3 = css('--series-3'), t = d.trend;
    draw('ch-compare', 'line', d.compare.labels, [
      { label: 'Bulan ini', data: d.compare.current, borderColor: s1 }, { label: 'Bulan lalu', data: d.compare.previous, borderColor: s2 }]);
    draw('ch-year', 'bar', d.year.labels, [{ label: 'Pengunjung', data: d.year.values, backgroundColor: s2 }]);
    draw('ch-last30', 'bar', d.last30.labels, [{ label: 'Pengunjung', data: d.last30.values, backgroundColor: s1 }]);
    draw('ch-weekday', 'bar', t.weekday.map((r) => r.day), [{ label: 'Rata-rata', data: t.weekday.map((r) => r.avg), backgroundColor: s2 }]);
    draw('ch-session', 'bar', t.weekday.map((r) => r.day), [
      { label: 'Pagi', data: t.weekday.map((r) => r.pagi), backgroundColor: s1 },
      { label: 'Siang', data: t.weekday.map((r) => r.siang), backgroundColor: s3 },
      { label: 'Malam', data: t.weekday.map((r) => r.malam), backgroundColor: s2 }], { stacked: true });
    draw('ch-daily', 'line', t.daily.labels, [{ label: 'Pengunjung', data: t.daily.values, borderColor: s2 }]);
    draw('ch-hours', 'bar', t.hours.labels, [{ label: 'Pengunjung', data: t.hours.values, backgroundColor: s3 }]);
    // Lebih dari tiga kategori: satu warna, batang mendatar
    draw('ch-types', 'bar', t.types.labels, [{ label: 'Pengunjung', data: t.types.values, backgroundColor: s2 }], { horizontal: true });
    draw('ch-genders', 'doughnut', t.genders.labels, [{ data: t.genders.values, backgroundColor: [s1, s2, s3], borderColor: css('--surface'), borderWidth: 2 }]);
    composition('semester', t.composition.semester);
    composition('prodi', t.composition.prodi);
    for (const k of ['pagi', 'siang', 'malam']) $('s-' + k).textContent = fmt(t.sessions[k]);
    const body = $('tbl');
    body.textContent = '';
    for (const r of t.weekday) {
      const tr = body.insertRow();
      [r.day, r.days, r.total, r.pagi, r.siang, r.malam, r.avg].forEach((v, i) => {
        const td = tr.insertCell(); td.textContent = i ? fmt(v) : v; if (i) td.className = 'text-end';
      });
    }
    $('range-info').textContent = `${t.from} – ${t.to} · ${t.openDays} hari berkunjungan`;
  }

  function query() {
    const p = new URLSearchParams({ range: $('range').value });
    if ($('range').value === 'custom') { p.set('from', $('from').value); p.set('to', $('to').value); }
    return '?' + p;
  }

  async function load(poll, loud) {
    if (poll && busy) return;
    const mine = ++seq;
    if (poll) busy = true;
    if (loud) Overlay.show();
    try {
      let d;
      if (poll) d = await postJson(cfg.poll + query());
      else {
        const res = await fetch(cfg.data + query(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (res.status === 401) return location.reload();
        d = await res.json();
      }
      if (mine !== seq) return;
      quiet = poll;
      render(d);
      let msg = `Diperbarui ${d.updated}` + (d.lastSync ? ` · sinkron terakhir ${d.lastSync}` : '') + ` · otomatis tiap ${cfg.seconds} detik`;
      if (d.sync && d.sync.inserted) Swal.fire({ toast: true, position: 'top-end', icon: 'info', text: `${d.sync.inserted} kunjungan baru`, showConfirmButton: false, timer: 3500 });
      if (d.sync && d.sync.errors.length) msg += ` · gagal sinkron: ${d.sync.errors.join(', ')}`;
      $('status').textContent = msg;
    } catch (e) {
      $('status').textContent = 'Gagal memuat data. Akan dicoba lagi otomatis.';
    } finally {
      if (poll) busy = false;
      if (loud) Overlay.hide();
    }
  }

  $('range').addEventListener('change', () => {
    const custom = $('range').value === 'custom';
    $('custom').classList.toggle('d-none', !custom);
    if (!custom) load(false, true);
  });
  ['from', 'to'].forEach((id) => $(id).addEventListener('change', () => { if ($('from').value && $('to').value) load(false, true); }));
  $('refresh').addEventListener('click', () => load(false, true));
  document.addEventListener('themechange', () => last && render(last));

  load(false, true).then(() => load(true, false));
  setInterval(() => { if (!document.hidden) load(true, false); }, cfg.seconds * 1000);
})();
