<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Wajib login; akun yang dinonaktifkan langsung kehilangan akses. */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (current_user()) {
            return null;
        }
        if (session('user_id')) {
            session()->remove('user_id');
        }
        if ($request->isAJAX()) {
            return service('response')->setStatusCode(401)->setJSON(['message' => 'Sesi berakhir, silakan login kembali.']);
        }
        if ($request->is('get')) {
            session()->set('intended', (string) current_url(true));
        }

        return redirect()->to('login')->with('error', 'Silakan masuk terlebih dahulu.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman privat tidak disimpan cache browser.
        $response->setHeader('Cache-Control', 'no-store, private');
    }
}
