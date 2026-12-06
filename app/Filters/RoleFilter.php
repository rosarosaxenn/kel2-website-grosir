<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('auth');
        $role = session('role');

        // Belum login -> login. Role salah -> dashboard miliknya sendiri (bukan ke halaman ini lagi, jadi tidak loop).
        if (! session('logged_in')) {
            return redirect()->to('login');
        }
        if (! in_array($role, ['Pemilik', 'Karyawan', 'Pelanggan'], true)) {
            session()->destroy();
            return redirect()->to('login');
        }
        if (! in_array($role, (array) $arguments, true)) {
            return redirect()->to(dashboard_url($role));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}