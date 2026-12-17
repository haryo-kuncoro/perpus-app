/* Menyusun laporan menjadi lembar berukuran kertas asli (mm) dengan header/footer berulang. */
window.ReportRender = (function () {
  const PAPERS = { A4: [210, 297], F4: [215, 330], Letter: [216, 279], Legal: [216, 356] };
  const el = (tag, cls, text) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  };

  function block(cfg, part, src) {
    const c = cfg[part];
    const box = el('div', `r-block r-${part} r-align-${c.align}`);
    if (c.mode === 'none') return null;
    if (c.mode === 'image') {
      const url = src(part, 'image');
      if (!url) return null;
      const img = el('img', 'r-full');
      img.src = url; img.alt = '';
      box.appendChild(img);
      return box;
    }
    const row = el('div', 'r-row');
    if (c.mode === 'logo' || c.mode === 'logo_text') {
      const url = src(part, 'logo');
      if (url) {
        const img = el('img');
        img.src = url; img.alt = ''; img.style.height = c.logo_height + 'mm';
        row.appendChild(img);
      }
    }
    if (c.mode === 'text' || c.mode === 'logo_text') {
      const t = el('div', 'r-text');
      if (c.title) t.appendChild(el('div', 'r-title', c.title));
      if (c.subtitle) t.appendChild(el('div', 'r-subtitle', c.subtitle));
      if (c.note) t.appendChild(el('div', 'r-note', c.note));
      row.appendChild(t);
    }
    box.appendChild(row);
    if (c.line) box.classList.add('r-line');
    return box;
  }

  /** Satu blok grafik/tabel. Lebar gambar dihitung dalam mm agar resolusi dan ukuran font pas di kertas. */
  async function figure(item, contentW, gap) {
    const half = item.size === 'half';
    const fw = half ? (contentW - gap) / 2 : contentW;
    const fig = el('figure', 'r-fig' + (half ? '' : ' r-fig-full'));
    if (item.title) fig.appendChild(el('figcaption', 'r-fig-title', item.title));
    if (item.kind === 'text') {
      fig.appendChild(el('div', 'r-fig-note', item.text));
    } else if (item.kind === 'table') {
      const table = el('table', 'r-table');
      const hr = table.createTHead().insertRow();
      item.columns.forEach((c, i) => { const th = el('th', (item.right || []).includes(i) ? 'num' : '', c); hr.appendChild(th); });
      const tb = table.createTBody();
      item.rows.forEach((r) => {
        const tr = tb.insertRow();
        r.forEach((v, i) => { const td = tr.insertCell(); td.textContent = v; if ((item.right || []).includes(i)) td.className = 'num'; });
      });
      fig.appendChild(table);
    } else {
      const pxMm = 96 / 25.4;
      const iw = item.donut ? item.height : fw; // donat berbentuk persegi
      const wrap = el('div', item.legend ? 'r-fig-donut' : 'r-fig-chart');
      const img = el('img');
      img.alt = item.alt || item.title || '';
      img.style.width = iw + 'mm';
      img.style.height = item.height + 'mm';
      img.src = await item.build(Math.round(iw * pxMm), Math.round(item.height * pxMm));
      wrap.appendChild(img);
      if (item.legend) {
        const lg = el('table', 'r-legend');
        const tb = lg.createTBody();
        item.legend.forEach((l) => {
          const tr = tb.insertRow();
          const name = tr.insertCell();
          const sw = el('span', 'r-swatch');
          sw.style.background = l.color;
          name.append(sw, l.label);
          tr.insertCell().textContent = l.value;
          tr.insertCell().textContent = l.pct;
        });
        wrap.appendChild(lg);
      }
      fig.appendChild(wrap);
    }
    if (item.note) fig.appendChild(el('div', 'r-fig-note', item.note));
    return fig;
  }

  const imagesReady = (root) => Promise.all([...root.querySelectorAll('img')].map((i) => i.complete
    ? Promise.resolve() : new Promise((ok) => { i.onload = i.onerror = ok; })));

  async function render(root, cfg, report, src) {
    const ticket = (root._ticket = (root._ticket || 0) + 1);
    let [w, h] = PAPERS[cfg.paper] || PAPERS.A4;
    if (cfg.orientation === 'landscape') [w, h] = [h, w];

    let page = document.getElementById('r-page-size');
    if (!page) { page = el('style'); page.id = 'r-page-size'; document.head.appendChild(page); }
    page.textContent = `@page { size: ${w}mm ${h}mm; margin: 0; }`;

    const staging = el('div', 'r-doc r-staging');
    document.body.appendChild(staging);
    const sheets = [];
    let table, tbody, body;

    async function newSheet() {
      const sheet = el('div', 'r-sheet');
      sheet.style.width = w + 'mm';
      sheet.style.height = (h - 0.4) + 'mm';
      staging.appendChild(sheet);
      sheets.push(sheet);

      // Batas badan dokumen dalam mm
      let top = cfg.margin_top, bottom = cfg.margin_bottom;
      for (const part of ['header', 'footer']) {
        const node = block(cfg, part, src);
        if (!node) continue;
        const c = cfg[part];
        const bleed = c.mode === 'image' && c.borderless;
        const edge = bleed ? 0 : (part === 'header' ? cfg.margin_top : cfg.margin_bottom);
        node.style.left = (bleed ? 0 : cfg.margin_left) + 'mm';
        node.style.width = (bleed ? w : w - cfg.margin_left - cfg.margin_right) + 'mm';
        node.style[part === 'header' ? 'top' : 'bottom'] = edge + 'mm';
        const img = node.querySelector('.r-full');
        if (img) img.style.maxHeight = (h * 0.4) + 'mm';
        sheet.appendChild(node);
        await imagesReady(node);
        const mm = node.getBoundingClientRect().height / sheet.getBoundingClientRect().height * (h - 0.4);
        if (part === 'header') top = edge + mm + c.gap; else bottom = edge + mm + c.gap;
      }
      body = el('div', 'r-body');
      Object.assign(body.style, {
        top: top + 'mm', left: cfg.margin_left + 'mm', width: (w - cfg.margin_left - cfg.margin_right) + 'mm',
        height: Math.max(20, h - 0.4 - top - bottom - (cfg.page_number ? 6 : 0)) + 'mm'
      });
      sheet.appendChild(body);
      if (cfg.page_number) {
        const n = el('div', 'r-pageno');
        n.style.right = cfg.margin_right + 'mm';
        n.style.bottom = bottom + 'mm';
        sheet.appendChild(n);
      }
    }

    function newTable() {
      table = el('table', 'r-table');
      const hr = table.createTHead().insertRow();
      report.columns.forEach((c) => hr.appendChild(el('th', '', c)));
      tbody = table.createTBody();
      body.appendChild(table);
    }
    const overflow = () => body.scrollHeight > body.clientHeight + 1;

    await newSheet();
    body.appendChild(el('div', 'r-heading', report.title));
    body.appendChild(el('div', 'r-period', report.subtitle));

    if (report.items) {
      // Mode grafik: gambar/tabel ditata dalam grid dua kolom, pindah halaman bila penuh
      const GAP = 4; // mm
      const contentW = w - cfg.margin_left - cfg.margin_right;
      let grid;
      const newGrid = () => { grid = el('div', 'r-items'); grid.style.gap = GAP + 'mm'; body.appendChild(grid); };
      newGrid();
      for (const item of report.items) {
        const fig = await figure(item, contentW, GAP, staging);
        grid.appendChild(fig);
        await imagesReady(fig);
        if (overflow() && grid.children.length > 1) {
          fig.remove();
          await newSheet();
          newGrid();
          grid.appendChild(fig);
        }
      }
      if (!report.items.length) body.appendChild(el('div', 'r-period', 'Tidak ada grafik yang dipilih.'));
    } else {
      newTable();
      for (const row of report.rows) {
        const tr = tbody.insertRow();
        row.forEach((v) => { tr.insertCell().textContent = v; });
        if (overflow() && tbody.rows.length > 1) {
          tr.remove();
          await newSheet();
          newTable();
          tbody.appendChild(tr);
        }
      }
      if (!report.rows.length) body.appendChild(el('div', 'r-period', 'Tidak ada data pada periode ini.'));
    }

    if (cfg.sign_show) {
      const s = el('div', 'r-sign');
      const today = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
      s.appendChild(el('div', '', (cfg.sign_place ? cfg.sign_place + ', ' : '') + today));
      s.appendChild(el('div', '', cfg.sign_title));
      s.appendChild(el('div', 'r-sign-space'));
      s.appendChild(el('div', 'r-sign-name', cfg.sign_name || '(..............................)'));
      if (cfg.sign_id) s.appendChild(el('div', '', cfg.sign_id));
      body.appendChild(s);
      if (overflow()) { await newSheet(); body.appendChild(s); }
    }

    sheets.forEach((s, i) => {
      const n = s.querySelector('.r-pageno');
      if (n) n.textContent = `Halaman ${i + 1} dari ${sheets.length}`;
    });

    if (root._ticket === ticket) {
      root.className = 'r-doc';
      root.replaceChildren(...sheets);
      fit(root);
    }
    staging.remove();
    return sheets.length;
  }

  /* Perkecil tampilan layar agar muat; tidak memengaruhi hasil cetak */
  function fit(root) {
    const first = root.querySelector('.r-sheet');
    if (!first) return;
    root.style.zoom = 1;
    const avail = root.parentElement.clientWidth - 24;
    root.style.zoom = Math.min(1, avail / first.offsetWidth);
  }

  return { render, fit };
})();
