<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailPesananModel extends Model
{
    protected $table         = 'detail_pesanan';
    protected $primaryKey    = 'id_detail_pesanan';
    protected $returnType    = 'array';

    protected $allowedFields = [
        'id_pesanan',
        'id_barang',
        'jumlah',
        'harga_satuan',
        'subtotal',
        'status_item',
        'id_barang_pengganti',
        'catatan',
        'lokasi_simpan',
    ];

    public function getDetail($idPesanan)
    {
        return $this->select('
                detail_pesanan.*,
                barang.kode_barang,
                barang.nama_barang
            ')
            ->join(
                'barang',
                'barang.id_barang = detail_pesanan.id_barang',
                'left'
            )
            ->where('id_pesanan', $idPesanan)
            ->findAll();
    }
}
