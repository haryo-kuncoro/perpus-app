<?php

namespace App\Libraries;

/** Jadwal backup otomatis, dipanggil cron lewat `php spark backup:run` */
class AutoBackup
{
    /** Waktu jadwal terakhir yang sudah lewat */
    private static function slot(array $s, int $now): int
    {
        if ($s['backup_every'] === 'hours') {
            return $now - max(1, (int) $s['backup_hours']) * 3600 + 30;
        }
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s['backup_time']) ? $s['backup_time'] : '01:00';
        $slot = strtotime(date('Y-m-d', $now) . ' ' . $time);
        if ($s['backup_every'] === 'weekly') {
            $slot = strtotime('-' . (((int) date('N', $now) - (int) $s['backup_weekday'] + 7) % 7) . ' days', $slot);

            return $slot > $now ? strtotime('-7 days', $slot) : $slot;
        }

        return $slot > $now ? strtotime('-1 day', $slot) : $slot;
    }

    public static function due(?int $now = null): bool
    {
        $s    = Settings::all();
        $last = $s['backup_last_run'] ? strtotime($s['backup_last_run']) : 0;

        return $s['backup_enabled'] === '1' && $last < self::slot($s, $now ?? time());
    }

    /** @return ?array{ok:bool,message:string} null bila belum waktunya */
    public static function run(bool $force = false): ?array
    {
        Settings::set(['backup_cron_seen' => date('Y-m-d H:i:s')]);
        if (DatabaseBackup::restoring() || (! $force && ! self::due())) {
            return null;
        }
        $db   = db_connect();
        $lock = 'perpus_backup_' . $db->database;
        if (! (int) $db->query('SELECT GET_LOCK(?, 0) l', [$lock])->getRow()->l) {
            return null;
        }
        try {
            Settings::set(['backup_last_run' => date('Y-m-d H:i:s')]);
            $name = DatabaseBackup::create('otomatis');
            self::prune();
            $result = ['ok' => true, 'message' => $name];
        } catch (\Throwable $e) {
            log_message('error', 'Autobackup gagal: {msg}', ['msg' => $e->getMessage()]);
            $result = ['ok' => false, 'message' => mb_substr($e->getMessage(), 0, 300)];
            Audit::log('database.backup', 'Backup otomatis gagal: ' . Audit::scrub($result['message']), ['status' => 'fail', 'entity' => 'backup']);
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        Settings::set(['backup_last_status' => ($result['ok'] ? 'Berhasil: ' : 'Gagal: ') . $result['message']]);

        return $result;
    }

    /** Hanya backup otomatis yang dibersihkan; yang lain disimpan sampai dihapus manual */
    public static function prune(): void
    {
        $auto = array_values(array_filter(DatabaseBackup::all(), static fn ($b) => $b['kind'] === 'otomatis'));
        foreach (array_slice($auto, max(1, (int) Settings::get('backup_keep'))) as $old) {
            @unlink(DatabaseBackup::dir() . $old['name']);
        }
    }
}
