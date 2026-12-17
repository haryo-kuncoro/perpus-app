<?php

namespace App\Filters;

use App\Libraries\DatabaseBackup;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Menahan permintaan lain selagi database dipulihkan */
class RestoreGuard implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (DatabaseBackup::restoring()) {
            return service('response')->setStatusCode(503)->setHeader('Retry-After', '30')
                ->setBody('<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="15"><p style="font-family:sans-serif;text-align:center;margin-top:20vh">Database sedang dipulihkan. Halaman akan dimuat ulang otomatis.</p>');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
