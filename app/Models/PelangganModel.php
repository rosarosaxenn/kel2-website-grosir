<?php

namespace App\Models;

use CodeIgniter\Model;

class PelangganModel extends Model
{
    protected $table = 'pelanggan';
    protected $primaryKey = 'id_pelanggan';
    protected $allowedFields = ['kode_pelanggan','nama_pelanggan','no_hp','email','password_hash','alamat','batas_utang','status_aktif'];
    protected $returnType = 'array';
}
