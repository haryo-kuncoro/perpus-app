<?php

namespace App\Libraries;

class Visitors
{
    public static function gender(?string $v): ?string
    {
        $v = mb_strtolower(trim((string) $v));
        if (in_array($v, ['l', 'laki-laki', 'laki laki', 'pria', 'm', 'male'], true)) {
            return 'L';
        }

        return in_array($v, ['p', 'perempuan', 'wanita', 'f', 'female'], true) ? 'P' : null;
    }

    public static function semester(mixed $v): ?int
    {
        $v = trim((string) $v);

        return ctype_digit($v) && (int) $v >= 1 && (int) $v <= 30 ? (int) $v : null;
    }

    /** Susun baris kunjungan; data anggota melengkapi isian yang kosong */
    public static function row(array $v, ?array $member, string $at): array
    {
        $pick = static function (string $k, ?string $mk = null, int $len = 150) use ($v, $member) {
            $val = trim((string) ($v[$k] ?? ''));
            if ($val === '') {
                $val = (string) ($member[$mk ?? $k] ?? '');
            }

            return $val === '' ? null : mb_substr($val, 0, $len);
        };

        $program = $pick('study_program');

        return [
            'member_id'    => $member['id'] ?? null,
            'member_code'  => $pick('member_code', null, 50),
            'name'         => $pick('name') ?? $pick('member_code') ?? 'Tanpa nama',
            'visitor_type' => $pick('visitor_type', 'type', 60),
            'gender'       => self::gender($v['gender'] ?? '') ?? ($member['gender'] ?? null),
            'institution'  => $pick('institution') ?? $program,
            'study_program' => $program,
            'semester'     => self::semester($v['semester'] ?? '') ?? self::semester($member['semester'] ?? ''),
            'class_name'   => $pick('class_name', null, 50),
            'purpose'      => $pick('purpose'),
            'visited_at'   => $at,
        ];
    }
}
