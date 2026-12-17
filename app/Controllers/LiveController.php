<?php

namespace App\Controllers;

use App\Libraries\DatabaseBackup;
use App\Libraries\Settings;
use App\Libraries\SyncService;

/** Live monitor: tampilkan check-in terbaru secara bergantian */
class LiveController extends BaseController
{
    private const MAX_ITEMS = 50;

    public function index()
    {
        return view('live', [
            'pollMs' => max(2, (int) setting('live_poll_seconds')) * 1000,
            'showMs' => max(3, (int) setting('live_show_seconds')) * 1000,
        ]);
    }

    public function feed()
    {
        session_write_close(); // penarikan API tidak boleh menahan permintaan lain
        $pulled = $this->pull();
        $db     = db_connect();
        $after  = $this->request->getGet('after');
        $after  = is_string($after) && ctype_digit($after) ? (int) $after : null;
        $lastId = (int) ($db->table('visits')->selectMax('id', 'm')->get()->getRow()->m ?? 0);

        $items = [];
        if ($after !== null && $lastId > $after) {
            $maxAge = max(1, (int) Settings::get('live_max_age'));
            $rows   = $this->base()->where('v.id >', $after)
                ->where('v.visited_at >=', date('Y-m-d H:i:s', time() - $maxAge * 60))
                ->orderBy('v.id', 'DESC')->limit(self::MAX_ITEMS)->get()->getResultArray();
            usort($rows, static fn ($a, $b) => [$a['visited_at'], $a['id']] <=> [$b['visited_at'], $b['id']]);
            $items = array_map([$this, 'format'], $rows);
        }
        $history = array_map([$this, 'format'], $this->base()->orderBy('v.visited_at', 'DESC')->orderBy('v.id', 'DESC')->limit(10)->get()->getResultArray());

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON([
            'items' => $items, 'history' => $history, 'last_id' => $lastId,
            'server_time' => time(), 'pulled' => $pulled['ran'],
            'api_error' => (bool) $db->table('data_sources')->where(['active' => 1, 'last_status' => 'error'])->countAllResults(),
        ]);
    }

    private function base()
    {
        return db_connect()->table('visits v')
            ->select('v.*, m.member_code AS m_code, m.name AS m_name, m.type AS m_type, m.gender AS m_gender, m.institution AS m_institution, '
                . 'm.semester AS m_semester, m.study_program AS m_program, m.class_name AS m_class, m.id AS m_id')
            ->join('members m', 'm.id = v.member_id OR (v.member_id IS NULL AND v.member_code IS NOT NULL AND m.member_code = v.member_code)', 'left')
            ->where('v.deleted_at', null);
    }

    /** @return array{ran: bool} */
    private function pull(): array
    {
        $every = (int) Settings::get('live_pull_seconds');
        $out   = ['ran' => false];
        if ($every <= 0 || DatabaseBackup::restoring()) {
            return $out;
        }
        $db   = db_connect();
        $lock = 'perpus_live_' . $db->database;
        if (! (int) $db->query('SELECT GET_LOCK(?, 0) l', [$lock])->getRow()->l) {
            return $out; // pengguna lain sedang menarik data
        }

        try {
            // Baca langsung dari database: cache pengaturan hanya berlaku di satu permintaan
            $last = (int) ($db->table('settings')->where('key', 'live_last_pull')->get()->getRow()->value ?? 0);
            if (time() - $last >= $every) {
                Settings::set(['live_last_pull' => (string) time()]);
                $svc = new SyncService();
                foreach ($db->table('data_sources')->where('active', 1)->get()->getResultArray() as $src) {
                    $svc->run($src, 'live', null, null, true);
                }
                $out['ran'] = true;
            }
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        return $out;
    }

    private function format(array $v): array
    {
        $member = $v['m_id'] ? [
            'member_code' => $v['m_code'], 'name' => $v['m_name'], 'type' => $v['m_type'], 'gender' => $v['m_gender'],
            'institution' => $v['m_institution'], 'semester' => $v['m_semester'], 'study_program' => $v['m_program'], 'class_name' => $v['m_class'],
        ] : null;
        $raw = null;
        if (! $member && ! empty($v['raw'])) {
            $raw = json_decode($v['raw'], true);
        }

        return [
            'id' => (int) $v['id'], 'name' => $v['name'], 'member_code' => $v['member_code'], 'type' => $v['visitor_type'],
            'gender' => $v['gender'], 'semester' => $v['semester'], 'study_program' => $v['study_program'], 'class_name' => $v['class_name'],
            'institution' => $v['institution'], 'purpose' => $v['purpose'], 'source' => $v['source'],
            'at' => $v['visited_at'], 'ts' => strtotime($v['visited_at']),
            'member' => $member, 'raw' => is_array($raw) ? $raw : null,
        ];
    }
}
