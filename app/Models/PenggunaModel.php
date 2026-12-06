<?php

namespace App\Models;

use CodeIgniter\Model;

class PenggunaModel extends Model
{
    protected $table            = 'pengguna';
    protected $primaryKey       = 'id_pengguna';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'nama_lengkap',
        'username',
        'email',
        'password_hash',
        'role',
        'izin_kelola_barang',
        'izin_lihat_laporan',
        'izin_catat_utang',
        'status_aktif',
        'terakhir_login'
    ];
}
