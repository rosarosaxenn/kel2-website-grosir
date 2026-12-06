<?php

namespace App\Models;

use CodeIgniter\Model;

class TokoModel extends Model
{
    protected $table = 'toko';
    protected $primaryKey = 'id_toko';
    protected $allowedFields = ['nama_toko','alamat','no_telepon','status_aktif'];
    protected $returnType = 'array';
}
