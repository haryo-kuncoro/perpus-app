<?php

namespace App\Filters;

use App\Libraries\Auth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = Auth::user();
        if (! $user) {
            session()->remove(['uid', 'stamp', 'seen']);
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['error' => 'Sesi berakhir, silakan masuk kembali.']);
            }

            $back = redirect()->to(site_url('login'));

            return Auth::$expired ? $back->with('warning', 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.') : $back;
        }
        if ($user['must_change_password'] && ! in_array(uri_string(), ['profile', 'logout'], true)) {
            return redirect()->to(site_url('profile'))->with('warning', 'Ganti kata sandi bawaan terlebih dahulu.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, private');
    }
}
