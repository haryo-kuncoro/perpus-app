<?php

namespace App\Libraries;

/**
 * Menentukan app.baseURL. Penyebab umum error CSRF dan form yang "nyasar" adalah alamat di browser
 * (mis. http://perpus-app.test) berbeda dengan app.baseURL di .env (mis. http://localhost:8080).
 */
class BaseUrl
{
    /** Alamat yang sedang dibuka di browser, atau null bila tidak bisa ditentukan / tidak valid */
    public static function detect(): ?string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (! preg_match('/^(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::\d{1,5})?$/i', $host)) {
            return null;
        }
        $https = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
        // Tanpa dirname(): di Windows dirname('/index.php') menghasilkan '\\', bukan '/'
        $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $pos  = strrpos($name, '/');
        $dir  = '/' . trim($pos === false ? '' : substr($name, 0, $pos), '/');

        return ($https ? 'https' : 'http') . '://' . strtolower($host) . ($dir === '/' ? '/' : $dir . '/');
    }

    /** Host "aman" untuk diikuti otomatis: tidak bisa dipakai penyerang untuk membelokkan tautan email */
    public static function isDevHost(string $authority): bool
    {
        $host = strtolower(preg_replace('/:\d+$/', '', $authority));
        if ($host === 'localhost' || $host === '[::1]' || preg_match('/\.(localhost|test|local)$/', $host)) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * - .env belum mengisi app.baseURL  -> ikuti alamat yang dibuka.
     * - .env sudah diisi tetapi host-nya berbeda: ikuti alamat yang dibuka HANYA bila itu host lokal/pengembangan
     *   (localhost, *.test, *.local, IP lokal). Di server publik, nilai .env tetap dipakai.
     */
    public static function resolve(string $configured, string $fromEnv): string
    {
        $detected = self::detect();
        if ($detected === null) {
            return $configured;
        }
        if (trim($fromEnv) === '') {
            return $detected;
        }
        if (self::authority($configured) === self::authority($detected) && parse_url($configured, PHP_URL_SCHEME) === parse_url($detected, PHP_URL_SCHEME)) {
            return $configured;
        }

        return self::isDevHost(self::authority($detected)) ? $detected : $configured;
    }

    public static function authority(string $url): string
    {
        $p    = parse_url($url) ?: [];
        $port = $p['port'] ?? null;
        $scheme = $p['scheme'] ?? 'http';
        if ($port !== null && (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
            $port = null;
        }

        return strtolower((string) ($p['host'] ?? '')) . ($port ? ':' . $port : '');
    }
}
