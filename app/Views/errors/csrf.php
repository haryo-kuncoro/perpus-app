<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Permintaan ditolak</title>
<style>
  body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#0f1b4c;color:#1c2340;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px}
  .box{background:#fff;border-radius:12px;max-width:560px;width:100%;padding:28px;box-shadow:0 10px 40px rgba(0,0,0,.35)}
  h1{font-size:1.25rem;margin:0 0 .5rem}
  code{background:#eef0f8;padding:2px 6px;border-radius:4px;word-break:break-all}
  .btn{display:inline-block;background:#e8681a;color:#fff;text-decoration:none;padding:.55rem 1rem;border-radius:8px;margin-top:1rem}
  ul{padding-left:1.1rem} li{margin:.3rem 0}
</style>
</head>
<body><div class="box">
  <h1>Permintaan ditolak (verifikasi keamanan gagal)</h1>
  <p><?= esc($text) ?></p>
  <?php if ($reason === 'host' || $reason === 'cookie'): ?>
    <p>Alamat yang dibuka: <code><?= esc((string) $open) ?></code><br>
       <code>app.baseURL</code> saat ini: <code><?= esc($conf) ?></code></p>
    <ul>
      <li>Buka <code>.env</code>, ubah <code>app.baseURL</code> menjadi alamat yang Anda pakai di browser (diakhiri <code>/</code>), atau hapus barisnya agar alamat dikenali otomatis.</li>
      <li>Pada Laragon alamatnya biasanya <code>http://nama-folder.test/</code>.</li>
      <li>Setelah itu muat ulang halaman, jangan memakai tombol kembali.</li>
    </ul>
  <?php endif ?>
  <a class="btn" href="<?= esc($home, 'attr') ?>login">Muat ulang halaman masuk</a>
</div></body>
</html>
