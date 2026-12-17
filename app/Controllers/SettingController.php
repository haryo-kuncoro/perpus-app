<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\Mailer;
use App\Libraries\Settings;

class SettingController extends BaseController
{
    public function index()
    {
        return view('settings', ['s' => Settings::all()]);
    }

    public function save()
    {
        $p   = fn (string $k) => trim((string) $this->request->getPost($k));
        $int = static fn (string $v, int $min, int $max, int $def) => (string) (is_numeric($v) ? max($min, min($max, (int) $v)) : $def);
        $unit = $p('sync_unit') === 'hour' ? 'hour' : 'minute';
        $m    = (int) $int($p('morning_start'), 0, 22, 5);
        $a    = (int) $int($p('afternoon_start'), 1, 23, 12);
        $n    = (int) $int($p('night_start'), 2, 23, 18);
        if (! ($m < $a && $a < $n)) {
            return redirect()->back()->withInput()->with('error', 'Jam sesi harus berurutan: pagi < siang < malam.');
        }
        $days = array_intersect(array_map('intval', (array) $this->request->getPost('service_days')), range(1, 7));
        $data = [
            'app_name' => mb_substr($p('app_name') ?: 'PustakaPantau', 0, 60), 'institution' => mb_substr($p('institution'), 0, 120),
            'per_page' => $int($p('per_page'), 5, 200, 20), 'sync_enabled' => $p('sync_enabled') ? '1' : '0',
            'sync_every' => $int($p('sync_every'), 1, $unit === 'hour' ? 168 : 1440, 15), 'sync_unit' => $unit,
            'poll_seconds' => $int($p('poll_seconds'), 15, 3600, 60),
            'session_minutes' => $p('session_minutes') === '' ? '' : $int($p('session_minutes'), 5, 43200, 120),
            'live_pull_seconds' => $p('live_pull_seconds') === '0' ? '0' : $int($p('live_pull_seconds'), 3, 3600, 10),
            'live_poll_seconds' => $int($p('live_poll_seconds'), 2, 60, 3),
            'live_show_seconds' => $int($p('live_show_seconds'), 3, 60, 6),
            'live_max_age' => $int($p('live_max_age'), 1, 1440, 30),
            'morning_start' => $m, 'afternoon_start' => $a, 'night_start' => $n,
            'service_days' => implode(',', $days ?: range(1, 6)),
            'composition_chart' => in_array($p('composition_chart'), ['semester', 'prodi', 'both', 'none'], true) ? $p('composition_chart') : 'semester',
            'smtp_host' => $p('smtp_host'), 'smtp_port' => $int($p('smtp_port'), 1, 65535, 587),
            'smtp_crypto' => in_array($p('smtp_crypto'), ['tls', 'ssl', 'none'], true) ? $p('smtp_crypto') : 'tls',
            'smtp_user' => $p('smtp_user'), 'mail_from' => filter_var($p('mail_from'), FILTER_VALIDATE_EMAIL) ?: '',
            'mail_from_name' => mb_substr($p('mail_from_name'), 0, 80),
        ];
        $pass = (string) $this->request->getPost('smtp_pass');
        if ($pass !== '') {
            $data['smtp_pass'] = Settings::encrypt($pass);
        } elseif ($data['smtp_host'] !== Settings::get('smtp_host')) {
            $data['smtp_pass'] = '';
        }
        Settings::set($data);

        return redirect()->to(site_url('settings'))->with('success', 'Pengaturan disimpan.');
    }

    public function mailTest()
    {
        $to    = Auth::user()['email'];
        $error = Mailer::send($to, 'Uji SMTP', '<p>Konfigurasi SMTP berhasil.</p>');

        return redirect()->to(site_url('settings'))->with($error ? 'error' : 'success',
            $error ? 'Gagal mengirim: ' . mb_substr($error, 0, 400) : "Email uji terkirim ke {$to}.");
    }
}
