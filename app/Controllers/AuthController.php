<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Libraries\Mailer;

class AuthController extends BaseController
{
    public function login()
    {
        if (Auth::user()) {
            return redirect()->to(site_url('/'));
        }
        session()->set('form_at', time());
        session()->remove('captcha');

        return view('auth/login');
    }

    /** Dipanggil saat ceklis "Saya bukan robot" dicentang */
    public function captcha()
    {
        if (! session('form_at')) {
            session()->set('form_at', time());
        }
        $token = bin2hex(random_bytes(16));
        session()->set('captcha', ['token' => $token, 'at' => time()]);

        return $this->response->setJSON(['token' => $token]);
    }

    private function human(): bool
    {
        $c = session('captcha');
        session()->remove('captcha');

        return $c
            && (string) $this->request->getPost('website') === ''          // honeypot
            && $this->request->getPost('not_robot') === '1'
            && hash_equals($c['token'], (string) $this->request->getPost('captcha_token'))
            && time() - $c['at'] < 600
            && time() - (int) session('form_at') >= 2;
    }

    private function throttled(string $key, int $max, int $seconds): bool
    {
        return ! service('throttler')->check(md5($key), $max, $seconds);
    }

    public function attempt()
    {
        $login = trim((string) $this->request->getPost('login'));
        $back  = static fn (string $msg) => redirect()->to(site_url('login'))->with('error', $msg)->with('login', $login);
        $ip    = $this->request->getIPAddress();

        $who  = ['id' => null, 'username' => mb_substr($login, 0, 100) ?: '(kosong)'];
        $fail = static fn (string $action, string $why) => Audit::log($action, $why, [
            'status' => 'fail', 'user' => $who, 'entity' => 'user', 'meta' => ['login_dicoba' => mb_substr($login, 0, 100)],
        ]);
        if ($this->throttled("login_ip_{$ip}", 15, MINUTE) || $this->throttled('login_user_' . mb_strtolower($login), 6, MINUTE)) {
            $fail('auth.login_blocked', "Login diblokir sementara (terlalu banyak percobaan): {$who['username']}");

            return $back('Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.');
        }
        if (! $this->human()) {
            $fail('auth.login_fail', "Login gagal, verifikasi \"Saya bukan robot\" tidak lolos: {$who['username']}");

            return $back('Verifikasi "Saya bukan robot" gagal. Centang kembali lalu coba lagi.');
        }
        $user = db_connect()->table('users')->groupStart()->where('username', $login)->orWhere('email', $login)->groupEnd()
            ->where('active', 1)->get()->getRowArray();
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            Audit::log('auth.login_fail', 'Login gagal, ' . ($user ? "kata sandi salah untuk {$user['username']}" : "pengguna tidak ditemukan/nonaktif: {$who['username']}"), [
                'status' => 'fail', 'entity' => 'user', 'entity_id' => $user['id'] ?? null,
                'user' => $user ? ['id' => $user['id'], 'username' => $user['username']] : $who,
                'meta' => ['login_dicoba' => mb_substr($login, 0, 100), 'alasan' => $user ? 'kata sandi salah' : 'pengguna tidak ada atau nonaktif'],
            ]);

            return $back('Username atau kata sandi salah.');
        }
        session()->regenerate(true);
        session()->set(['uid' => $user['id'], 'stamp' => Auth::stamp($user['password'])]);
        db_connect()->table('users')->where('id', $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        Audit::log('auth.login', "Login berhasil: {$user['username']}", [
            'entity' => 'user', 'entity_id' => $user['id'], 'user' => ['id' => $user['id'], 'username' => $user['username']],
        ]);

        return redirect()->to(site_url('/'));
    }

    public function logout()
    {
        if ($u = Auth::user()) {
            Audit::log('auth.logout', "Logout: {$u['username']}", ['entity' => 'user', 'entity_id' => $u['id']]);
        }
        session()->destroy();

        return redirect()->to(site_url('login'));
    }

    public function forgot()
    {
        return view('auth/forgot');
    }

    public function sendReset()
    {
        $email = trim((string) $this->request->getPost('email'));
        $done  = redirect()->to(site_url('forgot'))->with('success', 'Jika email terdaftar, tautan atur ulang sudah dikirim. Periksa juga folder spam.');
        if ($this->throttled('forgot_' . $this->request->getIPAddress(), 5, MINUTE * 10)) {
            return redirect()->to(site_url('forgot'))->with('error', 'Terlalu banyak permintaan. Coba lagi nanti.');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $this->throttled('forgot_mail_' . mb_strtolower($email), 3, HOUR)) {
            return $done;
        }
        $db   = db_connect();
        $user = $db->table('users')->where('email', $email)->where('active', 1)->get()->getRowArray();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $db->table('password_resets')->where('user_id', $user['id'])->delete();
            $db->table('password_resets')->insert([
                'user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $error = Mailer::send($user['email'], 'Atur ulang kata sandi', view('auth/mail_reset', [
                'name' => $user['name'], 'link' => site_url("reset/{$token}"),
            ]));
            if ($error) {
                log_message('error', 'Email reset gagal: ' . $error);
            }
            Audit::log('auth.forgot', "Permintaan atur ulang kata sandi untuk {$user['username']}" . ($error ? ' (email gagal terkirim)' : ''), [
                'status' => $error ? 'fail' : 'ok', 'entity' => 'user', 'entity_id' => $user['id'],
                'user' => ['id' => $user['id'], 'username' => $user['username']], 'meta' => $error ? ['error' => Audit::scrub($error)] : [],
            ]);
        } else {
            Audit::log('auth.forgot', 'Permintaan atur ulang kata sandi untuk email yang tidak terdaftar', [
                'status' => 'fail', 'user' => ['id' => null, 'username' => '(tamu)'],
            ]);
        }

        return $done;
    }

    private function resetRow(string $token): ?array
    {
        return db_connect()->table('password_resets')->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)->where('expires_at >=', date('Y-m-d H:i:s'))->get()->getRowArray();
    }

    public function reset(string $token)
    {
        if (! $this->resetRow($token)) {
            return redirect()->to(site_url('forgot'))->with('error', 'Tautan tidak berlaku atau sudah kedaluwarsa.');
        }
        $this->response->setHeader('Referrer-Policy', 'no-referrer');

        return view('auth/reset', ['token' => $token]);
    }

    public function doReset(string $token)
    {
        $row = $this->resetRow($token);
        if (! $row) {
            return redirect()->to(site_url('forgot'))->with('error', 'Tautan tidak berlaku atau sudah kedaluwarsa.');
        }
        $pass = (string) $this->request->getPost('password');
        if (strlen($pass) < 8 || $pass !== (string) $this->request->getPost('password_confirm')) {
            return redirect()->to(site_url("reset/{$token}"))->with('error', 'Kata sandi minimal 8 karakter dan konfirmasi harus sama.');
        }
        $db = db_connect();
        $db->table('users')->where('id', $row['user_id'])->update(['password' => password_hash($pass, PASSWORD_DEFAULT), 'must_change_password' => 0]);
        $db->table('password_resets')->where('id', $row['id'])->update(['used_at' => date('Y-m-d H:i:s')]);
        $ru = $db->table('users')->select('id, username')->where('id', $row['user_id'])->get()->getRowArray();
        Audit::log('auth.reset', 'Kata sandi diatur ulang lewat tautan email: ' . ($ru['username'] ?? '#' . $row['user_id']), [
            'entity' => 'user', 'entity_id' => $row['user_id'], 'user' => ['id' => $row['user_id'], 'username' => $ru['username'] ?? '?'],
        ]);

        return redirect()->to(site_url('login'))->with('success', 'Kata sandi diperbarui. Silakan masuk.');
    }
}
