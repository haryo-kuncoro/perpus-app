<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Settings;
use App\Libraries\SyncService;
use CodeIgniter\Exceptions\PageNotFoundException;

class SourceController extends BaseController
{
    private const API = ['url', 'method', 'auth_type', 'auth_name', 'headers', 'query', 'from_param', 'to_param', 'date_format',
        'page_param', 'limit_param', 'limit', 'data_path', 'default_type'];
    private const DB = ['db_driver', 'db_host', 'db_port', 'db_name', 'db_user', 'db_table', 'default_type'];

    private function find(int $id): array
    {
        return db_connect()->table('data_sources')->where('id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    /** Tampilan konfigurasi untuk audit: rahasia, header, dan query string tidak pernah ikut tercatat */
    private function auditView(array $cfg): array
    {
        $o = [];
        foreach ($cfg as $k => $v) {
            if ($k === 'map' && is_array($v)) {
                foreach ($v as $f => $x) {
                    $o["map.{$f}"] = $x;
                }
            } elseif (in_array($k, ['auth_secret', 'db_pass'], true)) {
                $o[$k] = $v !== '' ? '(tersimpan)' : '';
            } elseif (in_array($k, ['headers', 'query'], true)) {
                $o[$k] = $v !== '' ? '(tersimpan #' . substr(sha1((string) $v), 0, 6) . ')' : '';
            } elseif ($k === 'url') {
                $o[$k] = preg_replace('/\?.*$/', '?…', (string) $v);
            } else {
                $o[$k] = $v;
            }
        }

        return $o;
    }

    public function index()
    {
        return view('sources/index', ['page' => paginate(db_connect()->table('data_sources')->orderBy('name'))]);
    }

    public function form(int $id = 0)
    {
        $src = $id ? $this->find($id) : ['id' => 0, 'name' => '', 'type' => 'api', 'active' => 1, 'config' => '{}', 'cursor_time' => null];

        return view('sources/form', ['src' => $src, 'cfg' => json_decode($src['config'] ?: '{}', true)]);
    }

    public function save()
    {
        $id   = (int) $this->request->getPost('id');
        $old  = $id ? $this->find($id) : null;
        $prev = json_decode($old['config'] ?? '{}', true) ?: [];
        $name = mb_substr(trim((string) $this->request->getPost('name')), 0, 100);
        $type = $this->request->getPost('type') === 'database' ? 'database' : 'api';
        $str  = fn (string $k) => trim((string) $this->request->getPost($k));
        $cfg  = [
            'initial_days'    => max(1, min(3650, (int) ($str('initial_days') ?: 30))),
            'overlap_minutes' => max(0, min(1440, (int) ($str('overlap_minutes') === '' ? 5 : $str('overlap_minutes')))),
        ];
        foreach ($type === 'api' ? self::API : self::DB as $k) {
            // default_type ada di dua kelompok isian; yang tampil dikirim dengan nama sendiri
            $cfg[$k] = $str($k === 'default_type' ? "default_type_{$type}" : $k);
        }
        foreach (array_keys(SyncService::FIELDS) as $field) {
            $x = $this->request->getPost("map_{$field}");
            $cfg['map'][$field] = is_string($x) ? trim($x) : '';
        }
        $secretKey = $type === 'api' ? 'auth_secret' : 'db_pass';
        $secret    = (string) $this->request->getPost($secretKey);
        // Kata sandi/token lama hanya dipakai bila tujuan tidak berubah, agar tidak bisa dikirim ke server lain
        $target     = static fn (array $c) => $type === 'api' ? ($c['url'] ?? '') : ($c['db_host'] ?? '') . ':' . ($c['db_port'] ?? '') . ':' . ($c['db_user'] ?? '');
        $sameTarget = $old && $old['type'] === $type && $target($prev) === $target($cfg);
        $cfg[$secretKey] = $secret !== '' ? Settings::encrypt($secret) : ($sameTarget ? ($prev[$secretKey] ?? '') : '');

        $error = null;
        if ($name === '') {
            $error = 'Nama sumber wajib diisi.';
        } elseif ($type === 'api' && (! preg_match('#^https?://#i', $cfg['url']) || ! filter_var($cfg['url'], FILTER_VALIDATE_URL))) {
            $error = 'URL API tidak valid.';
        } elseif ($type === 'database' && ($cfg['db_host'] === '' || $cfg['db_name'] === '' || $cfg['db_table'] === ''
            || $cfg['map']['visited_at'] === '' || $cfg['map']['external_id'] === '')) {
            $error = 'Host, database, tabel, kolom ID unik, dan kolom waktu wajib diisi.';
        } elseif ($type === 'api' && $cfg['map']['visited_at'] === '') {
            $error = 'Petakan field waktu kunjungan.';
        }
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $row = ['name' => $name, 'type' => $type, 'active' => $this->request->getPost('active') ? 1 : 0, 'config' => json_encode($cfg)];
        if ($this->request->getPost('reset_cursor')) {
            $row += ['cursor_time' => null, 'last_run_at' => null];
        }
        $t = db_connect()->table('data_sources');
        if ($id) {
            $t->where('id', $id)->update($row);
            $ch = Audit::diff($this->auditView($prev) + ['name' => $old['name'], 'type' => $old['type'], 'active' => $old['active']],
                $this->auditView($cfg) + ['name' => $name, 'type' => $type, 'active' => $row['active']]);
            if ($this->request->getPost('reset_cursor')) {
                $ch['posisi_sinkron'] = [$old['cursor_time'], '(diulang dari awal)'];
            }
            Audit::log('source.update', "Mengubah sumber data {$name}" . ($ch ? ' (' . implode(', ', array_keys($ch)) . ')' : ' (tanpa perubahan nilai)'), [
                'entity' => 'source', 'entity_id' => $id, 'changes' => $ch,
            ]);
        } else {
            $t->insert($row);
            $id = db_connect()->insertID();
            Audit::log('source.create', "Menambah sumber data {$name} ({$type})", [
                'entity' => 'source', 'entity_id' => $id, 'after' => $this->auditView($cfg) + ['name' => $name, 'type' => $type, 'active' => $row['active']],
            ]);
        }

        return redirect()->to(site_url("sources/{$id}/edit"))->with('success', 'Sumber data disimpan. Gunakan "Uji koneksi" untuk memastikan.');
    }

    public function test(int $id)
    {
        $src = $this->find($id);
        try {
            $rows = (new SyncService())->test($src);
            Audit::log('source.test', "Uji koneksi sumber data {$src['name']}: berhasil, " . count($rows) . ' baris contoh', ['entity' => 'source', 'entity_id' => $id]);

            return $this->response->setJSON(['ok' => true, 'total' => count($rows), 'warning' => SyncService::idWarning($src, $rows),
                'rows' => array_slice($rows, 0, 5)]);
        } catch (\Throwable $e) {
            Audit::log('source.test', "Uji koneksi sumber data {$src['name']}: GAGAL — " . Audit::scrub($e->getMessage()), ['entity' => 'source', 'entity_id' => $id, 'status' => 'fail']);

            return $this->response->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function delete(int $id)
    {
        $old = $this->find($id);
        db_connect()->table('data_sources')->where('id', $id)->delete();
        Audit::log('source.delete', "Menghapus sumber data {$old['name']} ({$old['type']})", [
            'entity' => 'source', 'entity_id' => $id, 'before' => $this->auditView(json_decode($old['config'] ?: '{}', true) ?: []) + ['name' => $old['name'], 'type' => $old['type']],
        ]);

        return redirect()->back()->with('success', 'Sumber dihapus. Data yang sudah ditarik tetap ada.');
    }

    public function sync()
    {
        $db = db_connect();

        return view('sources/sync', [
            'sources' => paginate($db->table('data_sources')->where('active', 1)->orderBy('name'), null, 'spage'),
            'logs'    => paginate($db->table('sync_logs l')->select('l.*, s.name')->join('data_sources s', 's.id = l.source_id')->orderBy('l.id', 'DESC')),
        ]);
    }

    public function run(int $id)
    {
        $src  = $this->find($id);
        $from = valid_date((string) $this->request->getPost('from'));
        $to   = valid_date((string) $this->request->getPost('to'));
        if (! $src['active']) {
            return redirect()->back()->with('error', 'Sumber ini nonaktif.');
        }
        if ($from xor $to) {
            return redirect()->back()->with('error', 'Isi kedua tanggal rentang, atau kosongkan keduanya.');
        }
        session_write_close();
        $r = (new SyncService())->run($src, 'manual', $from ? $from . ' 00:00:00' : null, $to ? $to . ' 23:59:59' : null);
        session()->start();

        return redirect()->to(site_url('sync'))->with($r['status'] === 'ok' ? 'success' : 'error', "{$r['name']}: {$r['message']}");
    }
}
