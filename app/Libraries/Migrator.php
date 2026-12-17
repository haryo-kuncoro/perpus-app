<?php

namespace App\Libraries;

use RuntimeException;

/** Status dan eksekusi migrasi dari browser */
class Migrator
{
    private static function runner()
    {
        return service('migrations')->setNamespace('App');
    }

    /** Semua berkas migrasi beserta waktu penerapannya (null = belum dijalankan) */
    public static function status(): array
    {
        $runner  = self::runner();
        $applied = [];
        foreach ($runner->getHistory((string) config('Database')->defaultGroup) as $h) {
            if ($h->namespace === 'App') {
                $applied[$h->version] = $h;
            }
        }
        $out = [];
        foreach ($runner->findNamespaceMigrations('App') as $m) {
            $h     = $applied[$m->version] ?? null;
            $out[] = ['version' => $m->version, 'name' => $m->name, 'applied_at' => $h ? date('Y-m-d H:i:s', (int) $h->time) : null,
                'batch' => $h->batch ?? null];
        }
        usort($out, static fn ($a, $b) => strcmp($b['version'], $a['version']));

        return $out;
    }

    public static function pending(): int
    {
        return count(array_filter(self::status(), static fn ($m) => $m['applied_at'] === null));
    }

    /** @return array{count:int, backup:string} */
    public static function run(): array
    {
        @set_time_limit(600);
        $db   = db_connect();
        $lock = 'perpus_migrate_' . $db->database;
        if (! (int) $db->query('SELECT GET_LOCK(?, 0) l', [$lock])->getRow()->l) {
            throw new RuntimeException('Migrasi sedang dijalankan oleh pengguna lain.');
        }
        try {
            $count = self::pending();
            if (! $count) {
                return ['count' => 0, 'backup' => ''];
            }
            // Backup wajib berhasil sebelum struktur tabel diubah
            $backup = DatabaseBackup::create('pramigrasi');
            if (! self::runner()->latest()) {
                throw new RuntimeException('Migrasi gagal. Periksa writable/logs; backup tersimpan: ' . $backup);
            }
            \Config\Database::seeder()->call('BaseSeeder');

            return ['count' => $count, 'backup' => $backup];
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }
}
