<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto">
  <h2 style="color:#0f1b4c">Atur ulang kata sandi</h2>
  <p>Halo <?= esc($name) ?>,</p>
  <p>Ada permintaan atur ulang kata sandi untuk akun Anda di <?= esc(setting('app_name')) ?>.</p>
  <p><a href="<?= esc($link, 'attr') ?>" style="background:#6d28d9;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">Atur ulang kata sandi</a></p>
  <p style="font-size:12px;color:#666">Atau salin tautan ini: <?= esc($link) ?><br>Berlaku 60 menit. Abaikan email ini bila Anda tidak memintanya.</p>
</div>
