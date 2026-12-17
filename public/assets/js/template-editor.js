(function () {
  const data = JSON.parse(document.getElementById('data').textContent);
  const form = document.getElementById('tpl');
  const files = {};
  const sample = {
    title: 'LAPORAN PENGUNJUNG — CONTOH', subtitle: 'Periode 1 Des 2026 s.d. 14 Des 2026',
    columns: ['No', 'Waktu', 'Nama', 'Jenis', 'Keperluan'],
    rows: Array.from({ length: 45 }, (_, i) => [i + 1, '14 Des 2026 09:' + String(i).padStart(2, '0'), 'Pengunjung ' + (i + 1), 'Mahasiswa', 'Membaca'])
  };

  function config() {
    const cfg = JSON.parse(JSON.stringify(data.config));
    form.querySelectorAll('[name^="config["]').forEach((f) => {
      const keys = f.name.match(/\[(\w+)\]/g).map((k) => k.slice(1, -1));
      let value = f.type === 'checkbox' ? (f.checked ? 1 : 0) : f.value;
      if (f.type === 'number') value = Number(value) || 0;
      if (keys.length === 2) cfg[keys[0]][keys[1]] = value; else cfg[keys[0]] = value;
    });
    return cfg;
  }

  function src(part, key) {
    const id = part + '.' + key;
    if (files[id]) return files[id];
    const rm = form.querySelector(`[data-remove="${id}"]`);
    if (rm && rm.checked) return '';
    return data.config[part][key] ? data.media + '/' + data.config[part][key] : '';
  }

  function toggle() {
    form.querySelectorAll('[data-part]').forEach((card) => {
      const mode = card.querySelector('[data-mode]').value;
      card.querySelectorAll('[data-for]').forEach((e) => e.classList.toggle('d-none', !e.dataset.for.split(' ').includes(mode)));
    });
  }

  let timer;
  const draw = () => {
    clearTimeout(timer);
    timer = setTimeout(() => ReportRender.render(document.getElementById('doc'), config(), sample, src), 250);
  };

  form.addEventListener('change', (e) => {
    const f = e.target;
    if (f.dataset.file) {
      const file = f.files[0];
      if (!file) { delete files[f.dataset.file]; draw(); return; }
      const reader = new FileReader();
      reader.onload = () => { files[f.dataset.file] = reader.result; draw(); };
      reader.readAsDataURL(file);
    }
    toggle();
    draw();
  });
  form.addEventListener('input', draw);
  window.addEventListener('resize', () => ReportRender.fit(document.getElementById('doc')));
  toggle();
  draw();
})();
