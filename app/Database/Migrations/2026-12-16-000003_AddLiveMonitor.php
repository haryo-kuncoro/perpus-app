<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Live monitor: simpan JSON asli dari API per kunjungan + izin live.view */
class AddLiveMonitor extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('visits', ['raw' => ['type' => 'TEXT', 'null' => true]]);
        // Role yang sudah boleh melihat dashboard otomatis boleh melihat live monitor
        $roles = $this->db->table('role_permissions')->select('role_id')->where('permission', 'dashboard.view')->get()->getResultArray();
        foreach ($roles as $r) {
            $has = $this->db->table('role_permissions')->where(['role_id' => $r['role_id'], 'permission' => 'live.view'])->countAllResults();
            if (! $has) {
                $this->db->table('role_permissions')->insert(['role_id' => $r['role_id'], 'permission' => 'live.view']);
            }
        }
    }

    public function down(): void
    {
        $this->db->table('role_permissions')->where('permission', 'live.view')->delete();
        $this->forge->dropColumn('visits', 'raw');
    }
}
