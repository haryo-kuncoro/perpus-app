<?php

namespace App\Libraries;

class Auth
{
    private static array|false|null $user = null;
    private static array $perms = [];

    /** true bila permintaan ini ditolak karena sesi kedaluwarsa (tidak aktif) */
    public static bool $expired = false;

    public static function user(): ?array
    {
        if (self::$user === null) {
            $id  = session('uid');
            $row = $id ? db_connect()->table('users u')->select('u.*, r.slug role_slug, r.name role_name')
                ->join('roles r', 'r.id = u.role_id')->where('u.id', $id)->where('u.active', 1)->get()->getRowArray() : null;
            // Sesi gugur bila kata sandi diganti
            if ($row && ! hash_equals(self::stamp($row['password']), (string) session('stamp'))) {
                $row = null;
            }
            // Sesi gugur bila tidak ada aktivitas lebih lama dari batas di Pengaturan / .env (dicek di server, bukan hanya cookie)
            $ttl  = (int) config('Session')->expiration;
            $seen = (int) session('seen');
            if ($row && $ttl > 0 && $seen > 0 && time() - $seen > $ttl) {
                self::$expired = true;
                Audit::log('auth.session_expired', "Sesi {$row['username']} berakhir karena tidak aktif lebih dari " . ($ttl >= 60 ? intdiv($ttl, 60) . ' menit' : $ttl . ' detik'), [
                    'entity' => 'user', 'entity_id' => $row['id'], 'user' => ['id' => $row['id'], 'username' => $row['username']],
                ]);
                $row = null;
            }
            if ($row) {
                session()->set('seen', time());
            }
            self::$user  = $row ?: false;
            self::$perms = $row ? self::rolePermissions((int) $row['role_id'], $row['role_slug']) : [];
        }

        return self::$user ?: null;
    }

    public static function stamp(string $passwordHash): string
    {
        return hash('sha256', $passwordHash);
    }

    public static function allPermissions(): array
    {
        return array_merge(...array_map('array_keys', array_values(config('Perpus')->permissions)));
    }

    public static function rolePermissions(int $roleId, string $slug): array
    {
        if ($slug === 'superadmin') {
            return self::allPermissions();
        }

        return array_column(db_connect()->table('role_permissions')->where('role_id', $roleId)->get()->getResultArray(), 'permission');
    }

    public static function can(string $perm): bool
    {
        return self::user() !== null && in_array($perm, self::$perms, true);
    }

    public static function isSuper(): bool
    {
        return (self::user()['role_slug'] ?? '') === 'superadmin';
    }

    /** Role hanya boleh diberikan bila tidak melebihi hak pemberi */
    public static function canAssign(array $role): bool
    {
        if (self::isSuper()) {
            return true;
        }

        return $role['slug'] !== 'superadmin'
            && ! array_diff(self::rolePermissions((int) $role['id'], $role['slug']), self::$perms);
    }
}
