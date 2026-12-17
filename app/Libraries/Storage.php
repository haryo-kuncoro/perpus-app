<?php

namespace App\Libraries;

/**
 * Memastikan semua subfolder writable tersedia dan bisa ditulis.
 * Dipanggil sangat awal (saat Config\Cache dan Config\Session dimuat), sehingga
 * folder yang hilang (misalnya terbuang saat berkas di-zip atau di-upload) dibuat ulang otomatis.
 */
class Storage
{
    public const DIRS = ['cache', 'session', 'logs', 'debugbar', 'uploads', 'backups', 'imports'];

    private static ?array $problems = null;

    /** @return array<string,string> nama folder => alasan, kosong bila semuanya baik */
    public static function ensure(): array
    {
        if (self::$problems !== null) {
            return self::$problems;
        }
        $problems = [];
        foreach (self::DIRS as $name) {
            $dir = WRITEPATH . $name;
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
                $problems[$name] = 'folder tidak ada dan tidak bisa dibuat';
                continue;
            }
            if (! is_file($dir . DIRECTORY_SEPARATOR . 'index.html')) {
                @file_put_contents($dir . DIRECTORY_SEPARATOR . 'index.html', "<!DOCTYPE html>\n<html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
            }
            if (! self::canWrite($dir)) {
                $problems[$name] = 'folder tidak bisa ditulis oleh PHP';
            }
        }

        return self::$problems = $problems;
    }

    /** Uji tulis sungguhan; is_writable() di Windows tidak selalu akurat */
    public static function canWrite(string $dir): bool
    {
        $probe = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.write-test-' . bin2hex(random_bytes(4));
        $ok    = @file_put_contents($probe, 'ok') !== false;
        if ($ok) {
            @unlink($probe);
        }

        return $ok;
    }
}
