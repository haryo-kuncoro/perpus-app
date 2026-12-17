<?php

use App\Libraries\Auth;
use App\Libraries\Settings;

function can(string $perm): bool
{
    return Auth::can($perm);
}

function setting(string $key): string
{
    return Settings::get($key);
}

/** Pagination seragam untuk query builder */
function paginate($builder, ?int $perPage = null, string $param = 'page'): array
{
    $perPage = $perPage ?: max(5, min(200, (int) setting('per_page')));
    $total   = $builder->countAllResults(false);
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = max(1, min($pages, (int) (service('request')->getGet($param) ?? 1)));
    $rows    = $builder->get($perPage, ($page - 1) * $perPage)->getResultArray();

    return compact('rows', 'total', 'pages', 'page', 'perPage', 'param') + ['offset' => ($page - 1) * $perPage];
}

/** Pagination seragam untuk array */
function paginate_array(array $data, ?int $perPage = null, string $param = 'page'): array
{
    $perPage = $perPage ?: max(5, min(200, (int) setting('per_page')));
    $total   = count($data);
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = max(1, min($pages, (int) (service('request')->getGet($param) ?? 1)));
    $offset  = ($page - 1) * $perPage;
    $rows    = array_slice($data, $offset, $perPage);

    return compact('rows', 'total', 'pages', 'page', 'perPage', 'param', 'offset');
}

function tgl(?string $value, bool $time = true): string
{
    if (! $value) {
        return '—';
    }
    $t     = strtotime($value);
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t) . ($time ? ' ' . date('H:i', $t) : '');
}

function hari(string $value): string
{
    return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w', strtotime($value))];
}

function valid_date(?string $v): ?string
{
    $d = $v ? DateTime::createFromFormat('!Y-m-d', $v) : false;

    return $d && $d->format('Y-m-d') === $v ? $v : null;
}
