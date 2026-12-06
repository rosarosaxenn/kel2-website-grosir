<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;

class Logout extends BaseController
{
    public function index()
    {
        session()->destroy();

        return redirect()->to(site_url('login'))
            ->with('success', 'Kamu berhasil keluar dari aplikasi.');
    }
}