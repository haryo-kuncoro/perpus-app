<?php

namespace App\Controllers;

use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Halaman audit log: hanya baca. Tidak ada rute untuk mengubah atau menghapus baris. */
class AuditController extends BaseController
{
    private const EXPORT_LIMIT = 20000;

    private function filters(): array
    {
        $g    = fn (string $k) => is_string($v = $this->request->getGet($k)) ? trim($v) : '';
        $date = static fn (string $v, string $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : $def;
        $f    = [
            'from' => $date($g('from'), date('Y-m-d', strtotime('-6 days'))), 'to' => $date($g('to'), date('Y-m-d')),
            'category' => array_key_exists($g('category'), Audit::CATEGORIES) ? $g('category') : '',
            'status' => in_array($g('status'), ['ok', 'fail'], true) ? $g('status') : '',
            'user' => mb_substr($g('user'), 0, 100), 'ip' => mb_substr($g('ip'), 0, 45), 'q' => mb_substr($g('q'), 0, 100),
        ];
        if ($f['from'] > $f['to']) {
            [$f['from'], $f['to']] = [$f['to'], $f['from']];
        }

        return $f;
    }

    private function query(array $f)
    {
        $b = db_connect()->table('audit_logs')->where('created_at >=', $f['from'] . ' 00:00:00')->where('created_at <=', $f['to'] . ' 23:59:59');
        foreach (['category', 'status'] as $k) {
            if ($f[$k] !== '') {
                $b->where($k, $f[$k]);
            }
        }
        if ($f['user'] !== '') {
            $b->like('username', $f['user']);
        }
        if ($f['ip'] !== '') {
            $b->like('ip', $f['ip'], 'after');
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('summary', $f['q'])->orLike('action', $f['q'])->orLike('entity_id', $f['q'])->groupEnd();
        }

        return $b;
    }

    /** Tabel belum ada bila berkas sudah ditimpa tetapi migrasi belum dijalankan */
    private function missing()
    {
        return db_connect()->tableExists('audit_logs') ? null
            : redirect()->to(site_url('migrations'))->with('warning', 'Tabel audit log belum dibuat. Jalankan migrasi database terlebih dahulu.');
    }

    public function index()
    {
        if ($r = $this->missing()) {
            return $r;
        }
        $f    = $this->filters();
        $page = paginate($this->query($f)->orderBy('id', 'DESC'));

        return view('audit/index', ['f' => $f, 'page' => $page, 'categories' => Audit::CATEGORIES,
            'keep' => (int) setting('audit_keep_days'), 'total' => db_connect()->table('audit_logs')->countAllResults()]);
    }

    /** Rincian satu baris (JSON, dirender dengan textContent di sisi klien) */
    public function show(int $id)
    {
        $row = ! db_connect()->tableExists('audit_logs') ? throw PageNotFoundException::forPageNotFound() : db_connect()->table('audit_logs')->where('id', $id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $row['details'] = $row['details'] ? json_decode($row['details'], true) : null;

        return $this->response->setJSON($row);
    }

    public function export()
    {
        if ($r = $this->missing()) {
            return $r;
        }
        $f    = $this->filters();
        $rows = $this->query($f)->orderBy('id', 'DESC')->limit(self::EXPORT_LIMIT)->get()->getResultArray();
        Audit::log('audit.export', 'Mengekspor audit log ke CSV ' . $f['from'] . ' s.d. ' . $f['to'] . ' (' . count($rows) . ' baris)', [
            'entity' => 'audit', 'meta' => array_filter($f) + ['jumlah_baris' => count($rows)],
        ]);
        // Sel yang diawali = + - @ diberi apostrof agar tidak dibaca sebagai rumus oleh Excel
        $safe = static fn ($v) => ($v = (string) $v) !== '' && strpbrk($v[0], "=+-@\t\r") ? "'" . $v : $v;
        $out  = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Waktu', 'Pengguna', 'Kategori', 'Aksi', 'Status', 'Ringkasan', 'Entitas', 'ID entitas', 'IP', 'Rincian'], ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, [$r['created_at'], $r['username'], Audit::CATEGORIES[$r['category']] ?? $r['category'], $r['action'],
                $r['status'] === 'ok' ? 'Berhasil' : 'Gagal', $r['summary'], $r['entity'], $r['entity_id'], $r['ip'], $r['details']]), ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response->download("audit-log_{$f['from']}_{$f['to']}.csv", $csv);
    }
}
