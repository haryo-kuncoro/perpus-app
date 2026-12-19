<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Libraries\SyncService;
use App\Libraries\Visitors;

class VisitController extends BaseController
{
    private function get(string $k): string
    {
        $v = $this->request->getGet($k);

        return is_string($v) ? trim($v) : '';
    }

    public function index()
    {
        $f = ['q' => $this->get('q'), 'from' => valid_date($this->get('from')) ?? '', 'to' => valid_date($this->get('to')) ?? '',
            'type' => $this->get('type'), 'source' => $this->get('source')];
        $b = db_connect()->table('visits')->where('deleted_at', null);
        if ($f['q'] !== '') {
            $b->groupStart()->like('name', $f['q'])->orLike('member_code', $f['q'])->orLike('institution', $f['q'])->groupEnd();
        }
        if ($f['from']) {
            $b->where('visited_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to']) {
            $b->where('visited_at <=', $f['to'] . ' 23:59:59');
        }
        if ($f['type'] !== '') {
            $b->where('visitor_type', $f['type']);
        }
        if (in_array($f['source'], ['manual', 'import', 'api', 'db'], true)) {
            $b->where('source', $f['source']);
        }
        $page  = paginate($b->orderBy('visited_at', 'DESC')->orderBy('id', 'DESC'));
        $types = db_connect()->table('visits')->distinct()->select('visitor_type')->where('visitor_type IS NOT NULL')->orderBy('visitor_type')->get()->getResultArray();

        return view('visits/index', ['page' => $page, 'f' => $f, 'types' => array_column($types, 'visitor_type')]);
    }

    public function create()
    {
        return view('visits/form', ['visit' => null]);
    }

    public function edit(int $id)
    {
        return view('visits/form', ['visit' => $this->find($id)]);
    }

    private function find(int $id): array
    {
        $row = db_connect()->table('visits')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $row) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $row;
    }

    /** Kolom kunjungan yang berguna untuk jejak audit */
    private function snapshot(array $r): array
    {
        return array_intersect_key($r, array_flip(['member_code', 'name', 'visitor_type', 'gender', 'institution', 'study_program', 'semester', 'class_name', 'purpose', 'visited_at', 'source']));
    }

    private function member(string $code): ?array
    {
        return $code === '' ? null : db_connect()->table('members')->where('member_code', $code)->get()->getRowArray();
    }

    public function lookup()
    {
        $m = $this->member($this->get('code'));

        return $this->response->setJSON(['member' => $m]);
    }

    /** @return array|string baris siap simpan atau pesan galat */
    private function input(): array|string
    {
        $v = [];
        foreach (['member_code', 'name', 'visitor_type', 'gender', 'institution', 'study_program', 'semester', 'class_name', 'purpose', 'visited_at'] as $k) {
            $x     = $this->request->getPost($k);
            $v[$k] = is_string($x) ? trim($x) : '';
        }
        $member = $this->member($v['member_code']);
        if ($v['name'] === '' && ! $member) {
            return 'Isi nama pengunjung, atau kode anggota yang terdaftar.';
        }
        $at = $v['visited_at'] === '' ? date('Y-m-d H:i:s') : SyncService::parseTime($v['visited_at']);
        if (! $at || $at > date('Y-m-d H:i:s', time() + 300)) {
            return 'Waktu kunjungan tidak valid atau di masa depan.';
        }

        return Visitors::row($v, $member, $at);
    }

    public function store()
    {
        $row = $this->input();
        if (is_string($row)) {
            return redirect()->back()->withInput()->with('error', $row);
        }
        $db = db_connect();
        $db->table('visits')->insert($row + ['source' => 'manual', 'created_by' => Auth::user()['id']]);
        Audit::log('visit.create', "Menambah kunjungan manual: {$row['name']}", [
            'entity' => 'visit', 'entity_id' => $db->insertID(), 'after' => $this->snapshot($row),
        ]);

        return redirect()->to(site_url('visits/new'))->with('success', "Kunjungan {$row['name']} tercatat.");
    }

    /** Input cepat: satu kode anggota per baris */
    public function batch()
    {
        $codes = array_slice(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', (string) $this->request->getPost('codes'))), 'strlen'), 0, 200);
        if (! $codes) {
            return redirect()->back()->with('error', 'Masukkan minimal satu kode anggota.');
        }
        $ok      = 0;
        $unknown = [];
        foreach ($codes as $code) {
            $m = $this->member($code);
            if (! $m || ! $m['active']) {
                $unknown[] = $code;

                continue;
            }
            db_connect()->table('visits')->insert(Visitors::row(['member_code' => $m['member_code'],
                'purpose' => (string) $this->request->getPost('purpose')], $m, date('Y-m-d H:i:s'))
                + ['source' => 'manual', 'created_by' => Auth::user()['id']]);
            $ok++;
        }
        Audit::log('visit.batch', "Input cepat per kode anggota: {$ok} kunjungan tercatat" . ($unknown ? ', ' . count($unknown) . ' kode tidak dikenal' : ''), [
            'entity' => 'visit', 'meta' => ['kode' => $codes, 'tercatat' => $ok, 'tidak_dikenal' => $unknown, 'keperluan' => (string) $this->request->getPost('purpose')],
        ]);
        $r = redirect()->to(site_url('visits/new'))->with('success', "{$ok} kunjungan tercatat.");

        return $unknown ? $r->with('warning', 'Kode tidak ditemukan/nonaktif: ' . implode(', ', $unknown)) : $r;
    }

    public function update(int $id)
    {
        $old = $this->find($id);
        $row = $this->input();
        if (is_string($row)) {
            return redirect()->back()->withInput()->with('error', $row);
        }
        db_connect()->table('visits')->where('id', $id)->update($row);
        $changes = Audit::diff($old, $row);
        Audit::log('visit.update', "Mengubah kunjungan #{$id}: {$old['name']}" . ($changes ? ' (' . implode(', ', array_keys($changes)) . ')' : ' (tanpa perubahan nilai)'), [
            'entity' => 'visit', 'entity_id' => $id, 'changes' => $changes,
        ]);

        return redirect()->to(site_url('visits'))->with('success', 'Data diperbarui.');
    }

    /** Hapus lunak: kunci unik tetap ada sehingga sinkron tidak memasukkannya lagi */
    public function delete(int $id)
    {
        $old = $this->find($id);
        db_connect()->table('visits')->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        Audit::log('visit.delete', "Menghapus kunjungan #{$id}: {$old['name']} ({$old['visited_at']})", [
            'entity' => 'visit', 'entity_id' => $id, 'before' => $this->snapshot($old),
        ]);

        return redirect()->back()->with('success', 'Data dihapus.');
    }
}
