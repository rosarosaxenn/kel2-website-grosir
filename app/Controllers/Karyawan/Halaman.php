<?php

namespace App\Controllers\Karyawan;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Halaman sementara untuk menu yang belum dibuat, supaya semua menu sidebar bisa diklik.
 * Kalau sebuah menu sudah punya controller sendiri, pindahkan route-nya ke controller itu.
 */
class Halaman extends BaseController
{
    private const MENU = [
        'penjualan'         => 'Penjualan',
        'barang'            => 'Data Barang',
        'persediaan'        => 'Persediaan',
        'pembelian'         => 'Pembelian',
        'pesanan-online'    => 'Pesanan Online',
        'pesanan-whatsapp'  => 'Pesanan WhatsApp',
        'pelanggan'         => 'Data Pelanggan',
        'utang'             => 'Utang Pelanggan',
        'barang-rusak'      => 'Barang Rusak',
        'riwayat-transaksi' => 'Riwayat Transaksi',
        'pengaturan-akun'   => 'Pengaturan Akun',
    ];

    public function show(string $slug)
    {
        if (! isset(self::MENU[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }
        return view('karyawan/halaman', ['title' => self::MENU[$slug], 'aktif' => $slug]);
    }
}