<?php

namespace App\Libraries;

use RuntimeException;

/** Backup database ke berkas SQL (gzip) tanpa membutuhkan mysqldump */
class DatabaseBackup
{
    private const NAME = '/^backup-\d{8}-\d{6}-(manual|pramigrasi|otomatis|prarestore)-[a-f0-9]{8}\.sql(\.gz)?$/';

    public static function dir(): string
    {
        $dir = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR;
        if (! is_dir($dir) && ! mkdir($dir, 0750, true)) {
            throw new RuntimeException('Folder writable/backups tidak bisa dibuat.');
        }

        return $dir;
    }

    public static function all(): array
    {
        $out = [];
        foreach (glob(self::dir() . 'backup-*') as $path) {
            $name = basename($path);
            if (preg_match(self::NAME, $name, $m)) {
                $out[] = ['name' => $name, 'size' => filesize($path), 'time' => date('Y-m-d H:i:s', filemtime($path)), 'kind' => $m[1]];
            }
        }
        usort($out, static fn ($a, $b) => strcmp($b['name'], $a['name']));

        return $out;
    }

    /** Path berkas bila nama sah dan berkasnya ada */
    public static function path(string $name): ?string
    {
        return preg_match(self::NAME, $name) && is_file(self::dir() . $name) ? self::dir() . $name : null;
    }

    /** Kunci dipegang selama restore; otomatis lepas bila proses mati */
    public static function restoring(): bool
    {
        $file = WRITEPATH . 'restore.lock';
        if (! is_file($file) || ! ($h = fopen($file, 'rb'))) {
            return false;
        }
        $busy = ! flock($h, LOCK_SH | LOCK_NB);
        fclose($h);

        return $busy;
    }

    /** @return string nama backup pengaman yang dibuat sebelum restore */
    public static function restore(string $name): string
    {
        $path = self::path($name) ?? throw new RuntimeException('Berkas backup tidak ditemukan.');
        @set_time_limit(0);
        ignore_user_abort(true);
        $lock = fopen(WRITEPATH . 'restore.lock', 'cb');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Restore lain sedang berjalan.');
        }
        try {
            // Seluruh berkas diperiksa dulu: tidak ada tabel yang disentuh bila berkas rusak
            self::verify($path);
            $safety = self::create('prarestore');
            try {
                self::apply($path);
            } catch (\Throwable $e) {
                try {
                    self::apply(self::dir() . $safety);
                } catch (\Throwable $again) {
                    throw new RuntimeException("Restore gagal dan data awal tidak bisa dikembalikan otomatis. Impor {$safety} lewat phpMyAdmin. ({$again->getMessage()})");
                }
                throw new RuntimeException('Restore gagal, data dikembalikan seperti semula. ' . $e->getMessage());
            }

            return $safety;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Membaca pernyataan SQL satu per satu. Format backup menjamin nilai tidak memuat baris baru,
     * sehingga pernyataan berakhir pada baris yang ditutup titik koma.
     */
    private static function statements(string $path): \Generator
    {
        $h = str_ends_with($path, '.gz') ? gzopen($path, 'rb') : fopen($path, 'rb');
        if (! $h) {
            throw new RuntimeException('Berkas backup tidak bisa dibaca.');
        }
        try {
            $sql = '';
            while (($line = fgets($h)) !== false) {
                if ($sql === '' && (trim($line) === '' || str_starts_with($line, '--'))) {
                    continue;
                }
                $sql .= $line;
                if (str_ends_with(rtrim($line), ';')) {
                    yield substr(rtrim($sql), 0, -1);
                    $sql = '';
                }
            }
            if ($sql !== '') {
                throw new RuntimeException('Berkas backup terpotong.');
            }
        } finally {
            fclose($h);
        }
    }

    private static function verify(string $path): void
    {
        $last   = '';
        $tables = [];
        foreach (self::statements($path) as $sql) {
            if (! preg_match('/^(SET NAMES utf8mb4|SET FOREIGN_KEY_CHECKS=[01]|DROP TABLE IF EXISTS `\w+`|CREATE TABLE `\w+` \(|INSERT INTO `\w+` \()/', $sql)) {
                throw new RuntimeException('Berkas berisi perintah yang tidak dikenal; hanya backup dari aplikasi ini yang bisa dipulihkan.');
            }
            if (preg_match('/^CREATE TABLE `(\w+)`/', $sql, $m)) {
                $tables[] = $m[1];
            }
            $last = $sql;
        }
        if ($last !== 'SET FOREIGN_KEY_CHECKS=1' || array_diff(['users', 'roles', 'visits', 'settings', 'migrations'], $tables)) {
            throw new RuntimeException('Berkas backup tidak lengkap.');
        }
    }

    private static function apply(string $path): void
    {
        $db = db_connect();
        $db->initialize();
        $link = $db->connID;
        try {
            foreach (self::statements($path) as $sql) {
                if (! $link->query($sql)) {
                    throw new RuntimeException($link->error);
                }
            }
        } finally {
            $link->query('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public static function create(string $kind = 'manual'): string
    {
        @set_time_limit(600);
        $db = db_connect();
        $db->initialize();
        /** @var \mysqli $link */
        $link = $db->connID;
        $gzip = function_exists('gzopen');
        $name = 'backup-' . date('Ymd-His') . "-{$kind}-" . bin2hex(random_bytes(4)) . '.sql' . ($gzip ? '.gz' : '');
        $path = self::dir() . $name;
        $tmp  = $path . '.part';
        $file = $gzip ? gzopen($tmp, 'wb6') : fopen($tmp, 'wb');
        if (! $file) {
            throw new RuntimeException('Folder writable/backups tidak bisa ditulis.');
        }
        $write = static function (string $text) use ($file, $gzip): void {
            if (($gzip ? gzwrite($file, $text) : fwrite($file, $text)) !== strlen($text)) {
                throw new RuntimeException('Gagal menulis berkas backup (ruang disk habis?).');
            }
        };
        $quote = static fn (string $id) => '`' . str_replace('`', '``', $id) . '`';
        $ok    = false;
        try {
            $link->query('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            $write('-- Backup ' . $db->database . ' ' . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = array_column($link->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all(MYSQLI_NUM), 0);
            foreach ($tables as $table) {
                $create = $link->query('SHOW CREATE TABLE ' . $quote($table))->fetch_row()[1];
                $write('DROP TABLE IF EXISTS ' . $quote($table) . ";\n{$create};\n");
                // Dibaca bertahap agar tabel besar tidak menghabiskan memori
                $result = $link->query('SELECT * FROM ' . $quote($table), MYSQLI_USE_RESULT);
                $head   = 'INSERT INTO ' . $quote($table) . ' (' . implode(',', array_map($quote, array_column($result->fetch_fields(), 'name'))) . ") VALUES\n";
                $rows   = [];
                while ($row = $result->fetch_row()) {
                    $rows[] = '(' . implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : "'" . $link->real_escape_string((string) $v) . "'", $row)) . ')';
                    if (count($rows) === 200) {
                        $write($head . implode(",\n", $rows) . ";\n");
                        $rows = [];
                    }
                }
                $result->free();
                if ($rows) {
                    $write($head . implode(",\n", $rows) . ";\n");
                }
                $write("\n");
            }
            $write("SET FOREIGN_KEY_CHECKS=1;\n");
            $ok = true;
        } finally {
            $link->query('COMMIT');
            $gzip ? gzclose($file) : fclose($file);
            if (! $ok) {
                @unlink($tmp);
            }
        }
        rename($tmp, $path);
        if ($kind !== 'prarestore') {
            Audit::log('database.backup', "Membuat backup database ({$kind}): {$name}", [
                'entity' => 'backup', 'entity_id' => $name, 'meta' => ['jenis' => $kind, 'ukuran_byte' => (int) @filesize($path)],
            ]);
        }

        return $name;
    }
}
