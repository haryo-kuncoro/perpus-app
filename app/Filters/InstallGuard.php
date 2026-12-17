<?php

namespace App\Filters;

use App\Libraries\Installer;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Sebelum terpasang semua halaman mengarah ke /install; sesudahnya /install tidak ada (404) */
class InstallGuard implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }
        $route       = trim($request->getUri()->getRoutePath(), '/');
        $isInstaller = $route === 'install' || str_starts_with($route, 'install/');
        $installed   = Installer::isInstalled();

        if ($installed && $isInstaller) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $installed && ! $isInstaller) {
            return redirect()->to(site_url('install'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
