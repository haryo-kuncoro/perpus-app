/* Live monitor — semua data dari server dirender dengan textContent (bukan innerHTML) */
(function () {
  'use strict';
  var root = document.getElementById('live');
  if (!root) return;

  var feedUrl = root.dataset.feed;
  var pollMs = Math.max(2000, +root.dataset.poll || 3000);
  var showMs = Math.max(3000, +root.dataset.show || 6000);
  var stage = document.getElementById('live-stage');
  var histEl = document.getElementById('live-history');
  var stateEl = document.getElementById('live-state');
  var queueEl = document.getElementById('live-queue');
  var clockEl = document.getElementById('live-clock');

  var lastId = null;       // null = belum ada permintaan pertama
  var queue = [];
  var current = null;      // item yang sedang tampil
  var currentFresh = false; // true bila berasal dari antrean (check-in baru)
  var shownAt = 0;
  var history = [];
  var skew = 0;            // selisih jam server - jam browser (detik)
  var online = false;
  var busy = false;
  var timer = null;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = text;
    return n;
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function hms(ts) { var d = new Date(ts * 1000); return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }
  function nowSec() { return Date.now() / 1000 + skew; }
  function ago(sec) {
    sec = Math.max(0, Math.floor(sec));
    if (sec < 10) return 'baru saja';
    if (sec < 60) return sec + ' detik lalu';
    if (sec < 3600) return Math.floor(sec / 60) + ' menit lalu';
    if (sec < 86400) return Math.floor(sec / 3600) + ' jam lalu';
    return Math.floor(sec / 86400) + ' hari lalu';
  }
  function genderLabel(g) { return g === 'L' ? 'Laki-laki' : (g === 'P' ? 'Perempuan' : ''); }
  function initials(name) {
    var p = String(name || '?').trim().split(/\s+/).filter(Boolean);
    var s = (p[0] ? p[0][0] : '?') + (p.length > 1 ? p[p.length - 1][0] : '');
    return s.toUpperCase();
  }
  function sourceLabel(s) { return { api: 'API', db: 'Database', manual: 'Input manual', import: 'Import Excel' }[s] || (s || ''); }

  function setOnline(v) {
    online = v;
    root.classList.toggle('is-on', v);
    root.classList.toggle('is-off', !v);
    stateEl.textContent = v ? 'LIVE' : 'Terputus — mencoba lagi…';
  }

  function field(dl, label, value) {
    if (value === null || value === undefined || value === '') return;
    var wrap = el('div');
    wrap.appendChild(el('dt', null, label));
    wrap.appendChild(el('dd', null, String(value)));
    dl.appendChild(wrap);
  }

  function renderStage(item, fresh) {
    stage.textContent = '';
    if (!item) {
      var empty = el('div', 'live-empty');
      empty.appendChild(el('i', 'bi bi-person-check'));
      empty.appendChild(el('p', 'h5 mt-2 mb-1', 'Belum ada check-in'));
      empty.appendChild(el('p', 'mb-0', 'Data akan tampil di sini begitu pengunjung melakukan check-in.'));
      stage.appendChild(empty);
      return;
    }
    var box = el('div', 'live-enter');
    var tag = el('span', 'live-tag' + (fresh ? '' : ' old'));
    tag.appendChild(el('i', 'bi ' + (fresh ? 'bi-broadcast' : 'bi-clock-history')));
    var tagText = el('span', null, fresh ? 'Check-in baru' : 'Check-in terakhir');
    tagText.id = 'live-tagtext';
    tag.appendChild(tagText);
    box.appendChild(tag);

    var m = item.member;
    var name = (m && m.name) || item.name || item.member_code || 'Tanpa nama';
    var head = el('div', 'live-head');
    head.appendChild(el('div', 'live-avatar', initials(name)));
    var info = el('div');
    info.appendChild(el('div', 'live-name', name));
    var time = el('div', 'live-time', hms(item.ts) + ' · ');
    var agoEl = el('span', null, '');
    agoEl.id = 'live-ago';
    time.appendChild(agoEl);
    info.appendChild(time);
    var chips = el('div', 'live-chips');
    var src = m || item;
    [src.type || item.type, genderLabel(src.gender || item.gender), (src.semester || item.semester) ? 'Semester ' + (src.semester || item.semester) : ''].forEach(function (t) {
      if (t) chips.appendChild(el('span', 'badge rounded-pill', t));
    });
    info.appendChild(chips);
    head.appendChild(info);
    box.appendChild(head);

    if (m || !item.raw) {
      var dl = el('dl', 'live-detail');
      var d = m || item;
      field(dl, 'Kode anggota / NIRM', d.member_code || item.member_code);
      field(dl, 'Program studi', d.study_program || item.study_program);
      field(dl, 'Semester', d.semester || item.semester);
      field(dl, 'Kelas', d.class_name || item.class_name);
      field(dl, 'Jenis pengunjung', d.type || item.type);
      field(dl, 'Jenis kelamin', genderLabel(d.gender || item.gender));
      field(dl, 'Instansi', d.institution || item.institution);
      field(dl, 'Keperluan', item.purpose);
      field(dl, 'Sumber data', sourceLabel(item.source));
      box.appendChild(dl);
      if (!m) box.appendChild(el('p', 'live-note', 'Pengunjung ini belum terdaftar sebagai anggota.'));
    } else {
      box.appendChild(el('p', 'live-note', 'Bukan anggota terdaftar — menampilkan data asli dari API:'));
      box.appendChild(el('pre', 'live-json', JSON.stringify(item.raw, null, 2)));
    }
    stage.appendChild(box);
    updateAgo();
  }

  function updateAgo() {
    var a = document.getElementById('live-ago');
    if (a && current) a.textContent = ago(nowSec() - current.ts);
    var t = document.getElementById('live-tagtext');
    if (t && current) {
      var stillNew = currentFresh && Date.now() - shownAt < showMs;
      t.textContent = stillNew ? 'Check-in baru' : (queue.length ? 'Check-in' : 'Check-in terakhir · menunggu check-in berikutnya');
      t.parentNode.classList.toggle('old', !stillNew);
    }
  }

  function renderHistory() {
    histEl.textContent = '';
    if (!history.length) {
      var li = el('li', 'list-group-item text-body-secondary', 'Belum ada data');
      li.style.cursor = 'default';
      histEl.appendChild(li);
      return;
    }
    history.forEach(function (it) {
      var li = el('li', 'list-group-item');
      li.tabIndex = 0;
      li.setAttribute('role', 'button');
      li.appendChild(el('span', 'h-name', (it.member && it.member.name) || it.name || it.member_code || 'Tanpa nama'));
      li.appendChild(el('span', 'h-time', hms(it.ts)));
      var go = function () { show(it, false); };
      li.addEventListener('click', go);
      li.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
      histEl.appendChild(li);
    });
  }

  function show(item, fresh) {
    current = item;
    currentFresh = fresh;
    shownAt = Date.now();
    renderStage(item, fresh);
    if (fresh) {
      history = [item].concat(history.filter(function (h) { return h.id !== item.id; })).slice(0, 10);
      renderHistory();
    }
  }

  // Antrean panjang dipercepat supaya tidak tertinggal jauh dari kenyataan
  function holdMs() {
    if (queue.length > 20) return 2000;
    if (queue.length > 10) return Math.max(2000, Math.round(showMs / 2));
    return showMs;
  }

  function tick() {
    var wait = !current || (Date.now() - shownAt >= holdMs());
    if (queue.length && wait) show(queue.shift(), true);
    queueEl.textContent = queue.length ? 'Antrean: ' + queue.length : '';
    clockEl.textContent = hms(nowSec());
    updateAgo();
  }

  function poll() {
    if (busy) return;
    busy = true;
    var url = feedUrl + (lastId === null ? '' : (feedUrl.indexOf('?') < 0 ? '?' : '&') + 'after=' + lastId);
    fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(function (r) {
        if (r.redirected && /login/.test(r.url)) { stateEl.textContent = 'Sesi berakhir — membuka halaman masuk…'; location.href = r.url; throw new Error('sesi'); }
        if (r.status === 401) { stateEl.textContent = 'Sesi berakhir — membuka halaman masuk…'; location.reload(); throw new Error('sesi'); }
        if (!r.ok) throw new Error('HTTP ' + r.status); return r.json();
      })
      .then(function (d) {
        skew = d.server_time - Date.now() / 1000;
        var first = lastId === null;
        lastId = d.last_id;
        if (first) {
          history = d.history || [];
          renderHistory();
          if (history.length) show(history[0], false); else renderStage(null);
        } else if (d.items && d.items.length) {
          d.items.forEach(function (it) { queue.push(it); });
        }
        setOnline(true);
        if (d.api_error) stateEl.textContent = 'LIVE · API bermasalah, memakai data tersimpan';
      })
      .catch(function () { setOnline(false); })
      .then(function () { busy = false; timer = setTimeout(poll, online ? pollMs : Math.max(pollMs, 5000)); });
  }

  document.getElementById('live-full').addEventListener('click', function () {
    if (document.fullscreenElement) document.exitFullscreen();
    else if (root.requestFullscreen) root.requestFullscreen();
  });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { clearTimeout(timer); poll(); } });

  renderStage(null);
  renderHistory();
  setInterval(tick, 500);
  poll();
})();
