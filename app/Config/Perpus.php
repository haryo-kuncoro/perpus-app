<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Perpus extends BaseConfig
{
    /** Daftar hak akses: grup => [kunci => label] */
    public array $permissions = [
        'Dashboard' => ['dashboard.view' => 'Lihat dashboard', 'live.view' => 'Lihat live monitor', 'sync.run' => 'Jalankan sinkronisasi manual'],
        'Data Pengunjung' => [
            'visits.view' => 'Lihat data', 'visits.create' => 'Input kunjungan', 'visits.edit' => 'Ubah data',
            'visits.delete' => 'Hapus data', 'visits.import' => 'Import Excel/CSV',
        ],
        'Anggota' => ['members.view' => 'Lihat anggota', 'members.manage' => 'Kelola & import anggota'],
        'Laporan' => [
            'reports.view' => 'Lihat laporan', 'reports.export' => 'Cetak / ekspor laporan',
            'templates.manage' => 'Kelola template laporan',
        ],
        'Sistem' => [
            'sources.manage' => 'Kelola sumber data (API/Database)', 'settings.manage' => 'Pengaturan aplikasi & SMTP',
            'users.manage' => 'Kelola pengguna', 'roles.manage' => 'Kelola role & hak akses',
            'database.manage' => 'Backup & migrasi database', 'audit.view' => 'Lihat & ekspor audit log',
        ],
    ];

    /** Hak akses bawaan (superadmin selalu memiliki semuanya) */
    public array $defaultRoles = [
        'superadmin' => ['Superadmin', []],
        'admin' => ['Admin', [
            'dashboard.view', 'live.view', 'sync.run', 'visits.view', 'visits.create', 'visits.edit', 'visits.delete', 'visits.import',
            'members.view', 'members.manage', 'reports.view', 'reports.export', 'templates.manage',
            'sources.manage', 'settings.manage', 'users.manage',
        ]],
        'operator' => ['Operator', [
            'dashboard.view', 'live.view', 'sync.run', 'visits.view', 'visits.create', 'visits.edit', 'visits.import',
            'members.view', 'members.manage', 'reports.view', 'reports.export',
        ]],
        'viewer' => ['Viewer', ['dashboard.view', 'live.view', 'visits.view', 'members.view', 'reports.view']],
    ];
}
