<?php

namespace App\Filters;

use App\Libraries\Auth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        foreach ($arguments ?? [] as $perm) {
            if (! Auth::can($perm)) {
                return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
