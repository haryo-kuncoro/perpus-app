<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Visitors;

class MemberController extends BaseController
{
    public function index()
    {
        $q = is_string($x = $this->request->getGet('q')) ? trim($x) : '';
        $b = db_connect()->table('members');
        if ($q !== '') {
            $b->groupStart()->like('name', $q)->orLike('member_code', $q)->orLike('institution', $q)->groupEnd();
        }

        return view('members/index', ['page' => paginate($b->orderBy('name')), 'q' => $q]);
    }

    public function form(int $id = 0)
    {
        $m = $id ? db_connect()->table('members')->where('id', $id)->get()->getRowArray() : null;

        return view('members/form', ['member' => $m]);
    }

    public function save()
    {
        $id = (int) $this->request->getPost('id');
        $in = fn (string $k, int $len) => mb_substr(trim((string) $this->request->getPost($k)), 0, $len);
        $d  = [
            'member_code' => $in('member_code', 50), 'name' => $in('name', 150), 'type' => $in('type', 60) ?: null,
            'gender' => Visitors::gender($in('gender', 10)), 'institution' => $in('institution', 150) ?: null,
            'study_program' => $in('study_program', 150) ?: null, 'semester' => Visitors::semester($in('semester', 2)),
            'class_name' => $in('class_name', 50) ?: null,
            'active' => $this->request->getPost('active') ? 1 : 0,
        ];
        $t = db_connect()->table('members');
        if ($d['member_code'] === '' || $d['name'] === '') {
            return redirect()->back()->withInput()->with('error', 'Kode anggota dan nama wajib diisi.');
        }
        if ($t->where('member_code', $d['member_code'])->where('id !=', $id)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Kode anggota sudah dipakai.');
        }
        $old = $id ? db_connect()->table('members')->where('id', $id)->get()->getRowArray() : null;
        if ($id && ! $old) {
            return redirect()->to(site_url('members'))->with('error', 'Anggota tidak ditemukan.');
        }
        $id ? $t->where('id', $id)->update($d) : $t->insert($d);
        if ($old) {
            $ch = Audit::diff($old, $d);
            Audit::log('member.update', "Mengubah anggota {$old['member_code']} — {$old['name']}" . ($ch ? ' (' . implode(', ', array_keys($ch)) . ')' : ' (tanpa perubahan nilai)'), [
                'entity' => 'member', 'entity_id' => $id, 'changes' => $ch,
            ]);
        } else {
            Audit::log('member.create', "Menambah anggota {$d['member_code']} — {$d['name']}", [
                'entity' => 'member', 'entity_id' => db_connect()->insertID(), 'after' => $d,
            ]);
        }

        return redirect()->to(site_url('members'))->with('success', 'Anggota disimpan.');
    }

    public function delete(int $id)
    {
        $old = db_connect()->table('members')->where('id', $id)->get()->getRowArray();
        db_connect()->table('members')->where('id', $id)->delete();
        if ($old) {
            Audit::log('member.delete', "Menghapus anggota {$old['member_code']} — {$old['name']}", ['entity' => 'member', 'entity_id' => $id, 'before' => $old]);
        }

        return redirect()->back()->with('success', 'Anggota dihapus. Riwayat kunjungannya tetap tersimpan.');
    }
}
