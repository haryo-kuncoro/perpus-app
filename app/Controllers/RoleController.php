<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use CodeIgniter\Exceptions\PageNotFoundException;

class RoleController extends BaseController
{
    public function index()
    {
        $b = db_connect()->table('roles r')->select('r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) users_count,
            (SELECT COUNT(*) FROM role_permissions p WHERE p.role_id = r.id) perms_count', false)->orderBy('r.id');

        return view('roles/index', ['page' => paginate($b)]);
    }

    /** Superadmin terkunci; role sendiri tidak bisa diubah; role di atas hak sendiri tidak bisa disentuh */
    private function find(int $id): array
    {
        $r = db_connect()->table('roles')->where('id', $id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        if ($r['slug'] === 'superadmin' || (! Auth::isSuper() && ((int) Auth::user()['role_id'] === $id || ! Auth::canAssign($r)))) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $r;
    }

    public function form(int $id = 0)
    {
        $role  = $id ? $this->find($id) : null;
        $perms = $role ? Auth::rolePermissions($id, $role['slug']) : [];

        return view('roles/form', ['role' => $role, 'perms' => $perms, 'groups' => config('Perpus')->permissions]);
    }

    public function save()
    {
        $id   = (int) $this->request->getPost('id');
        $old  = $id ? $this->find($id) : null;
        $name = mb_substr(trim((string) $this->request->getPost('name')), 0, 80);
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', 'Nama role wajib diisi.');
        }
        $perms = array_intersect((array) $this->request->getPost('perms'), Auth::allPermissions());
        $perms = array_filter($perms, [Auth::class, 'can']);
        $db    = db_connect();
        $row   = ['name' => $name, 'description' => mb_substr(trim((string) $this->request->getPost('description')), 0, 200)];
        $oldPerms = $old ? Auth::rolePermissions($id, $old['slug']) : [];
        $db->transStart();
        if ($old) {
            $db->table('roles')->where('id', $id)->update($row);
        } else {
            $db->table('roles')->insert($row + ['slug' => 'r' . bin2hex(random_bytes(6))]);
            $id = $db->insertID();
        }
        $db->table('role_permissions')->where('role_id', $id)->delete();
        foreach ($perms as $p) {
            $db->table('role_permissions')->insert(['role_id' => $id, 'permission' => $p]);
        }
        $db->transComplete();
        $perms = array_values($perms);
        $add   = array_values(array_diff($perms, $oldPerms));
        $del   = array_values(array_diff($oldPerms, $perms));
        if ($old) {
            $ch = Audit::diff(['name' => $old['name'], 'description' => $old['description']], ['name' => $row['name'], 'description' => $row['description']]);
            if ($add) {
                $ch['hak_ditambah'] = [null, $add];
            }
            if ($del) {
                $ch['hak_dicabut'] = [$del, null];
            }
            Audit::log('role.update', "Mengubah role {$name}" . ($add || $del ? ' (+' . count($add) . ' / −' . count($del) . ' hak akses)' : ''), [
                'entity' => 'role', 'entity_id' => $id, 'changes' => $ch,
            ]);
        } else {
            Audit::log('role.create', "Membuat role {$name} dengan " . count($perms) . ' hak akses', [
                'entity' => 'role', 'entity_id' => $id, 'after' => ['name' => $name, 'description' => $row['description'], 'hak_akses' => $perms],
            ]);
        }

        return redirect()->to(site_url('roles'))->with('success', 'Role dan hak akses disimpan.');
    }

    public function delete(int $id)
    {
        $r = $this->find($id);
        if ($r['is_system'] || db_connect()->table('users')->where('role_id', $id)->countAllResults()) {
            return redirect()->back()->with('error', 'Role bawaan atau yang masih dipakai tidak bisa dihapus.');
        }
        db_connect()->table('roles')->where('id', $id)->delete();
        Audit::log('role.delete', "Menghapus role {$r['name']}", ['entity' => 'role', 'entity_id' => $id, 'before' => ['name' => $r['name'], 'description' => $r['description']]]);

        return redirect()->back()->with('success', 'Role dihapus.');
    }
}
