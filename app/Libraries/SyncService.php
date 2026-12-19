<?php

namespace App\Libraries;

use DateTime;
use DateTimeZone;
use RuntimeException;

/** Menarik data pengunjung dari API atau database eksternal secara inkremental */
class SyncService
{
    public const FIELDS = [
        'external_id' => 'ID unik', 'member_code' => 'Kode anggota', 'name' => 'Nama', 'visitor_type' => 'Jenis pengunjung',
        'gender' => 'Jenis kelamin', 'semester' => 'Semester', 'study_program' => 'Program studi', 'class_name' => 'Kelas',
        'institution' => 'Instansi', 'purpose' => 'Keperluan',
        'visited_at' => 'Waktu kunjungan', 'visit_time' => 'Jam (bila terpisah)',
    ];

    private const DUPLICATE_ID = 'Field "ID unik" berisi nilai yang sama untuk kunjungan berbeda (mis. ID mesin). Kosongkan pemetaan ID unik.';
    private const BATCH = 500;
    private const MAX_BATCHES = 40;

    public function runDue(string $by, bool $force = false): array
    {
        if (DatabaseBackup::restoring() || (! $force && Settings::get('sync_enabled') !== '1')) {
            return [];
        }
        $out    = [];
        $cutoff = time() - Settings::syncMinutes() * 60 + 5;
        foreach (db_connect()->table('data_sources')->where('active', 1)->get()->getResultArray() as $src) {
            if ($force || ! $src['last_run_at'] || strtotime($src['last_run_at']) <= $cutoff) {
                $out[] = $this->run($src, $by);
            }
        }

        return $out;
    }

    /**
     * @param ?string $from Rentang manual (Y-m-d H:i:s). Kosong = lanjut dari sinkron terakhir.
     */
    public function run(array $src, string $by, ?string $from = null, ?string $to = null, bool $quiet = false): array
    {
        @set_time_limit(300);
        $db   = db_connect();
        $lock = 'perpus_sync_' . $db->database . '_' . $src['id'];
        if (! (int) $db->query('SELECT GET_LOCK(?, 0) l', [$lock])->getRow()->l) {
            return ['name' => $src['name'], 'status' => 'busy', 'message' => 'Sinkronisasi sedang berjalan.', 'inserted' => 0];
        }

        $start  = date('Y-m-d H:i:s');
        $stats  = ['fetched' => 0, 'inserted' => 0, 'skipped' => 0];
        $status = 'ok';
        $newest = null;
        $repeat = false; // kegagalan yang sama berulang pada penarikan live: tidak perlu dicatat lagi
        try {
            $cfg = self::config($src);
            if (! $from) {
                $base = $src['cursor_time'] ?: date('Y-m-d 00:00:00', strtotime('-' . (int) ($cfg['initial_days'] ?? 30) . ' days'));
                // Mundur beberapa menit untuk menangkap data yang terlambat masuk; duplikat diabaikan
                $from = date('Y-m-d H:i:s', strtotime($base) - 60 * (int) ($cfg['overlap_minutes'] ?? 5));
            }
            $to ??= date('Y-m-d H:i:s');
            $batches = $src['type'] === 'api' ? $this->fetchApi($cfg, $from, $to) : $this->fetchDb($cfg, $from, $to);
            foreach ($batches as $rows) {
                $this->store($src, $rows, $from, $to, $stats, $newest);
            }
            $message = "Diambil {$stats['fetched']}, baru {$stats['inserted']}, dilewati {$stats['skipped']}.";
        } catch (\Throwable $e) {
            $status  = 'error';
            $message = mb_substr($e->getMessage(), 0, 480);
            $repeat  = $quiet && $src['last_status'] === 'error' && $src['last_message'] === $message;
            if (! $repeat) {
                log_message('error', 'Sync #{id}: {msg}', ['id' => $src['id'], 'msg' => $e->getMessage()]);
            }
        }

        $update = ['last_run_at' => $start, 'last_status' => $status, 'last_message' => $message];
        if ($status === 'ok') {
            $update['last_success_at'] = date('Y-m-d H:i:s');
            // Posisi terakhir tidak pernah mundur dan tidak melewati waktu sekarang
            $newest = $newest ? min($newest, date('Y-m-d H:i:s')) : null;
            if ($newest && $newest > (string) $src['cursor_time']) {
                $update['cursor_time'] = $newest;
            }
        }
        $db->table('data_sources')->where('id', $src['id'])->update($update);
        // Penarikan live monitor yang tidak membawa data baru tidak perlu memenuhi log
        if (! ($quiet && (($status === 'ok' && $stats['inserted'] === 0) || $repeat))) {
            $db->table('sync_logs')->insert([
                'source_id' => $src['id'], 'run_by' => $by, 'started_at' => $start, 'finished_at' => date('Y-m-d H:i:s'),
                'status' => $status, 'message' => $message,
            ] + $stats);
        }
        $db->query('SELECT RELEASE_LOCK(?)', [$lock]);

        // Audit: sinkron manual selalu dicatat; yang otomatis hanya bila membawa data baru atau gagal dengan pesan baru
        $sameError = $status === 'error' && $src['last_status'] === 'error' && $src['last_message'] === $message;
        if ($by === 'manual' || $stats['inserted'] > 0 || ($status === 'error' && ! $sameError)) {
            $label = ['manual' => 'manual', 'cron' => 'otomatis (cron)', 'dashboard' => 'otomatis (dashboard)', 'live' => 'otomatis (live monitor)'][$by] ?? $by;
            Audit::log('sync.run', "Sinkronisasi {$label}: {$src['name']} — " . Audit::scrub($message), [
                'entity' => 'source', 'entity_id' => $src['id'], 'status' => $status === 'ok' ? 'ok' : 'fail',
                'meta' => ['sumber' => $src['name'], 'dijalankan_oleh' => $by, 'rentang_dari' => $from, 'rentang_sampai' => $to] + $stats,
            ]);
        }

        return ['name' => $src['name'], 'status' => $status, 'message' => $message] + $stats;
    }

    public static function config(array $src): array
    {
        $cfg = json_decode((string) $src['config'], true) ?: [];
        foreach (['auth_secret', 'db_pass'] as $k) {
            if (! empty($cfg[$k])) {
                $cfg[$k] = Settings::decrypt($cfg[$k]);
            }
        }

        return $cfg;
    }

    public static function idWarning(array $src, array $rows): ?string
    {
        $field = self::config($src)['map']['external_id'] ?? '';
        if ($field === '') {
            return null;
        }
        $ids = array_map(static fn ($r) => json_encode(self::dig($r, $field, true)), $rows);

        return count($ids) === count(array_unique($ids)) ? null : self::DUPLICATE_ID;
    }

    /** Uji koneksi dan kembalikan beberapa baris contoh mentah */
    public function test(array $src): array
    {
        $cfg  = self::config($src);
        $from = date('Y-m-d H:i:s', strtotime('-' . (int) ($cfg['initial_days'] ?? 30) . ' days'));
        $to   = date('Y-m-d H:i:s');
        $gen  = $src['type'] === 'api' ? $this->fetchApi($cfg, $from, $to, 1) : $this->fetchDb($cfg, $from, $to, 1, 5);
        foreach ($gen as $rows) {
            return $rows;
        }

        return [];
    }

    // ---------------- API ----------------

    private function fetchApi(array $cfg, string $from, string $to, int $maxPages = self::MAX_BATCHES): \Generator
    {
        $format = $cfg['date_format'] ?: 'Y-m-d H:i:s';
        $page   = 1;
        $prev   = null;
        while ($page <= $maxPages) {
            $query = self::pairs($cfg['query'] ?? '', '=');
            if (! empty($cfg['from_param'])) {
                $query[$cfg['from_param']] = date($format, strtotime($from));
            }
            if (! empty($cfg['to_param'])) {
                $query[$cfg['to_param']] = date($format, strtotime($to));
            }
            if (! empty($cfg['page_param'])) {
                $query[$cfg['page_param']] = $page;
            }
            if (! empty($cfg['limit_param'])) {
                $query[$cfg['limit_param']] = (int) ($cfg['limit'] ?: 100);
            }
            $json = $this->request($cfg, $query);
            $rows = self::dig($json, $cfg['data_path'] ?? '');
            if (! is_array($rows) || ($rows && ! array_is_list($rows))) {
                throw new RuntimeException('Data daftar tidak ditemukan pada "path data" yang diatur.');
            }
            $hash = md5(json_encode($rows));
            if (! $rows || $hash === $prev) {
                return;
            }
            $prev = $hash;
            yield $rows;
            if (empty($cfg['page_param'])) {
                return;
            }
            $page++;
        }
        if ($maxPages > 1) {
            throw new RuntimeException('Data melebihi ' . $maxPages . ' halaman. Perbesar limit atau tarik per rentang tanggal.');
        }
    }

    private function request(array $cfg, array $query): mixed
    {
        $url = (string) ($cfg['url'] ?? '');
        if (! preg_match('#^https?://#i', $url)) {
            throw new RuntimeException('URL API harus diawali http:// atau https://');
        }
        $headers = ['Accept: application/json'];
        foreach (self::pairs($cfg['headers'] ?? '', ':') as $k => $v) {
            $headers[] = "{$k}: {$v}";
        }
        $secret = (string) ($cfg['auth_secret'] ?? '');
        switch ($cfg['auth_type'] ?? 'none') {
            case 'bearer':
                $headers[] = 'Authorization: Bearer ' . $secret;
                break;
            case 'apikey':
                $headers[] = ($cfg['auth_name'] ?: 'X-API-Key') . ': ' . $secret;
                break;
            case 'basic':
                $headers[] = 'Authorization: Basic ' . base64_encode(($cfg['auth_name'] ?? '') . ':' . $secret);
                break;
        }
        $post = ($cfg['method'] ?? 'GET') === 'POST';
        if (! $post && $query) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        if ($post) {
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($query)]);
        }
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($body === false) {
            throw new RuntimeException('Gagal menghubungi API: ' . curl_error($ch));
        }
        if ($code < 200 || $code >= 300) {
            throw new RuntimeException("API membalas HTTP {$code}.");
        }
        $json = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Balasan API bukan JSON yang valid.');
        }

        return $json;
    }

    // ---------------- DATABASE ----------------

    private function fetchDb(array $cfg, string $from, string $to, int $max = self::MAX_BATCHES, int $size = self::BATCH): \Generator
    {
        $ident = static function (string $v, string $label): string {
            if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $v)) {
                throw new RuntimeException("Nama {$label} tidak valid.");
            }

            return '`' . str_replace('.', '`.`', $v) . '`';
        };
        $driver = ($cfg['db_driver'] ?? 'MySQLi') === 'Postgre' ? 'Postgre' : 'MySQLi';
        $q      = static fn (string $sql) => $driver === 'Postgre' ? str_replace('`', '"', $sql) : $sql;
        $db     = \Config\Database::connect([
            'DSN' => '', 'hostname' => $cfg['db_host'] ?? '', 'port' => (int) ($cfg['db_port'] ?? 3306),
            'username' => $cfg['db_user'] ?? '', 'password' => $cfg['db_pass'] ?? '', 'database' => $cfg['db_name'] ?? '',
            'DBDriver' => $driver, 'DBDebug' => true, 'charset' => $driver === 'Postgre' ? 'utf8' : 'utf8mb4',
            'DBCollat' => 'utf8mb4_general_ci',
        ], false);

        $map  = array_filter($cfg['map'] ?? []);
        $time = $ident($map['visited_at'] ?? '', 'kolom waktu');
        $key  = $ident($map['external_id'] ?? '', 'kolom ID unik');
        $cols = [];
        foreach (array_unique(array_values($map)) as $c) {
            $cols[] = $ident($c, 'kolom') . ' AS ' . '`' . str_replace('.', '_', $c) . '`';
        }
        $table = $ident($cfg['db_table'] ?? '', 'tabel');
        // Kolom tanggal dan jam terpisah: saring berdasarkan tanggal saja
        $split = ! empty($map['visit_time']);
        $lo    = $split ? substr($from, 0, 10) : $from;
        $hi    = $split ? substr($to, 0, 10) : $to;
        $last  = null;
        for ($i = 0; $i < $max; $i++) {
            $sql    = "SELECT " . implode(', ', $cols) . ", {$time} AS `__t`, {$key} AS `__k` FROM {$table} WHERE {$time} >= ? AND {$time} <= ?";
            $params = [$lo, $hi];
            if ($last) {
                $sql .= " AND ({$time} > ? OR ({$time} = ? AND {$key} > ?))";
                array_push($params, $last[0], $last[0], $last[1]);
            }
            $rows = $db->query($q($sql . " ORDER BY {$time}, {$key} LIMIT " . $size), $params)->getResultArray();
            if (! $rows) {
                return;
            }
            $end  = end($rows);
            $last = [$end['__t'], $end['__k']];
            yield array_map(static function (array $r) use ($map) {
                $o = [];
                foreach (array_unique(array_values($map)) as $c) {
                    $o[$c] = $r[str_replace('.', '_', $c)];
                }

                return $o;
            }, $rows);
            if (count($rows) < $size) {
                return;
            }
        }
        if ($max > 1) {
            throw new RuntimeException('Data terlalu banyak untuk sekali sinkron. Tarik per rentang tanggal.');
        }
    }

    // ---------------- SIMPAN ----------------

    private function store(array $src, array $rows, string $from, string $to, array &$stats, ?string &$newest): void
    {
        $cfg   = self::config($src);
        $map   = array_filter($cfg['map'] ?? []);
        $items = [];
        foreach ($rows as $row) {
            $stats['fetched']++;
            $v = [];
            foreach ($map as $field => $path) {
                $val       = self::dig($row, $path, true);
                $v[$field] = is_scalar($val) ? trim((string) $val) : '';
            }
            $raw = $v['visited_at'] ?? '';
            if (! empty($v['visit_time'])) {
                $raw = substr($raw, 0, 10) . ' ' . $v['visit_time'];
            }
            $at = self::parseTime($raw);
            if (! $at || (($v['name'] ?? '') === '' && ($v['member_code'] ?? '') === '')) {
                $stats['skipped']++;

                continue;
            }
            // Rentang diterapkan juga di sisi aplikasi (API bisa mengabaikan filter)
            if ($at < $from || $at > $to) {
                $stats['skipped']++;

                continue;
            }
            $ext = ($v['external_id'] ?? '') !== '' ? $v['external_id']
                : sha1(($v['member_code'] ?? '') . '|' . ($v['name'] ?? '') . '|' . $at);
            $v['at']  = $at;
            $v['raw'] = $row;
            $ext      = mb_substr($ext, 0, 100);
            if (isset($items[$ext]) && $items[$ext]['at'] !== $at) {
                throw new RuntimeException(self::DUPLICATE_ID);
            }
            if (($v['visitor_type'] ?? '') === '') {
                $v['default_type'] = (string) ($cfg['default_type'] ?? '');
            }
            $items[$ext] = $v;
            $newest                         = max((string) $newest, $at);
        }
        if (! $items) {
            return;
        }
        $db     = db_connect();
        $exists = array_column($db->table('visits')->select('external_id, visited_at')->where('source_id', $src['id'])
            ->whereIn('external_id', array_map('strval', array_keys($items)))->get()->getResultArray(), 'visited_at', 'external_id');
        // ID yang sama dengan waktu berbeda berarti kolom itu bukan ID unik (mis. ID mesin)
        foreach (($map['external_id'] ?? '') !== '' ? $exists : [] as $ext => $time) {
            if (isset($items[$ext]) && $items[$ext]['at'] !== $time) {
                throw new RuntimeException(self::DUPLICATE_ID);
            }
        }
        $members = [];
        $codes   = array_values(array_unique(array_filter(array_column($items, 'member_code'), 'strlen')));
        if ($codes) {
            foreach ($db->table('members')->whereIn('member_code', $codes)->get()->getResultArray() as $m) {
                $members[mb_strtolower($m['member_code'])] = $m;
            }
        }
        $insert = [];
        foreach ($items as $ext => $v) {
            if (isset($exists[$ext])) {
                $stats['skipped']++;

                continue;
            }
            $member = $members[mb_strtolower($v['member_code'] ?? '')] ?? null;
            if (! empty($v['default_type']) && empty($member['type'])) {
                $v['visitor_type'] = $v['default_type'];
            }
            $json     = json_encode($v['raw'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            $insert[] = Visitors::row($v, $member, $v['at'])
                + ['raw' => $json !== false && strlen($json) <= 60000 ? $json : null, 'source' => $src['type'] === 'api' ? 'api' : 'db', 'source_id' => $src['id'], 'external_id' => (string) $ext];
        }
        if ($insert) {
            // insertBatch mengembalikan total baris masuk dari semua potongan batch
            $stats['inserted'] += max(0, (int) $db->table('visits')->ignore(true)->insertBatch($insert));
        }
    }

    public static function parseTime(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }
        $tz = new DateTimeZone(config('App')->appTimezone);
        try {
            if (preg_match('/^\d{10}(\d{3})?$/', $raw)) {
                $d = new DateTime('@' . substr($raw, 0, 10));
            } else {
                // 31/12/2026 dibaca sebagai hari/bulan/tahun
                $raw = preg_replace('#^(\d{1,2})/(\d{1,2})/(\d{4})#', '$3-$2-$1', $raw);
                if (! preg_match('/^\d{4}-\d{1,2}-\d{1,2}/', $raw)) {
                    return null;
                }
                $d = new DateTime($raw, $tz);
                if ((DateTime::getLastErrors()['warning_count'] ?? 0) > 0) {
                    return null;
                }
            }

            return $d->setTimezone($tz)->format('Y-m-d H:i:s');
        } catch (\Exception) {
            return null;
        }
    }

    /** Ambil nilai bertingkat, mis. "data.items" */
    private static function dig(mixed $data, string $path, bool $literalFirst = false): mixed
    {
        if ($path === '') {
            return $data;
        }
        if ($literalFirst && is_array($data) && array_key_exists($path, $data)) {
            return $data[$path];
        }
        foreach (explode('.', $path) as $p) {
            if (! is_array($data) || ! array_key_exists($p, $data)) {
                return null;
            }
            $data = $data[$p];
        }

        return $data;
    }

    private static function pairs(string $text, string $sep): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (str_contains($line, $sep)) {
                [$k, $v] = explode($sep, $line, 2);
                if (trim($k) !== '') {
                    $out[trim($k)] = trim($v);
                }
            }
        }

        return $out;
    }
}
