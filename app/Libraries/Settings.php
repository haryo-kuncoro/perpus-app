<?php

namespace App\Libraries;

class Settings
{
    public const DEFAULTS = [
        'app_name' => 'PustakaPantau', 'institution' => 'Perpustakaan', 'per_page' => '20',
        'sync_enabled' => '1', 'sync_every' => '15', 'sync_unit' => 'minute',
        'poll_seconds' => '60', 'session_minutes' => '', 'audit_keep_days' => '365', 'audit_last_purge' => '',
        'live_pull_seconds' => '10', 'live_poll_seconds' => '3', 'live_show_seconds' => '6', 'live_max_age' => '30',
        'live_last_pull' => '',
        'morning_start' => '5', 'afternoon_start' => '12', 'night_start' => '18',
        'service_days' => '1,2,3,4,5,6', 'composition_chart' => 'semester',
        'backup_enabled' => '0', 'backup_every' => 'daily', 'backup_time' => '01:00', 'backup_weekday' => '1', 'backup_hours' => '6',
        'backup_keep' => '14', 'backup_last_run' => '', 'backup_last_status' => '', 'backup_cron_seen' => '',
        'smtp_host' => '', 'smtp_port' => '587', 'smtp_crypto' => 'tls', 'smtp_user' => '', 'smtp_pass' => '',
        'mail_from' => '', 'mail_from_name' => 'PustakaPantau',
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $rows        = db_connect()->table('settings')->get()->getResultArray();
            self::$cache = array_column($rows, 'value', 'key') + self::DEFAULTS;
        }

        return self::$cache;
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    public static function set(array $values): void
    {
        $db = db_connect();
        foreach ($values as $k => $v) {
            $db->table('settings')->replace(['key' => $k, 'value' => (string) $v]);
        }
        self::$cache = null;
    }

    /** Interval sinkronisasi dalam menit */
    public static function syncMinutes(): int
    {
        return max(1, (int) self::get('sync_every')) * (self::get('sync_unit') === 'hour' ? 60 : 1);
    }

    public static function encrypt(string $plain): string
    {
        return $plain === '' ? '' : base64_encode(service('encrypter')->encrypt($plain));
    }

    public static function decrypt(?string $stored): string
    {
        if (! $stored) {
            return '';
        }
        try {
            return service('encrypter')->decrypt(base64_decode($stored, true));
        } catch (\Throwable) {
            return '';
        }
    }
}
