<?php

namespace App\Models;

use CodeIgniter\Model;

class PesananModel extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $allowedFields = ['kode_pesanan','id_toko','id_pelanggan','sumber_pesanan','status_pesanan','metode_pembayaran','status_pembayaran','total_pesanan','catatan_pelanggan'];
    protected $returnType = 'array';
}
