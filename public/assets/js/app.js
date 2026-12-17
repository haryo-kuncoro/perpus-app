(function () {
  const overlay = document.getElementById('overlay');
  window.Overlay = {
    show() { overlay && overlay.classList.add('show'); },
    hide() { overlay && overlay.classList.remove('show'); }
  };
  window.addEventListener('pageshow', () => Overlay.hide());

  const meta = document.querySelector('meta[name=csrf]');
  window.postJson = async function (url, data) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', [meta.dataset.header]: meta.content },
      body: data || null
    });
    if (res.status === 401) { location.reload(); throw new Error('401'); }
    if (res.status === 419) {
      const j = await res.json().catch(() => ({}));
      if (window.Swal) Swal.fire({ icon: 'error', title: 'Verifikasi keamanan gagal', text: j.error || 'Muat ulang halaman lalu ulangi.' });
      throw new Error('419');
    }
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return res.json();
  };

  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-theme-toggle]');
    if (t) {
      const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-bs-theme', next);
      try { localStorage.setItem('theme', next); } catch (err) {}
      document.dispatchEvent(new CustomEvent('themechange'));
    }
    const a = e.target.closest('a[href]');
    if (a && !e.ctrlKey && !e.metaKey && !a.target && !a.hasAttribute('data-no-overlay') && !a.hasAttribute('download')
        && a.getAttribute('href').charAt(0) !== '#' && a.origin === location.origin) {
      Overlay.show();
    }
  });

  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (e.defaultPrevented) return;
    if (f.dataset.confirm && !f.dataset.ok) {
      e.preventDefault();
      Swal.fire({
        title: 'Konfirmasi', text: f.dataset.confirm, icon: 'warning', showCancelButton: true,
        confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal', confirmButtonColor: '#c2530a'
      }).then((r) => { if (r.isConfirmed) { f.dataset.ok = '1'; f.requestSubmit(); } });
      return;
    }
    if (f.target !== '_blank') Overlay.show();
  });

  const flash = document.getElementById('flash');
  if (flash) {
    const d = JSON.parse(flash.textContent);
    const toast = (icon, text) => Swal.fire({ toast: true, position: 'top-end', icon, text, showConfirmButton: false, timer: 4000, timerProgressBar: true });
    if (d.error) Swal.fire({ icon: 'error', title: 'Gagal', text: d.error, confirmButtonColor: '#6d28d9' });
    else if (d.warning) Swal.fire({ icon: 'warning', title: 'Perhatian', text: [d.success, d.warning].filter(Boolean).join(' '), confirmButtonColor: '#6d28d9' });
    else if (d.success) toast('success', d.success);
  }
})();

// PWA: daftarkan service worker (butuh HTTPS atau localhost) dan tombol "Pasang aplikasi"
(function () {
  const manifest = document.querySelector('link[rel=manifest]');
  if ('serviceWorker' in navigator && manifest && window.isSecureContext) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(new URL('sw.js', manifest.href).href).catch(() => {});
    });
  }
  let deferred = null;
  const toggle = (show) => document.querySelectorAll('[data-pwa-install]').forEach((b) => b.classList.toggle('d-none', !show));
  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; toggle(true); });
  window.addEventListener('appinstalled', () => { deferred = null; toggle(false); });
  document.addEventListener('click', async (e) => {
    if (!e.target.closest('[data-pwa-install]') || !deferred) return;
    deferred.prompt();
    await deferred.userChoice.catch(() => {});
    deferred = null; toggle(false);
  });
})();
