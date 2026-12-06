<?php

if (! function_exists('dashboard_url')) {
    /** Tujuan dashboard sesuai role. */
    function dashboard_url(?string $role): string
    {
        return match ($role) {
            'Pemilik'   => 'pemilik/dashboard',
            'Karyawan'  => 'karyawan/dashboard',
            'Pelanggan' => 'pelanggan/dashboard',
            default     => 'login',
        };
    }
}