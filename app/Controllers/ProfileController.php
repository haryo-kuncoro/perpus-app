<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;

class ProfileController extends BaseController
{
    public function index()
    {
        return view('profile', ['user' => Auth::user()]);
    }

    public function save()
    {
        $user = Auth::user();
        $name = trim((string) $this->request->getPost('name'));
        $pass = (string) $this->request->getPost('password');
        $back = static fn (string $m) => redirect()->to(site_url('profile'))->with('error', $m);
        if ($name === '') {
            return $back('Nama wajib diisi.');
        }
        $data = ['name' => mb_substr($name, 0, 120)];
        if ($pass !== '' || $user['must_change_password']) {
            if (! password_verify((string) $this->request->getPost('current'), $user['password'])) {
                return $back('Kata sandi saat ini salah.');
            }
            if (strlen($pass) < 8 || $pass !== (string) $this->request->getPost('password_confirm') || password_verify($pass, $user['password'])) {
                return $back('Kata sandi baru minimal 8 karakter, berbeda dari yang lama, dan konfirmasi harus sama.');
            }
            $data += ['password' => password_hash($pass, PASSWORD_DEFAULT), 'must_change_password' => 0];
            session()->set('stamp', Auth::stamp($data['password']));
        }
        db_connect()->table('users')->where('id', $user['id'])->update($data);
        if ($data['name'] !== $user['name']) {
            Audit::log('user.profile', "Mengubah nama profil {$user['username']}", [
                'entity' => 'user', 'entity_id' => $user['id'], 'changes' => ['name' => [$user['name'], $data['name']]],
            ]);
        }
        if (isset($data['password'])) {
            Audit::log('auth.password_change', "Mengganti kata sandi sendiri: {$user['username']}", ['entity' => 'user', 'entity_id' => $user['id']]);
        }

        return redirect()->to(site_url('profile'))->with('success', 'Profil disimpan.');
    }
}
