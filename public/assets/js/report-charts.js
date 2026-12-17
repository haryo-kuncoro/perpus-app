/* Grafik dashboard untuk dicetak: tiap grafik digambar dengan Chart.js (warna terang, latar putih)
   lalu dijadikan gambar PNG beresolusi tinggi yang ditata ReportRender di atas kertas. */
window.ReportCharts = (function () {
  'use strict';
  const S = ['#eb6a0a', '#6d28d9', '#0891b2'];                                              // seri 1-3 (tema terang)
  const PALETTE = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647']; // kategorikal tervalidasi
  const GRAY = '#8b90a8', INK = '#333333', GRID = '#e3e5ee';
  const PX_MM = 96 / 25.4;
  const fmt = (n) => Number(n).toLocaleString('id-ID');
  const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));

  Chart.defaults.font.family = 'Arial, Helvetica, sans-serif';
  Chart.defaults.font.size = 11;
  Chart.defaults.color = INK;
  Chart.defaults.locale = 'id-ID'; // angka sumbu: 1.000 bukan 1,000

  /** Angka di ujung batang (grafik kecil, supaya terbaca di kertas hitam-putih juga) */
  const valueLabels = (horizontal) => ({
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
      const ctx = chart.ctx;
      ctx.save();
      ctx.fillStyle = INK; ctx.font = '600 10px Arial, Helvetica, sans-serif';
      chart.getDatasetMeta(0).data.forEach((bar, i) => {
        const v = chart.data.datasets[0].data[i];
        if (v === null || v === undefined) return;
        if (horizontal) { ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText(fmt(v), bar.x + 4, bar.y); }
        else { ctx.textAlign = 'center'; ctx.textBaseline = 'bottom'; ctx.fillText(fmt(v), bar.x, bar.y - 2); }
      });
      ctx.restore();
    }
  });

  async function draw(type, wPx, hPx, labels, datasets, extra = {}) {
    datasets.forEach((d) => {
      if (type === 'bar') Object.assign(d, { borderRadius: 3, maxBarThickness: 26 }, extra.stacked ? { borderWidth: 1, borderColor: '#fff' } : {});
      if (type === 'line') Object.assign(d, { borderWidth: 2, tension: .25, cubicInterpolationMode: 'monotone', pointRadius: 0, backgroundColor: d.borderColor });
    });
    const donut = type === 'doughnut';
    const host = document.createElement('div');
    host.style.cssText = `position:absolute;left:-10000px;top:0;width:${wPx}px;height:${hPx}px`;
    const canvas = document.createElement('canvas');
    host.appendChild(canvas);
    document.body.appendChild(host);
    const chart = new Chart(canvas, {
      type, data: { labels, datasets }, plugins: extra.values ? [valueLabels(!!extra.horizontal)] : [],
      options: {
        animation: false, responsive: true, maintainAspectRatio: false, devicePixelRatio: 3, indexAxis: extra.horizontal ? 'y' : 'x',
        layout: { padding: { top: extra.values && !extra.horizontal ? 12 : 2, right: extra.values && extra.horizontal ? 26 : 4 } },
        cutout: donut ? '60%' : undefined,
        plugins: { legend: { display: !donut && datasets.length > 1, position: 'top', labels: { boxWidth: 10, color: INK } }, tooltip: { enabled: false } },
        scales: donut ? {} : {
          x: { stacked: !!extra.stacked, grid: { display: !!extra.horizontal, color: GRID }, ticks: { color: INK, maxRotation: 0, autoSkip: true, maxTicksLimit: extra.maxTicks || 14, precision: 0 } },
          y: { stacked: !!extra.stacked, beginAtZero: true, grid: { display: !extra.horizontal, color: GRID }, ticks: { color: INK, precision: 0 } }
        }
      }
    });
    await pause(40);
    const url = chart.toBase64Image('image/png', 1);
    chart.destroy();
    host.remove();
    return url;
  }

  const pct = (n, total) => (total ? Math.round(n / total * 100) : 0) + '%';

  function donutItem(title, entries, colors, note) {
    const total = entries.reduce((n, e) => n + e.value, 0);
    if (!entries.length || !total) return { kind: 'text', size: 'half', title, text: 'Belum ada data pada periode ini.' };
    return {
      kind: 'chart', size: 'half', title, height: 42, alt: title, donut: true,
      legend: entries.map((e, i) => ({ label: e.label, value: fmt(e.value), pct: pct(e.value, total), color: colors[i] })),
      note,
      build: (w, h) => draw('doughnut', w, h, entries.map((e) => e.label),
        [{ data: entries.map((e) => e.value), backgroundColor: colors, borderColor: '#fff', borderWidth: 2 }])
    };
  }

  function composition(title, block, what) {
    const colors = block.items.map((i) => (i.slot === -1 ? GRAY : PALETTE[i.slot]));
    const note = block.blank ? `${fmt(block.blank)} kunjungan tanpa data ${what} tidak dihitung.` : '';
    return donutItem(title, block.items, colors, note);
  }

  const cardPct = (now, before) => {
    if (before === null || before === undefined || before === 0) return '-';
    const p = Math.round((now - before) / before * 100);
    return (p >= 0 ? '+' : '−') + Math.abs(p) + '%';
  };

  function items({ ids, titles, data, asOf }) {
    const t = data.trend;
    const full = (id, build, h) => ({ kind: 'chart', size: 'full', title: titles[id], height: h, alt: titles[id], build });
    const half = (id, build, h = 58, extra = {}) => ({ kind: 'chart', size: 'half', title: titles[id], height: h, alt: titles[id], build, ...extra });
    const wd = t.weekday;
    const total = t.daily.values.reduce((n, v) => n + v, 0);

    const make = {
      ringkasan: () => ({
        kind: 'table', size: 'full', title: titles.ringkasan, columns: ['Keterangan', 'Nilai'], right: [1],
        rows: [
          ['Periode', `${data.trend.from} s.d. ${data.trend.to}`],
          ['Total kunjungan', fmt(total)],
          ['Hari berkunjungan', fmt(t.openDays)],
          ['Rata-rata kunjungan per hari berkunjungan', fmt(t.openDays ? Math.floor(total / t.openDays) : 0)],
          ['Rata-rata per hari: pagi / siang / malam', `${fmt(t.sessions.pagi)} / ${fmt(t.sessions.siang)} / ${fmt(t.sessions.malam)}`]
        ]
      }),
      kartu: () => {
        const c = data.cards;
        const keys = [['today', 'Hari ini'], ['month', 'Bulan ini'], ['lastMonth', 'Bulan lalu'], ['year', 'Tahun ini'], ['last30', '30 hari terakhir']];
        return {
          kind: 'table', size: 'full', title: `${titles.kartu} — ${asOf}`, columns: keys.map((k) => k[1]), right: [0, 1, 2, 3, 4],
          rows: [keys.map((k) => fmt(c[k[0]][0])), keys.map((k) => cardPct(c[k[0]][0], c[k[0]][1]))],
          note: 'Baris kedua: perubahan dibanding periode pembanding yang sama (kemarin, bulan lalu pada tanggal yang sama, tahun lalu, 30 hari sebelumnya).'
        };
      },
      daily: () => full('daily', (w, h) => draw('line', w, h, t.daily.labels, [{ label: 'Pengunjung', data: t.daily.values, borderColor: S[1] }], { maxTicks: 16 }), 60),
      last30: () => full('last30', (w, h) => draw('bar', w, h, data.last30.labels, [{ label: 'Pengunjung', data: data.last30.values, backgroundColor: S[0] }], { maxTicks: 15 }), 55),
      compare: () => half('compare', (w, h) => draw('line', w, h, data.compare.labels, [
        { label: 'Bulan ini', data: data.compare.current, borderColor: S[0] }, { label: 'Bulan lalu', data: data.compare.previous, borderColor: S[1] }], { maxTicks: 16 })),
      year: () => half('year', (w, h) => draw('bar', w, h, data.year.labels, [{ label: 'Pengunjung', data: data.year.values, backgroundColor: S[1] }], { values: true })),
      weekday: () => half('weekday', (w, h) => draw('bar', w, h, wd.map((r) => r.day), [{ label: 'Rata-rata', data: wd.map((r) => r.avg), backgroundColor: S[1] }], { values: true })),
      session: () => half('session', (w, h) => draw('bar', w, h, wd.map((r) => r.day), [
        { label: 'Pagi', data: wd.map((r) => r.pagi), backgroundColor: S[0] },
        { label: 'Siang', data: wd.map((r) => r.siang), backgroundColor: S[2] },
        { label: 'Malam', data: wd.map((r) => r.malam), backgroundColor: S[1] }], { stacked: true })),
      weekdayTable: () => ({
        kind: 'table', size: 'full', title: titles.weekdayTable, right: [1, 2, 3, 4, 5, 6],
        columns: ['Hari', 'Jumlah hari', 'Total', 'Pagi', 'Siang', 'Malam', 'Rata-rata/hari'],
        rows: wd.map((r) => [r.day, fmt(r.days), fmt(r.total), fmt(r.pagi), fmt(r.siang), fmt(r.malam), fmt(r.avg)]),
        note: 'Rata-rata dibagi jumlah hari yang ada kunjungan dan dibulatkan ke bawah.'
      }),
      hours: () => half('hours', (w, h) => draw('bar', w, h, t.hours.labels, [{ label: 'Pengunjung', data: t.hours.values, backgroundColor: S[2] }], { maxTicks: 12 })),
      types: () => half('types', (w, h) => draw('bar', w, h, t.types.labels, [{ label: 'Pengunjung', data: t.types.values, backgroundColor: S[1] }], { horizontal: true, values: true })),
      semester: () => composition(titles.semester, t.composition.semester, 'semester'),
      prodi: () => composition(titles.prodi, t.composition.prodi, 'program studi'),
      genders: () => donutItem(titles.genders, t.genders.labels.map((l, i) => ({ label: l, value: t.genders.values[i] })),
        t.genders.labels.map((_, i) => S[i] || GRAY))
    };
    return ids.filter((id) => make[id]).map((id) => ({ id, ...make[id]() }));
  }

  return { items, PX_MM };
})();
