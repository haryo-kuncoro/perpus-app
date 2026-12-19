<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use CodeIgniter\Exceptions\PageNotFoundException;

class UserController extends BaseController
{
    public function index()
    {
        $q = is_string($x = $this->request->getGet('q')) ? trim($x) : '';
        $b = db_connect()->table('users u')->select('u.*, r.name role_name, r.slug role_slug')->join('roles r', 'r.id = u.role_id');
        if ($q !== '') {
            $b->groupStart()->like('u.name', $q)->orLike('u.username', $q)->orLike('u.email', $q)->groupEnd();
        }

        return view('users/index', ['page' => paginate($b->orderBy('u.name')), 'q' => $q]);
    }

    private function roles(): array
    {
        return array_values(array_filter(db_connect()->table('roles')->orderBy('id')->get()->getResultArray(), [Auth::class, 'canAssign']));
    }

    /** Pengguna dengan role di atas hak sendiri tidak boleh disentuh */
    private function find(int $id): array
    {
        $u = db_connect()->table('users u')->select('u.*, r.slug')->join('roles r', 'r.id = u.role_id')->where('u.id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
        if (! Auth::canAssign(['id' => $u['role_id'], 'slug' => $u['slug']])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $u;
    }

    public function form(int $id = 0)
    {
        return view('users/form', ['u' => $id ? $this->find($id) : null, 'roles' => $this->roles()]);
    }

    public function save()
    {
        $id   = (int) $this->request->getPost('id');
        $old  = $id ? $this->find($id) : null;
        $p    = fn (string $k) => trim((string) $this->request->getPost($k));
        $role = array_values(array_filter($this->roles(), static fn ($r) => (int) $r['id'] === (int) $p('role_id')))[0] ?? null;
        $d    = ['name' => mb_substr($p('name'), 0, 120), 'username' => $p('username'), 'email' => mb_substr($p('email'), 0, 150),
            'role_id' => $role['id'] ?? 0, 'active' => $p('active') ? 1 : 0];
        $pass = (string) $this->request->getPost('password');
        $t    = db_connect()->table('users');
        $err  = null;
        if ($d['name'] === '' || ! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $d['username']) || ! filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $err = 'Lengkapi nama, username (3–50 huruf/angka), dan email yang valid.';
        } elseif (! $role) {
            $err = 'Role tidak diizinkan.';
        } elseif ($t->groupStart()->where('username', $d['username'])->orWhere('email', $d['email'])->groupEnd()->where('id !=', $id)->countAllResults()) {
            $err = 'Username atau email sudah dipakai.';
        } elseif ((! $id && strlen($pass) < 8) || ($pass !== '' && strlen($pass) < 8)) {
            $err = 'Kata sandi minimal 8 karakter.';
        } elseif ($id === (int) Auth::user()['id'] && (! $d['active'] || (int) $d['role_id'] !== (int) $old['role_id'])) {
            $err = 'Anda tidak bisa menonaktifkan atau mengganti role akun sendiri.';
        }
        if ($err) {
            return redirect()->back()->withInput()->with('error', $err);
        }
        if ($pass !== '') {
            $d['password'] = password_hash($pass, PASSWORD_DEFAULT);
            if ($id === (int) Auth::user()['id']) {
                session()->set('stamp', Auth::stamp($d['password']));
            } else {
                $d['must_change_password'] = 1;
            }
        }
        $id ? $t->where('id', $id)->update($d) : $t->insert($d);
        $newId    = $id ?: (int) db_connect()->insertID();
        $roleName = static fn (int $rid) => db_connect()->table('roles')->select('name')->where('id', $rid)->get()->getRow('name') ?? "#{$rid}";
        $show     = static fn (array $u) => ['name' => $u['name'], 'username' => $u['username'], 'email' => $u['email'], 'role' => $roleName((int) $u['role_id']), 'active' => (int) $u['active']];
        if ($id) {
            $ch = Audit::diff($show($old), $show($d));
            if ($pass !== '') {
                $ch['password'] = ['(lama)', '(diatur ulang oleh admin)'];
            }
            Audit::log('user.update', "Mengubah pengguna {$d['username']}" . ($ch ? ' (' . implode(', ', array_keys($ch)) . ')' : ''), [
                'entity' => 'user', 'entity_id' => $id, 'changes' => $ch,
            ]);
        } else {
            Audit::log('user.create', "Menambah pengguna {$d['username']} (role {$roleName((int) $d['role_id'])})", [
                'entity' => 'user', 'entity_id' => $newId, 'after' => $show($d),
            ]);
        }

        return redirect()->to(site_url('users'))->with('success', 'Pengguna disimpan.');
    }

    public function delete(int $id)
    {
        $u = $this->find($id);
        if ($id === (int) Auth::user()['id']) {
            return redirect()->back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }
        db_connect()->table('users')->where('id', $id)->delete();
        Audit::log('user.delete', "Menghapus pengguna {$u['username']}", [
            'entity' => 'user', 'entity_id' => $id, 'before' => ['name' => $u['name'], 'username' => $u['username'], 'email' => $u['email'], 'role' => $u['slug']],
        ]);

        return redirect()->back()->with('success', 'Pengguna dihapus.');
    }
}
