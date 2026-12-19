<?php

namespace App\Libraries;

/**
 * Audit log. Satu baris per aksi penting: siapa, kapan, dari IP mana, apa yang dilakukan, dan (bila ada) nilai sebelum/sesudah.
 * Tidak pernah menggagalkan aksi utama: bila penulisan log gagal, hanya dicatat di log aplikasi.
 */
class Audit
{
    /** Kunci yang nilainya tidak boleh masuk log (disamarkan) */
    private const SECRET = '/pass|pwd|token|secret|key|captcha|csrf|authorization|cookie/i';

    public const CATEGORIES = [
        'auth' => 'Autentikasi', 'visit' => 'Data pengunjung', 'member' => 'Anggota', 'import' => 'Import',
        'report' => 'Laporan', 'sync' => 'Sinkronisasi', 'source' => 'Sumber data', 'template' => 'Template laporan',
        'setting' => 'Pengaturan', 'user' => 'Pengguna', 'role' => 'Role & hak akses', 'database' => 'Database', 'system' => 'Sistem', 'audit' => 'Audit log',
    ];

    /**
     * @param string $action  mis. 'visit.create'; bagian sebelum titik menjadi kategori
     * @param array  $o       entity, entity_id, before, after, changes, meta, status ('ok'|'fail'), user (['id'=>,'username'=>])
     */
    public static function log(string $action, string $summary, array $o = []): void
    {
        try {
            $db = db_connect();
            if (! $db->tableExists('audit_logs')) {
                // Daftar tabel di-cache; tabel bisa baru dibuat oleh migrasi pada permintaan yang sama
                $db->resetDataCache();
                if (! $db->tableExists('audit_logs')) {
                    return; // belum dimigrasi (mis. berkas ditimpa sebelum halaman Migrasi dijalankan)
                }
            }
            $actor = $o['user'] ?? self::actor();
            $d     = array_filter([
                'before'  => isset($o['before']) ? self::redact($o['before']) : null,
                'after'   => isset($o['after']) ? self::redact($o['after']) : null,
                'changes' => isset($o['changes']) ? self::redact($o['changes']) : null,
                'meta'    => isset($o['meta']) ? self::redact($o['meta']) : null,
            ], static fn ($v) => $v !== null && $v !== []);
            $json = $d ? json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : null;
            if ($json !== null && strlen($json) > 60000) {
                $json = json_encode(['meta' => ['dipotong' => 'Rincian terlalu besar, hanya ringkasan yang disimpan']]);
            }
            [$ip, $ua] = self::client();
            $db->table('audit_logs')->insert([
                'created_at' => date('Y-m-d H:i:s'),
                'user_id'    => $actor['id'] ?? null,
                'username'   => isset($actor['username']) ? mb_substr((string) $actor['username'], 0, 100) : null,
                'category'   => explode('.', $action)[0],
                'action'     => mb_substr($action, 0, 60),
                'status'     => ($o['status'] ?? 'ok') === 'fail' ? 'fail' : 'ok',
                'entity'     => $o['entity'] ?? null,
                'entity_id'  => isset($o['entity_id']) ? mb_substr((string) $o['entity_id'], 0, 60) : null,
                'summary'    => mb_substr($summary, 0, 500),
                'details'    => $json,
                'ip'         => $ip,
                'user_agent' => $ua,
            ]);
            self::purgeIfDue();
        } catch (\Throwable $e) {
            log_message('error', 'Audit gagal: ' . $e->getMessage());
        }
    }

    /** Samarkan token/kunci yang terselip di URL atau pesan galat (mis. ?api_key=xxx) */
    public static function scrub(string $text): string
    {
        return mb_substr((string) preg_replace('/([?&;][^=&\s]*(?:token|key|secret|pass|pwd|auth|sig)[^=&\s]*=)[^&\s"\']+/i', '$1••••••', $text), 0, 400);
    }

    /** Selisih dua larik: hanya kolom yang berubah, bentuk ['kolom' => [lama, baru]] */
    public static function diff(array $before, array $after, array $only = []): array
    {
        $out = [];
        foreach ($after as $k => $v) {
            if ($only && ! in_array($k, $only, true)) {
                continue;
            }
            $old = $before[$k] ?? null;
            if ((string) $old !== (string) $v) {
                $out[$k] = [$old, $v];
            }
        }

        return $out;
    }

    /** Pelaku: pengguna yang sedang masuk; di CLI (cron) dicatat sebagai sistem */
    private static function actor(): array
    {
        if (is_cli()) {
            return ['id' => null, 'username' => 'sistem (cron)'];
        }
        $u = Auth::user();

        return $u ? ['id' => (int) $u['id'], 'username' => $u['username']] : ['id' => null, 'username' => null];
    }

    private static function client(): array
    {
        if (is_cli()) {
            return [null, null];
        }
        try {
            $req = service('request');

            return [$req->getIPAddress() ?: null, mb_substr((string) $req->getUserAgent(), 0, 255) ?: null];
        } catch (\Throwable) {
            return [null, null];
        }
    }

    private static function redact(mixed $v, string $key = ''): mixed
    {
        if (is_array($v)) {
            $o = [];
            foreach ($v as $k => $x) {
                $o[$k] = self::redact($x, (string) $k);
            }

            return $o;
        }
        if ($key !== '' && preg_match(self::SECRET, $key) && $v !== null && $v !== '') {
            return '••••••';
        }

        return is_string($v) ? mb_substr($v, 0, 1000) : $v;
    }

    /** Hapus log yang lebih tua dari batas retensi (maksimal sekali sehari) */
    private static function purgeIfDue(): void
    {
        $days = (int) Settings::get('audit_keep_days');
        if ($days <= 0 || Settings::get('audit_last_purge') === date('Y-m-d')) {
            return;
        }
        Settings::set(['audit_last_purge' => date('Y-m-d')]);
        $db  = db_connect();
        $cut = date('Y-m-d H:i:s', time() - $days * 86400);
        $db->table('audit_logs')->where('created_at <', $cut)->delete();
        $n = $db->affectedRows();
        if ($n > 0) {
            $db->table('audit_logs')->insert([
                'created_at' => date('Y-m-d H:i:s'), 'category' => 'system', 'action' => 'system.audit_purge', 'status' => 'ok',
                'summary' => "Membersihkan {$n} catatan audit lebih tua dari {$days} hari (sesuai pengaturan retensi)", 'username' => 'sistem',
            ]);
        }
    }
}
