<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Libraries\SyncService;
use App\Libraries\Visitors;
use App\Libraries\Xlsx;
use CodeIgniter\Exceptions\PageNotFoundException;

class ImportController extends BaseController
{
    private const TYPES = [
        'visits' => ['perm' => 'visits.import', 'title' => 'Import Kunjungan', 'back' => 'visits',
            'columns' => ['kode_anggota', 'nama', 'jenis', 'jenis_kelamin', 'instansi', 'keperluan', 'tanggal', 'jam', 'prodi', 'semester', 'kelas'],
            'sample' => ['AGT0001', '', '', '', '', 'Membaca', '2026-12-01', '09:30', '', '', '']],
        'members' => ['perm' => 'members.manage', 'title' => 'Import Anggota', 'back' => 'members',
            'columns' => ['kode_anggota', 'nama', 'jenis', 'jenis_kelamin', 'instansi', 'prodi', 'semester', 'kelas'],
            'sample' => ['AGT9001', 'Contoh Nama', 'Mahasiswa', 'L', '', 'Sistem Informasi', '3', '3SI1']],
    ];

    private function type(string $type): array
    {
        $t = self::TYPES[$type] ?? throw PageNotFoundException::forPageNotFound();
        if (! Auth::can($t['perm'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $t + ['key' => $type];
    }

    public function index(string $type)
    {
        return view('import/index', ['t' => $this->type($type)]);
    }

    public function template(string $type)
    {
        $t = $this->type($type);

        return $this->response->download("template_{$type}.xlsx", Xlsx::write([$t['columns'], $t['sample']]));
    }

    public function upload(string $type)
    {
        $t    = $this->type($type);
        $back = static fn (string $m) => redirect()->to(site_url("import/{$type}"))->with('error', $m);
        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid()) {
            return $back('Pilih berkas .xlsx atau .csv.');
        }
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION));
        if (! in_array($ext, ['xlsx', 'csv'], true) || $file->getSize() > 5 * 1024 * 1024) {
            return $back('Hanya .xlsx atau .csv, maksimal 5 MB.');
        }
        try {
            $rows = Xlsx::read($file->getTempName(), $ext);
        } catch (\Throwable $e) {
            return $back($e->getMessage());
        }
        $head = array_map(static fn ($h) => str_replace(' ', '_', mb_strtolower(trim($h))), array_shift($rows) ?? []);
        if (! in_array('kode_anggota', $head, true) && ! in_array('nama', $head, true)) {
            return $back('Baris judul tidak dikenali. Gunakan template yang disediakan.');
        }
        if (count($rows) > 10000) {
            return $back('Maksimal 10.000 baris per berkas.');
        }
        $items = [];
        foreach ($rows as $i => $r) {
            $v = [];
            foreach ($t['columns'] as $c) {
                $p     = array_search($c, $head, true);
                $v[$c] = $p === false ? '' : trim((string) ($r[$p] ?? ''));
            }
            if (implode('', $v) === '') {
                continue;
            }
            $items[] = ['line' => $i + 2, 'data' => $v];
        }
        $items = $type === 'visits' ? $this->checkVisits($items) : $this->checkMembers($items);
        if (! $items) {
            return $back('Tidak ada baris data.');
        }
        foreach (glob(WRITEPATH . 'imports/*.json') as $old) {
            if (filemtime($old) < time() - 86400) {
                unlink($old);
            }
        }
        $bad = count(array_filter($items, static fn ($i) => $i['error'] !== null));
        Audit::log('import.upload', "Mengunggah berkas import {$type}: " . $file->getClientName() . ' — ' . count($items) . ' baris' . ($bad ? ", {$bad} bermasalah" : ''), [
            'entity' => $type, 'meta' => ['berkas' => $file->getClientName(), 'ukuran_byte' => $file->getSize(), 'baris' => count($items), 'bermasalah' => $bad],
        ]);
        $token = bin2hex(random_bytes(16));
        file_put_contents(WRITEPATH . "imports/{$token}.json", json_encode(['uid' => Auth::user()['id'], 'type' => $type, 'items' => $items]));

        return redirect()->to(site_url("import/{$type}/{$token}"));
    }

    private function membersByCode(array $items): array
    {
        $codes = array_values(array_unique(array_filter(array_map(static fn ($i) => $i['data']['kode_anggota'], $items), 'strlen')));
        $out   = [];
        foreach (array_chunk($codes, 1000) as $chunk) {
            foreach (db_connect()->table('members')->whereIn('member_code', $chunk)->get()->getResultArray() as $m) {
                $out[mb_strtolower($m['member_code'])] = $m;
            }
        }

        return $out;
    }

    private function checkVisits(array $items): array
    {
        $members = $this->membersByCode($items);
        foreach ($items as &$i) {
            $d    = &$i['data'];
            $date = $d['tanggal'];
            $time = $d['jam'];
            // Excel menyimpan tanggal/jam sebagai angka
            if (is_numeric($date) && $date > 20000 && $date < 80000) {
                $serial = (float) $date;
                $date   = gmdate('Y-m-d', (int) round(($serial - 25569) * 86400));
                if ($time === '' && fmod($serial, 1) > 0) {
                    $time = gmdate('H:i:s', (int) round(fmod($serial, 1) * 86400));
                }
            }
            if (is_numeric($time) && $time >= 0 && $time < 1) {
                $time = gmdate('H:i:s', (int) round($time * 86400));
            }
            $at         = SyncService::parseTime(trim($date . ' ' . str_replace('.', ':', $time)));
            $d['tanggal'] = $date;
            $d['jam']     = $time;
            $m          = $members[mb_strtolower($d['kode_anggota'])] ?? null;
            $i['error'] = null;
            if ($d['nama'] === '' && ! $m) {
                $i['error'] = $d['kode_anggota'] === '' ? 'Nama atau kode anggota kosong' : 'Kode anggota tidak terdaftar';
            } elseif (! $at) {
                $i['error'] = 'Tanggal/jam tidak valid';
            } elseif ($at > date('Y-m-d H:i:s', time() + 300)) {
                $i['error'] = 'Tanggal di masa depan';
            }
            $i['at'] = $at;
            if ($d['nama'] === '' && $m) {
                $d['nama'] = $m['name'];
            }
            unset($d);
        }

        return $items;
    }

    private function checkMembers(array $items): array
    {
        $exists = $this->membersByCode($items);
        $seen   = [];
        foreach ($items as &$i) {
            $code       = mb_strtolower($i['data']['kode_anggota']);
            $i['error'] = $code === '' || $i['data']['nama'] === '' ? 'Kode dan nama wajib diisi'
                : (isset($seen[$code]) ? 'Kode ganda di berkas' : null);
            $i['note']  = isset($exists[$code]) ? 'Diperbarui' : 'Baru';
            $seen[$code] = true;
        }

        return $items;
    }

    private function load(string $type, string $token): array
    {
        $path = WRITEPATH . "imports/{$token}.json";
        $data = preg_match('/^[a-f0-9]{32}$/', $token) && is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (! $data || $data['type'] !== $type || (int) $data['uid'] !== (int) Auth::user()['id']) {
            throw PageNotFoundException::forPageNotFound('Sesi import tidak ditemukan.');
        }

        return [$data['items'], $path];
    }

    public function preview(string $type, string $token)
    {
        $t       = $this->type($type);
        [$items] = $this->load($type, $token);
        $bad     = count(array_filter($items, static fn ($i) => $i['error'] !== null));
        if ($this->request->getGet('only') === 'error') {
            $list = array_values(array_filter($items, static fn ($i) => $i['error'] !== null));
        }

        return view('import/preview', ['t' => $t, 'token' => $token, 'page' => paginate_array($list ?? $items),
            'total' => count($items), 'bad' => $bad]);
    }

    public function confirm(string $type, string $token)
    {
        $this->type($type);
        [$items, $path] = $this->load($type, $token);
        // Klaim berkas agar klik ganda tidak mengimpor dua kali
        if (! @rename($path, $path . '.done')) {
            return redirect()->to(site_url($type))->with('warning', 'Import ini sudah diproses.');
        }
        $valid   = array_values(array_filter($items, static fn ($i) => $i['error'] === null));
        $db      = db_connect();
        $added   = 0;
        $updated = 0;
        $members = $type === 'visits' ? $this->membersByCode($valid) : [];
        $codes = ['baru' => [], 'diperbarui' => []];
        $db->transStart();
        foreach ($valid as $i) {
            $d = $i['data'];
            if ($type === 'members') {
                $row = ['member_code' => mb_substr($d['kode_anggota'], 0, 50), 'name' => mb_substr($d['nama'], 0, 150),
                    'type' => mb_substr($d['jenis'], 0, 60) ?: null, 'gender' => Visitors::gender($d['jenis_kelamin']),
                    'institution' => mb_substr($d['instansi'], 0, 150) ?: null,
                    'study_program' => mb_substr($d['prodi'], 0, 150) ?: null, 'semester' => Visitors::semester($d['semester']),
                    'class_name' => mb_substr($d['kelas'], 0, 50) ?: null];
                $old = $db->table('members')->where('member_code', $row['member_code'])->get()->getRowArray();
                if ($old) {
                    $db->table('members')->where('id', $old['id'])->update(array_filter($row, static fn ($v) => $v !== null));
                    $updated++;
                    $codes['diperbarui'][] = $row['member_code'];
                } else {
                    $db->table('members')->insert($row);
                    $added++;
                    $codes['baru'][] = $row['member_code'];
                }

                continue;
            }
            $row = Visitors::row(['member_code' => $d['kode_anggota'], 'name' => $d['nama'], 'visitor_type' => $d['jenis'],
                'gender' => $d['jenis_kelamin'], 'institution' => $d['instansi'], 'purpose' => $d['keperluan'],
                'study_program' => $d['prodi'], 'semester' => $d['semester'], 'class_name' => $d['kelas']],
                $members[mb_strtolower($d['kode_anggota'])] ?? null, $i['at']);
            $ext = sha1($row['member_code'] . '|' . $row['name'] . '|' . $i['at']);
            $db->table('visits')->ignore(true)->insert($row + ['source' => 'import', 'source_id' => 0,
                'external_id' => $ext, 'created_by' => Auth::user()['id']]);
            $added += max(0, $db->affectedRows());
        }
        $db->transComplete();
        @unlink($path . '.done');
        if (! $db->transStatus()) {
            Audit::log("import.confirm", "Import {$type} GAGAL, tidak ada data yang disimpan", ['entity' => $type, 'status' => 'fail']);

            return redirect()->to(site_url("import/{$type}"))->with('error', 'Import gagal, tidak ada data yang disimpan.');
        }
        $skip = count($items) - $added - $updated;
        Audit::log('import.confirm', "Import {$type} diproses: {$added} baru, {$updated} diperbarui, {$skip} dilewati", [
            'entity' => $type, 'meta' => ['baru' => $added, 'diperbarui' => $updated, 'dilewati' => $skip]
                + ($type === 'members' ? ['kode_baru' => array_slice($codes['baru'], 0, 100), 'kode_diperbarui' => array_slice($codes['diperbarui'], 0, 100)] : []),
        ]);

        return redirect()->to(site_url($type))->with('success', "Import selesai: {$added} baru, {$updated} diperbarui, {$skip} dilewati.");
    }
}
