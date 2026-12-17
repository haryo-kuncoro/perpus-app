<?php

namespace App\Controllers;

use App\Libraries\BaseUrl;
use App\Libraries\Installer;

/** Halaman pemasangan. Hanya ada selama aplikasi belum terpasang (lihat InstallGuard) */
class InstallController extends BaseController
{
    private function defaults(): array
    {
        $env  = Installer::currentEnv();
        $base = BaseUrl::detect() ?? config('App')->baseURL;

        return [
            'base_url' => $base, 'db_host' => $env['database.default.hostname'] ?? 'localhost',
            'db_port' => $env['database.default.port'] ?? '3306', 'db_name' => $env['database.default.database'] ?? 'perpus',
            'db_user' => $env['database.default.username'] ?? 'root', 'db_pass' => '',
            'create_db' => '1', 'environment' => BaseUrl::isDevHost(BaseUrl::authority($base)) ? 'development' : 'production',
            'timezone' => $env['app.appTimezone'] ?? 'Asia/Jakarta', 'institution' => 'Perpustakaan',
            'session_minutes' => (string) (isset($env['session.expiration']) ? max(5, intdiv((int) $env['session.expiration'], 60)) : 120),
            'admin_name' => 'Super Administrator', 'admin_username' => 'superadmin', 'admin_email' => '',
        ];
    }

    private function page(array $extra = [])
    {
        $req = Installer::requirements();

        return view('install/index', $extra + [
            'req' => $req, 'blocked' => Installer::blocked($req), 'v' => array_merge($this->defaults(), (array) session()->getFlashdata('old')),
            'phpVersion' => PHP_VERSION,
        ]);
    }

    public function index()
    {
        return $this->page();
    }

    public function run()
    {
        if (Installer::blocked(Installer::requirements())) {
            return redirect()->to(site_url('install'))->with('error', 'Perbaiki dulu pemeriksaan sistem yang gagal.');
        }
        $rules = [
            'base_url'       => 'required|regex_match[/^https?:\/\/[^\s\/]+(\/[^\s]*)?$/]|max_length[255]',
            'db_host'        => 'required|max_length[255]',
            'db_port'        => 'required|is_natural_no_zero|less_than_equal_to[65535]',
            'db_name'        => 'required|regex_match[/^[A-Za-z0-9_]{1,64}$/]',
            'db_user'        => 'required|max_length[100]',
            'environment'    => 'required|in_list[production,development]',
            'timezone'       => 'required|in_list[Asia/Jakarta,Asia/Makassar,Asia/Jayapura]',
            'institution'    => 'permit_empty|max_length[150]',
            'session_minutes' => 'required|is_natural_no_zero|greater_than_equal_to[5]|less_than_equal_to[43200]',
            'admin_name'     => 'required|max_length[100]',
            'admin_username' => 'required|alpha_dash|min_length[3]|max_length[50]',
            'admin_email'    => 'required|valid_email|max_length[150]',
            'admin_password' => 'required|min_length[8]|max_length[72]',
            'admin_confirm'  => 'required|matches[admin_password]',
        ];
        $messages = [
            'db_name' => ['regex_match' => 'Nama database hanya boleh huruf, angka, dan garis bawah.'],
            'base_url' => ['regex_match' => 'Alamat situs harus diawali http:// atau https://.'],
            'admin_confirm' => ['matches' => 'Konfirmasi kata sandi tidak sama.'],
            'session_minutes' => ['greater_than_equal_to' => 'Lama sesi login minimal 5 menit.', 'less_than_equal_to' => 'Lama sesi login maksimal 43200 menit (30 hari).', 'is_natural_no_zero' => 'Lama sesi login harus berupa angka menit.'],
        ];
        $input = $this->request->getPost();
        $keep  = static fn () => redirect()->to(site_url('install'))->with('old', array_diff_key($input, ['db_pass' => 1, 'admin_password' => 1, 'admin_confirm' => 1, 'csrf_test_name' => 1]));
        if (! $this->validateData($input, $rules, $messages)) {
            return $keep()->with('error', implode(' ', array_values($this->validator->getErrors())));
        }
        $input['base_url']  = rtrim($input['base_url'], '/') . '/';
        $input['db_pass']   = (string) ($input['db_pass'] ?? '');
        $input['create_db'] = ! empty($input['create_db']);
        $input['demo']      = ! empty($input['demo']);

        try {
            Installer::install($input);
        } catch (\Throwable $e) {
            log_message('error', 'Instalasi gagal: ' . $e->getMessage());

            return $keep()->with('error', $e->getMessage());
        }
        session()->destroy();

        return view('install/done', ['username' => $input['admin_username'], 'base' => $input['base_url']]);
    }
}
