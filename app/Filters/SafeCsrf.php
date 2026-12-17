<?php

namespace App\Filters;

use App\Libraries\BaseUrl;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

/**
 * CSRF dengan pesan yang bisa ditindaklanjuti. Sebelumnya kegagalan token tampil sebagai
 * "SecurityException::forDisallowedAction" tanpa petunjuk apa pun.
 */
class SafeCsrf extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            return $this->fail($request);
        }

        return null;
    }

    private function fail(IncomingRequest $request)
    {
        $cookie = config('Session')->cookieName;
        $open   = BaseUrl::detect();
        $conf   = config('App')->baseURL;

        if (! isset($_COOKIE[$cookie])) {
            $reason = 'cookie';
            $text   = 'Browser tidak mengirim cookie sesi. Biasanya karena alamat yang dibuka di browser berbeda dengan alamat situs (app.baseURL) sehingga formulir terkirim ke alamat lain, atau cookie diblokir.';
        } elseif ($open !== null && BaseUrl::authority($open) !== BaseUrl::authority($conf)) {
            $reason = 'host';
            $text   = 'Alamat yang dibuka di browser berbeda dengan app.baseURL di berkas .env.';
        } else {
            $reason = 'expired';
            $text   = 'Sesi sudah berakhir atau halaman sudah terlalu lama dibuka. Muat ulang halaman lalu ulangi.';
        }
        log_message('warning', "CSRF ditolak ({$reason}) {$request->getMethod()} {$request->getUri()->getPath()}");

        $response = service('response')->setStatusCode(419, 'Page Expired');
        if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return $response->setJSON(['error' => $text, 'reason' => $reason]);
        }

        return $response->setBody(view('errors/csrf', [
            'reason' => $reason, 'text' => $text, 'open' => $open, 'conf' => $conf,
            'home' => $open ?? $conf,
        ]));
    }
}
