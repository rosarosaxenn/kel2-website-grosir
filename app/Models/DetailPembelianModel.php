<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailPembelianModel extends Model
{
    protected $table            = 'detail_pembelian';
    protected $primaryKey       = 'id_detail_pembelian';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_pembelian',
        'id_barang',
        'jumlah',
        'harga_beli',
        'subtotal',
        'tanggal_kedaluwarsa',
        'kondisi_barang',
        'lokasi_simpan',
    ];

    public function getDetail($idPembelian)
    {
        return $this->select('
                detail_pembelian.*,
                barang.kode_barang,
                barang.nama_barang
            ')
            ->join(
                'barang',
                'barang.id_barang = detail_pembelian.id_barang',
                'left'
            )
            ->where('id_pembelian', $idPembelian)
            ->findAll();
    }
}
