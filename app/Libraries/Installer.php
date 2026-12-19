<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\MigrationRunner;
use RuntimeException;

/** Logika pemasangan: dipakai halaman /install (web) */
class Installer
{
    public const LOCK = WRITEPATH . 'installed.lock';

    /** Sudah terpasang? Instalasi lama (v1.0–1.3) atau database yang diimpor manual dikenali dari isi tabel users */
    public static function isInstalled(): bool
    {
        if (is_file(self::LOCK)) {
            return true;
        }
        try {
            $db = db_connect();
            if ($db->tableExists('users') && $db->table('users')->countAllResults() > 0) {
                self::writeLock();

                return true;
            }
        } catch (\Throwable) {
            // .env belum ada / database belum bisa dihubungi: berarti belum terpasang
        }

        return false;
    }

    public static function writeLock(): void
    {
        @file_put_contents(self::LOCK, 'Terpasang ' . date('Y-m-d H:i:s') . "\n");
    }

    /**
     * @return list<array{label:string, ok:bool, detail:string, critical:bool}>
     */
    public static function requirements(): array
    {
        $rows = [];
        $add  = static function (string $label, bool $ok, string $detail, bool $critical = true) use (&$rows): void {
            $rows[] = ['label' => $label, 'ok' => $ok, 'detail' => $detail, 'critical' => $critical];
        };
        $add('Versi PHP 8.2 atau lebih baru', PHP_VERSION_ID >= 80200, 'Terpasang: ' . PHP_VERSION . ' (disarankan 8.5)');
        foreach ([
            ['intl', true, 'Wajib untuk CodeIgniter 4'], ['mbstring', true, 'Wajib untuk CodeIgniter 4'], ['mysqli', true, 'Wajib untuk koneksi MySQL'],
            ['curl', false, 'Untuk sinkron dari API'], ['zip', false, 'Untuk import/ekspor Excel'], ['simplexml', false, 'Untuk import Excel'],
            ['openssl', false, 'Untuk email SMTP terenkripsi'], ['zlib', false, 'Untuk backup .sql.gz'],
        ] as [$ext, $critical, $why]) {
            $on = extension_loaded($ext);
            $add("Ekstensi PHP {$ext}", $on, $on ? 'Aktif' : "Belum aktif. {$why}. Aktifkan di php.ini (hilangkan tanda ; pada extension={$ext}) lalu restart server.", $critical);
        }
        $problems = Storage::ensure();
        foreach (Storage::DIRS as $d) {
            $add("Folder writable/{$d}", ! isset($problems[$d]), isset($problems[$d]) ? ucfirst($problems[$d]) . '. Beri izin tulis untuk user PHP/web server pada folder ini.' : 'Siap ditulis');
        }
        $env   = ROOTPATH . '.env';
        $envOk = is_file($env) ? is_writable($env) : is_writable(rtrim(ROOTPATH, '/\\'));
        $add('Berkas .env bisa dibuat/ditulis', $envOk, $envOk ? 'Siap' : 'Folder aplikasi atau berkas .env tidak bisa ditulis. Beri izin tulis, atau buat .env manual dari .env.example.');

        return $rows;
    }

    public static function blocked(array $requirements): bool
    {
        foreach ($requirements as $r) {
            if ($r['critical'] && ! $r['ok']) {
                return true;
            }
        }

        return false;
    }

    /** Nilai .env yang sudah ada, untuk mengisi form */
    public static function currentEnv(): array
    {
        $out  = [];
        $file = ROOTPATH . '.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/', $line, $m) && $line[0] !== '#') {
                    $out[$m[1]] = trim($m[2], " \t'\"");
                }
            }
        }

        return $out;
    }

    /**
     * Memasang aplikasi. Semua langkah memakai koneksi dari form (bukan .env), karena .env baru ditulis di akhir.
     *
     * @param array<string,mixed> $in
     */
    public static function install(array $in): void
    {
        @set_time_limit(300);
        if (str_contains((string) $in['db_pass'], '${')) {
            // DotEnv CI4 mengganti ${NAMA} dengan variabel lingkungan, sehingga kata sandi ini akan terbaca salah
            throw new RuntimeException('Kata sandi database yang memuat karakter "${" tidak bisa disimpan di berkas .env. Ganti kata sandi database lalu coba lagi.');
        }
        $cfg = [
            'host' => (string) $in['db_host'], 'port' => (int) $in['db_port'], 'name' => (string) $in['db_name'],
            'user' => (string) $in['db_user'], 'pass' => (string) $in['db_pass'],
        ];

        // 1. Koneksi ke server (tanpa memilih database), lalu buat database bila diminta
        mysqli_report(MYSQLI_REPORT_OFF);
        $link = @new \mysqli($cfg['host'], $cfg['user'], $cfg['pass'], '', $cfg['port']);
        if ($link->connect_errno) {
            throw new RuntimeException('Tidak bisa terhubung ke MySQL: ' . $link->connect_error . '. Periksa host, port, username, dan kata sandi.');
        }
        $link->set_charset('utf8mb4');
        $quoted = '`' . str_replace('`', '``', $cfg['name']) . '`';
        if (! empty($in['create_db'])) {
            if (! $link->query("CREATE DATABASE IF NOT EXISTS {$quoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                throw new RuntimeException('Database tidak bisa dibuat: ' . $link->error . '. Buat database secara manual lalu hilangkan centang "Buat database bila belum ada".');
            }
        }
        if (! $link->select_db($cfg['name'])) {
            throw new RuntimeException("Database \"{$cfg['name']}\" belum ada atau tidak bisa diakses. Centang \"Buat database bila belum ada\" atau buat lewat phpMyAdmin.");
        }
        $link->close();

        // 2. Koneksi CodeIgniter dengan data dari form
        $db = \Config\Database::connect([
            'DSN' => '', 'hostname' => $cfg['host'], 'username' => $cfg['user'], 'password' => $cfg['pass'], 'database' => $cfg['name'],
            'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true, 'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci', 'swapPre' => '', 'encrypt' => false, 'compress' => false, 'strictOn' => false,
            'failover' => [], 'port' => $cfg['port'], 'numberNative' => false,
        ], false);
        $db->initialize();

        // Jangan menimpa database yang sudah dipakai
        if ($db->tableExists('users') && $db->table('users')->countAllResults() > 0) {
            throw new RuntimeException('Database ini sudah berisi data pengguna. Pakai database kosong, atau bila aplikasi memang sudah terpasang, hapus tanda pemasangan dengan membuat berkas writable/installed.lock.');
        }

        // 3. Tabel, data awal, akun superadmin
        $runner = new MigrationRunner(config(\Config\Migrations::class), $db);
        $runner->setNamespace('App');
        if (! $runner->latest()) {
            throw new RuntimeException('Migrasi gagal. Lihat writable/logs untuk detailnya.');
        }
        (new \App\Database\Seeds\BaseSeeder(config('Database'), $db))->run();
        $role = $db->table('roles')->where('slug', 'superadmin')->get()->getRow();
        $db->table('users')->insert([
            'role_id' => $role->id, 'name' => $in['admin_name'], 'username' => $in['admin_username'], 'email' => $in['admin_email'],
            'password' => password_hash((string) $in['admin_password'], PASSWORD_DEFAULT), 'must_change_password' => 0,
        ]);
        if (! empty($in['institution'])) {
            $db->table('settings')->replace(['key' => 'institution', 'value' => (string) $in['institution']]);
        }
        if (! empty($in['demo'])) {
            (new \App\Database\Seeds\DemoSeeder(config('Database'), $db))->run();
        }
        // Catatan audit pertama ditulis lewat koneksi installer sendiri (.env belum ditulis, jadi db_connect() belum menunjuk ke sini)
        $db->resetDataCache(); // daftar tabel di-cache dari pemeriksaan awal, sebelum migrasi
        if ($db->tableExists('audit_logs')) {
            $db->table('audit_logs')->insert([
                'created_at' => date('Y-m-d H:i:s'), 'user_id' => null, 'username' => 'sistem (instalasi)', 'category' => 'system',
                'action' => 'system.install', 'status' => 'ok', 'entity' => 'user', 'summary' => 'Aplikasi dipasang, akun superadmin ' . mb_substr((string) $in['admin_username'], 0, 50) . ' dibuat',
                'details' => json_encode(['meta' => ['versi' => defined('APP_VERSION') ? APP_VERSION : null, 'demo' => ! empty($in['demo'])]], JSON_UNESCAPED_UNICODE),
                'ip' => isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null,
            ]);
        }
        $db->close();

        // 4. .env dan penanda terpasang ditulis terakhir
        self::writeEnv([
            'CI_ENVIRONMENT' => $in['environment'], 'app.baseURL' => $in['base_url'], 'app.appTimezone' => $in['timezone'],
            'session.expiration' => (string) (max(5, min(43200, (int) ($in['session_minutes'] ?? 120))) * 60),
            'database.default.hostname' => $cfg['host'], 'database.default.database' => $cfg['name'],
            'database.default.username' => $cfg['user'], 'database.default.password' => $cfg['pass'],
            'database.default.DBDriver' => 'MySQLi', 'database.default.port' => (string) $cfg['port'],
        ]);
        self::writeLock();
    }

    /** Menulis/menggabungkan .env. encryption.key yang sudah ada tidak diganti (kata sandi SMTP tersimpan terenkripsi) */
    public static function writeEnv(array $values): void
    {
        $file  = ROOTPATH . '.env';
        $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : [];
        $hasKey = false;
        foreach ($lines as $l) {
            if (preg_match('/^\s*encryption\.key\s*=\s*\S+/', $l)) {
                $hasKey = true;
            }
        }
        if (! $hasKey) {
            $values['encryption.key'] = 'hex2bin:' . bin2hex(random_bytes(32));
        }
        foreach ($values as $key => $val) {
            $line  = $key . ' = ' . self::quote((string) $val);
            $found = false;
            foreach ($lines as $i => $l) {
                if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/', $l)) {
                    $lines[$i] = $line;
                    $found     = true;
                    break;
                }
            }
            if (! $found) {
                $lines[] = $line;
            }
        }
        if (@file_put_contents($file, implode(PHP_EOL, $lines) . PHP_EOL) === false) {
            throw new RuntimeException('Berkas .env tidak bisa ditulis. Database sudah siap; buat .env secara manual dengan isi:' . PHP_EOL . implode(PHP_EOL, array_map(
                static fn ($l) => str_starts_with($l, 'database.default.password') ? 'database.default.password = (kata sandi Anda)' : $l,
                array_slice($lines, 0, 40),
            )));
        }
    }

    /** Kutip nilai .env agar spasi, #, $ dan tanda kutip aman */
    public static function quote(string $v): string
    {
        if (str_starts_with($v, 'hex2bin:')) {
            return $v;
        }

        return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $v) . "'";
    }
}
