<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailPenjualanModel extends Model
{
    protected $table         = 'detail_penjualan';
    protected $primaryKey    = 'id_detail_penjualan';
    protected $returnType    = 'array';

    protected $allowedFields = [
        'id_penjualan',
        'id_barang',
        'jumlah',
        'harga_satuan',
        'harga_beli_saat_transaksi',
        'subtotal',
    ];

    public function getDetail($idPenjualan)
    {
        return $this->select('
                detail_penjualan.*,
                barang.kode_barang,
                barang.nama_barang
            ')
            ->join(
                'barang',
                'barang.id_barang = detail_penjualan.id_barang',
                'left'
            )
            ->where('id_penjualan', $idPenjualan)
            ->findAll();
    }
}
