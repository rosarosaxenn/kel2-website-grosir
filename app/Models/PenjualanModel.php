<?php

namespace App\Models;

use CodeIgniter\Model;

class PenjualanModel extends Model
{
    protected $table         = 'penjualan';
    protected $primaryKey    = 'id_penjualan';
    protected $returnType    = 'array';

    protected $allowedFields = [
        'no_nota',
        'id_toko',
        'id_pelanggan',
        'id_pesanan',
        'sumber_penjualan',
        'tanggal_penjualan',
        'subtotal',
        'pembulatan',
        'total_belanja',
        'metode_pembayaran',
        'jumlah_bayar',
        'kembalian',
        'status_penjualan',
        'id_pengguna',
        'catatan',
    ];

    public function getLaporan($awal, $akhir)
    {
        return $this->select('
                penjualan.*,
                pelanggan.nama_pelanggan
            ')
            ->join(
                'pelanggan',
                'pelanggan.id_pelanggan = penjualan.id_pelanggan',
                'left'
            )
            ->where(
                'tanggal_penjualan >=',
                $awal . ' 00:00:00'
            )
            ->where(
                'tanggal_penjualan <=',
                $akhir . ' 23:59:59'
            )
            ->orderBy('tanggal_penjualan', 'DESC')
            ->findAll();
    }
}
