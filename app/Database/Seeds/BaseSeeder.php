<?php

namespace App\Database\Seeds;

use App\Libraries\ReportTemplate;
use CodeIgniter\Database\Seeder;

class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('Perpus');
        foreach ($cfg->defaultRoles as $slug => [$name, $perms]) {
            if ($this->db->table('roles')->where('slug', $slug)->countAllResults()) {
                continue;
            }
            $this->db->table('roles')->insert(['slug' => $slug, 'name' => $name, 'is_system' => 1]);
            $id = $this->db->insertID();
            foreach ($perms as $p) {
                $this->db->table('role_permissions')->insert(['role_id' => $id, 'permission' => $p]);
            }
        }
        if (! $this->db->table('report_templates')->countAllResults()) {
            $this->db->table('report_templates')->insert([
                'name' => 'Template Standar', 'is_default' => 1, 'config' => json_encode(ReportTemplate::defaults()),
            ]);
        }
    }
}
