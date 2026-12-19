# PustakaPantau — Monitoring Pengunjung Perpustakaan (v1.8.0)

CodeIgniter 4.7.7 · MySQL/MariaDB · Bootstrap 5.3 · Bootstrap Icons · SweetAlert2 · Chart.js
Semua aset dan folder `vendor/` sudah disertakan (tidak perlu CDN).

## Instalasi cepat (disarankan): halaman /install
1. Ekstrak zip ke folder web, arahkan document root ke folder `public/`
   (Laragon: folder `C:\laragon\www\perpus-app`, lalu buka `http://perpus-app.test/`;
   atau `php spark serve` lalu buka `http://localhost:8080/`).
2. Buka alamat tersebut. Sebelum terpasang, semua halaman otomatis mengarah ke **/install**.
3. Halaman itu memeriksa PHP, ekstensi, dan folder `writable/` (folder yang hilang dibuat otomatis),
   lalu meminta data database dan akun superadmin. Isi, klik **Pasang aplikasi**.
4. Selesai: `.env` (termasuk encryption key) dan tabel dibuat, halaman /install ditutup.

Laragon: database `root`, kata sandi kosong. Bila Apache tidak mengarah ke `public/`, ubah *Document Root*
di Laragon (Menu → Apache → Document Root) atau pakai `php spark serve`.

## Bila muncul error
| Pesan | Penyebab dan cara mengatasi |
|---|---|
| `Cache unable to write to ... writable\cache` | Folder `writable/cache` hilang atau tidak bisa ditulis. Sejak v1.4.0 dibuat otomatis; bila masih muncul, beri izin tulis pada folder `writable/` untuk user web server. |
| Halaman "Permintaan ditolak (verifikasi keamanan gagal)" / `SecurityException` | Token CSRF tidak cocok. Halaman itu menyebut penyebabnya: **cookie tidak terkirim** atau **alamat di browser berbeda dengan `app.baseURL`** di `.env` (ubah, atau hapus barisnya), atau **sesi kedaluwarsa** (muat ulang). Rinciannya juga tercatat di `writable/logs`. |
| Selalu diarahkan ke /install | Database kosong atau `.env` belum benar. Selesaikan pemasangan, atau perbaiki koneksi di `.env`. |

## Upgrade ke versi baru (tanpa terminal)
1. Buat backup (mulai v1.2.0: menu **Backup Database**; versi lama: ekspor lewat phpMyAdmin).
2. Timpa berkas aplikasi dengan versi baru; **pertahankan** `.env` dan `writable/`.
3. Masuk sebagai superadmin. Bila ada peringatan, buka **Migrasi Database** → **Jalankan migrasi**.
   Backup otomatis dibuat di `writable/backups/` sebelum migrasi.

Jangan mengimpor `database.sql` pada database yang sudah berisi data. Halaman lain bisa menampilkan
galat sampai migrasi dijalankan.

## Backup & restore
Menu **Backup Database** (izin *Backup & migrasi database*, bawaan hanya superadmin). Berkas `.sql.gz`
tersimpan di `writable/backups/`. Simpan juga salinan di luar server.

**Otomatis:** aktifkan jadwal di halaman tersebut, lalu pasang cron sekali:

    * * * * * cd /path/ke/perpus-app && php spark backup:run >> writable/logs/cron.log 2>&1

Hanya berkas otomatis yang dibersihkan sesuai batas jumlah. Uji paksa: `php spark backup:run --force`.

**Restore** (superadmin, minta kata sandi): kondisi saat ini dibackup dulu (*Sebelum restore*); aplikasi
menampilkan halaman tunggu selama proses; bila gagal, data dikembalikan otomatis. Hanya berkas buatan
aplikasi ini yang diterima. Jika server mati di tengah restore dan tidak bisa login, impor berkas
*Sebelum restore* lewat phpMyAdmin.

## Yang baru di v1.8.0

**Audit Log** (menu Sistem → Audit Log). Setiap aksi yang mengubah data atau keamanan dicatat: siapa, kapan, apa, hasilnya, dan alamat IP.

- **Yang dicatat:** login berhasil, login gagal (termasuk username yang dicoba dan alasannya), login diblokir, logout, sesi berakhir, lupa/atur ulang kata sandi, ganti kata sandi; tambah/ubah/hapus pengunjung dan anggota; import Excel; sinkron manual dan otomatis (cron, dashboard, live monitor); sumber data (termasuk uji koneksi); template laporan; cetak dan ekspor laporan (tabel maupun grafik); pengaturan dan uji SMTP; pengguna dan role (hak akses yang ditambah/dicabut); backup, unduh, hapus, jadwal, restore, migrasi; ekspor audit log itu sendiri.
- **Perubahan** disimpan sebagai pasangan *sebelum → sesudah*; klik ikon mata untuk melihat rincian.
- **Yang tidak pernah disimpan:** kata sandi, token, kunci API, rahasia SMTP, header/query sumber data. Nilainya diganti `••••••` atau "(tersimpan)".
- **Filter & ekspor:** rentang tanggal, kategori, status, pengguna, IP, dan pencarian teks; ekspor CSV mengikuti filter (maksimal 20.000 baris).
- **Hanya-baca:** tidak ada tombol ubah/hapus. Catatan lama dihapus otomatis sesuai **Pengaturan → Simpan audit log (hari)**, bawaan 365; isi 0 untuk selamanya.
- **Hak akses:** `audit.view`, bawaan hanya superadmin; bisa diberikan ke role lain di Role & Hak Akses.
- **Username yang dicoba saat login gagal** tercatat apa adanya (dipotong 100 karakter). Bila ada yang salah mengetik kata sandi di kolom username, kata sandi itu akan terlihat di sini; batasi akses audit log.
- **Restore database** mengembalikan audit log ke isi backup tersebut; baris "restore" ditulis setelah proses selesai sehingga tetap tercatat.
- **Upgrade dari v1.7.0:** timpa berkas (pertahankan `.env` dan `writable/`), lalu buka **Migrasi Database** dan klik **Jalankan migrasi**. Sebelum migrasi dijalankan, aplikasi tetap berjalan normal, hanya belum mencatat.

## Yang baru di v1.7.0
- **Cetak / PDF grafik** di halaman **Laporan**: pilih cetak **Tabel laporan** (seperti sebelumnya) atau **Grafik**.
  - Untuk Grafik, centang grafik yang diinginkan (ringkasan periode, angka ringkas, tren harian, 30 hari terakhir,
    bulan ini vs bulan lalu, tahun ini per bulan, rata-rata per hari, per sesi, tabel detail per hari, per jam, jenis
    pengunjung, semester, program studi, jenis kelamin). Donat semester/prodi dicentang mengikuti **Pengaturan**.
  - Memakai periode **Dari–Sampai** di halaman laporan. Filter jenis pengunjung dan sesi tidak berlaku untuk grafik.
    Grafik "30 hari terakhir", "Bulan ini dan bulan lalu", "Tahun ini", dan angka ringkas dihitung per tanggal cetak.
  - **Header, footer, ukuran kertas, orientasi, dan margin mengikuti template** yang dipilih (termasuk gambar borderless).
    Halaman baru dibuat otomatis bila grafik tidak muat.
  - Hasilnya berupa gambar beresolusi tinggi (warna terang, latar putih). Di dialog cetak pilih skala 100%, margin
    "None", dan aktifkan "Grafik latar belakang"; untuk PDF pilih "Simpan sebagai PDF".
  - Izin yang dipakai sama dengan cetak tabel (`reports.export`). Tidak ada perubahan database.
- **Upgrade dari v1.6.0:** cukup timpa berkas (pertahankan `.env` dan `writable/`); tidak perlu migrasi.

## Yang baru di v1.6.0
- **Live Monitor** (menu *Live Monitor*, izin `live.view`): menampilkan check-in terbaru secara realtime.
  - Layar menarik data dari API/database sumber setiap beberapa detik (default 10 detik) dan memeriksa data baru
    setiap 3 detik. Beberapa orang yang check-in bersamaan ditampilkan **bergantian** (default 6 detik per orang;
    bila antrean panjang jedanya dipercepat).
  - Pengunjung yang **terdaftar sebagai anggota**: tampil detail anggota (kode/NIRM, prodi, semester, kelas, jenis,
    jenis kelamin). Yang **bukan anggota**: tampil **JSON asli dari API**. Nomor telepon/email tidak pernah ditampilkan.
  - Bila tidak ada check-in baru, layar tetap memperlihatkan check-in terakhir beserta keterangan "x menit lalu".
    Membuka ulang halaman tidak memutar ulang antrean lama. Riwayat 10 check-in terakhir bisa diklik.
  - Tombol **Layar penuh** untuk layar lobi. Semua isi dari API dirender sebagai teks (aman dari HTML/skrip).
  - Atur di **Pengaturan → Live monitor**: interval tarik API (0 = mati), interval pemeriksaan, lama tampil per
    orang, dan batas usia check-in yang masuk antrean (lebih tua dari itu hanya masuk riwayat).
  - Penarikan live yang tidak membawa data baru, atau kegagalan API yang sama berulang, tidak memenuhi log sinkronisasi.
- **JSON asli** tiap kunjungan dari API kini disimpan (kolom `visits.raw`) agar bisa ditampilkan di Live Monitor.
  Kunjungan lama (sebelum v1.6.0) dan input manual/import tidak memilikinya.
- **Lama sesi login** (keluar otomatis bila tidak ada aktivitas): diisi saat instalasi dan ditulis ke `.env`
  (`session.expiration`, dalam detik; bawaan 7200 = 2 jam). Bisa diubah kapan saja di **Pengaturan → Keamanan login**
  (5–43200 menit); kolom dikosongkan = mengikuti `.env`. Dicek di server, jadi cookie lama tidak bisa dipakai lagi
  setelah lewat batas, dan halaman login menjelaskan alasannya. Dashboard/Live Monitor yang dibiarkan terbuka dihitung
  sebagai aktivitas, sehingga layar lobi tidak ikut keluar. Instalasi lama tanpa `session.expiration` tetap 2 jam.
- **Rata-rata per sesi** di dashboard (kartu, tabel, dan grafik per hari) dibulatkan ke bawah tanpa desimal.
- **Upgrade dari v1.5.0:** timpa berkas (pertahankan `.env` dan `writable/`), masuk sebagai superadmin, buka
  **Migrasi Database** lalu klik **Jalankan migrasi**. Role yang sudah boleh melihat dashboard otomatis boleh
  membuka Live Monitor; atur ulang di **Role & Hak Akses** bila perlu.

## Yang baru di v1.5.0
- **PWA:** aplikasi bisa dipasang di layar utama/desktop (menu **Pasang aplikasi** di menu pengguna atau ikon pasang di
  browser), tampil tanpa bilah alamat, dengan halaman offline. Hanya berkas statis (CSS/JS/ikon) yang disimpan;
  halaman dan data selalu dari server, jadi tidak pernah menampilkan data lama.
- **Ikon dan favicon baru** (`public/assets/icons/`, `public/favicon.ico`): PNG 192/512, maskable, apple-touch-icon, SVG.
- **Perbaikan v1.4.1:** pada Windows, `php spark serve` mengarahkan ke `/\/install` (error 400) karena
  `dirname('/index.php')` di Windows menghasilkan `\`. Pendeteksi alamat kini tidak memakai `dirname`.
- Upgrade dari v1.4.0: timpa berkas (pertahankan `.env` dan `writable/`). Tanpa migrasi database.

### Syarat PWA
Browser hanya memasang PWA dari **HTTPS** atau **localhost**. `http://localhost:8080` bisa; `http://perpus-app.test`
(HTTP biasa) tidak akan menawarkan pemasangan, tetapi aplikasi tetap berjalan normal. Di Laragon aktifkan SSL
(Menu → Apache → SSL) atau pakai `localhost`. iPhone/iPad: Share → *Add to Home Screen*.
Ikon diganti dengan menimpa berkas di `public/assets/icons/` dengan nama dan ukuran yang sama.

## Yang baru di v1.4.0
- **Halaman pemasangan `/install`** (pemeriksaan sistem, pembuatan database, `.env`, tabel, akun superadmin).
- **Folder `writable/` lengkap dan dibuat ulang otomatis** (`cache`, `session`, `logs`, `debugbar`, `uploads`,
  `backups`, `imports`). Paket sebelumnya tidak menyertakan `writable/cache` sehingga aplikasi gagal jalan.
- **Pesan CSRF yang jelas** (status 419) menggantikan `SecurityException`, lengkap dengan penyebabnya.
- **`app.baseURL` boleh dikosongkan**; di host lokal (`localhost`, `*.test`, IP lokal) alamat yang dibuka
  diikuti otomatis. Di server publik nilai `.env` tetap dipakai dan halaman login memberi peringatan bila berbeda.
- **Nama cookie sesi unik** (`pustakapantau_session`) agar tidak bertabrakan dengan aplikasi CI4 lain di `localhost`
  yang memakai `ci_session`. Pengguna yang sedang masuk perlu login ulang sekali setelah upgrade.
- Upgrade dari v1.3.x: timpa berkas (pertahankan `.env` dan `writable/`). Tanpa migrasi database.

## Yang baru di v1.3.0
- Backup otomatis lewat cron dan tombol Restore. Tidak ada perubahan struktur tabel.

## Yang baru di v1.2.0
- Halaman Backup Database dan Migrasi Database. Tidak ada perubahan struktur tabel dari v1.1.x.

## Yang baru di v1.1.1
- Kartu rata-rata pagi, siang, dan malam dibulatkan ke bawah (tanpa desimal). Tidak ada perubahan database.

## Yang baru di v1.1.0
- Semester, program studi, dan kelas pada kunjungan dan anggota (manual, import, sinkron).
- Grafik donat di dashboard: semester, program studi, keduanya, atau disembunyikan (**Pengaturan**).
  Kunjungan tanpa data tersebut (mis. dosen/umum) tidak dihitung dalam persentase.
- Pemetaan siap pakai untuk JSON mesin RFID dan peringatan bila "ID unik" ternyata tidak unik.

## Mesin RFID perpustakaan
Sumber Data → Tambah → **Isi pemetaan untuk mesin RFID perpustakaan**, lalu isi URL dan autentikasi.

    {"status":"ok","rows":1,"since":"2026-12-10 16:41:59","data":[
      {"ID":42,"MESIN":"PERPUSTAKAAN","USERID":10001,"HARI":"SENIN","CHECKTIME":"2026-12-14 07:05:49",
       "NIRM":"2025000001","NAMA":"Nama Mahasiswa","JENISKELAMIN":"L","KELAS":"3SIA1",
       "SEMESTER":"3","PRODI":"41","KETPRODI":"Sistem Informasi"}]}

| Field JSON | Dipakai sebagai |
|---|---|
| `NIRM` | Kode anggota |
| `NAMA`, `JENISKELAMIN` | Nama, jenis kelamin (L/P) |
| `CHECKTIME` | Waktu kunjungan |
| `SEMESTER`, `KETPRODI`, `KELAS` | Semester, program studi, kelas |
| `ID` (ID mesin), `USERID`, `HARI`, `MESIN`, `PRODI` | Tidak disimpan |

**Jangan** memetakan `ID` sebagai "ID unik": nilainya sama untuk semua tap dari satu mesin. Biarkan kosong;
duplikat dikenali dari NIRM, nama, dan waktu. Pemetaan siap pakai mengirim parameter `since`; sesuaikan
bila API Anda memakai nama lain.

## Kebutuhan
PHP 8.5 (minimal 8.2) dengan ekstensi intl, mbstring, mysqli, curl, openssl, zip, simplexml.
Diuji pada PHP 8.3.6 + MariaDB. Belum dijalankan pada PHP 8.5.

## Instalasi lewat terminal (alternatif)
1. Buat database: `CREATE DATABASE perpus CHARACTER SET utf8mb4;`
2. Salin `.env.example` menjadi `.env`, isi koneksi database (`app.baseURL` boleh dikosongkan).
3. `php spark app:install --password "SandiAwalAnda"` (tambahkan `--demo` untuk data contoh).
4. Coba lokal: `php spark serve`. Di server, arahkan document root ke folder `public/`.
5. Folder `writable/` harus bisa ditulis web server.
6. Masuk sebagai `superadmin`; aplikasi meminta ganti sandi. Lalu ubah email akun superadmin
   di menu Pengguna agar fitur lupa sandi berfungsi.

## Instalasi tanpa terminal (shared hosting)
1. Impor `database.sql` lewat phpMyAdmin ke database kosong.
2. Buat `.env` dari `.env.example`, lalu isi `encryption.key = hex2bin:` diikuti 64 karakter
   heksadesimal acak buatan Anda sendiri (jangan memakai contoh dari internet).
3. Masuk: `superadmin` / `GantiSaya#2026` (wajib diganti saat masuk pertama).

## Sinkronisasi otomatis
Dashboard yang terbuka akan menarik data sesuai interval di **Pengaturan**. Agar tetap berjalan
saat tidak ada yang membuka aplikasi, pasang cron tiap menit:

    * * * * * cd /path/ke/perpus-app && php spark sync:run >> writable/logs/cron.log 2>&1

### Format API yang didukung
Metode GET/POST, autentikasi Bearer / API key / Basic, parameter rentang waktu dan halaman bisa diatur.
Contoh balasan dengan *Path data* = `data.items`:

    {"data":{"items":[{"id":"101","member":{"code":"AGT0001"},"name":"","time":"2026-12-14 09:30:00"}]}}

Pemetaan: ID unik = `id`, Kode anggota = `member.code`, Waktu = `time`.
Bila kode cocok dengan data Anggota, nama/jenis/instansi dilengkapi otomatis.

### Sumber database
Isi host, akun (sebaiknya hanya-baca), tabel atau VIEW, dan nama kolom. Kolom ID unik harus unik.
PostgreSQL ada sebagai pilihan tetapi belum diuji.

## Lupa sandi (SMTP)
Pengaturan → Email SMTP. Untuk Gmail: `smtp.gmail.com`, port 587, TLS, gunakan *App Password*.

## Cetak laporan
Laporan → pilih template → **Cetak / PDF**. Di dialog cetak gunakan skala 100%, margin *None*,
aktifkan *Background graphics*. Borderless menempel ke tepi di PDF; printer fisik tetap memiliki
area tak tercetak kecuali mendukung borderless printing.

## Catatan
- Ceklis "Saya bukan robot" adalah perlindungan dasar (token + honeypot + jeda waktu + pembatasan
  percobaan), bukan CAPTCHA penuh. Untuk aplikasi yang terbuka ke internet, pertimbangkan
  menambah Cloudflare Turnstile atau reCAPTCHA.
- Data kunjungan yang dihapus disembunyikan (soft delete) sehingga tidak masuk lagi saat sinkron.
- Rata-rata per hari/sesi dibagi jumlah hari yang memiliki kunjungan.
- Cetak rincian dibatasi 10.000 baris; gunakan rekap untuk periode panjang.
- Cadangkan database dan `.env` (tanpa encryption key yang sama, sandi SMTP/API harus diisi ulang).
