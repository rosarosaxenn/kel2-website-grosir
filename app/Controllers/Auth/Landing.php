<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;

class Landing extends BaseController
{
    public function index(): string
    {
        return view('auth/landing', ['title' => 'Grosir Bu Dewi | Sembako & Kebutuhan Harian']);
    }
}