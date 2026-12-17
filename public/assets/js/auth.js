(function () {
  const box = document.getElementById('not_robot');
  if (!box) return;
  const token = document.getElementById('captcha_token');
  const btn = document.getElementById('btn-login');
  const info = document.getElementById('captcha-info');
  box.addEventListener('change', async () => {
    token.value = ''; btn.disabled = true; info.textContent = '';
    if (!box.checked) return;
    info.textContent = 'Memverifikasi…'; box.disabled = true;
    try {
      const r = await postJson(box.dataset.url);
      await new Promise((ok) => setTimeout(ok, 900));
      token.value = r.token; btn.disabled = false; info.textContent = 'Terverifikasi.';
    } catch (e) {
      box.checked = false; info.textContent = 'Verifikasi gagal, muat ulang halaman.';
    }
    box.disabled = false;
  });
})();
