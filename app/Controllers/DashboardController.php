<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\Settings;
use App\Libraries\SyncService;
use App\Libraries\VisitStats;

class DashboardController extends BaseController
{
    public function index()
    {
        if (! Auth::can('dashboard.view')) {
            return view('welcome');
        }

        return view('dashboard', ['pollSeconds' => max(15, (int) setting('poll_seconds'))]);
    }

    private function stats(): array
    {
        $g    = fn (string $k) => is_string($v = $this->request->getGet($k)) ? $v : null;
        $data = (new VisitStats())->dashboard($g('range') ?? '30d', $g('from'), $g('to'));
        $last = db_connect()->table('data_sources')->selectMax('last_success_at', 't')->where('active', 1)->get()->getRow()->t;
        $data['lastSync'] = $last ? tgl($last) : null;

        return $data;
    }

    public function data()
    {
        return $this->response->setJSON($this->stats());
    }

    /** Polling: jalankan sumber yang jatuh tempo, lalu kirim data terbaru */
    public function poll()
    {
        session_write_close(); // jangan menahan permintaan lain selama sinkronisasi
        $results = Settings::get('sync_enabled') === '1' ? (new SyncService())->runDue('dashboard') : [];

        return $this->response->setJSON($this->stats() + [
            'sync' => [
                'inserted' => array_sum(array_column($results, 'inserted')),
                'errors'   => array_values(array_map(static fn ($r) => $r['name'], array_filter($results, static fn ($r) => $r['status'] === 'error'))),
            ],
        ]);
    }
}
