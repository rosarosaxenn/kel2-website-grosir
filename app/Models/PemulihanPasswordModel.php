<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Token pemulihan kata sandi.
 * Lokasi: app/Models/PemulihanPasswordModel.php
 *
 * Satu baris token dimiliki oleh tepat satu akun: Pelanggan (id_pelanggan)
 * atau Pemilik (id_pengguna). Database menolak baris yang mengisi keduanya
 * atau tidak mengisi keduanya.
 */
class PemulihanPasswordModel extends Model
{
    protected $table         = 'pemulihan_password';
    protected $primaryKey    = 'id_pemulihan';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_pelanggan',
        'id_pengguna',
        'token_hash',
        'berlaku_sampai',
        'dipakai_pada',
    ];

    // Waktu pembuatan diisi otomatis, dipakai untuk membatasi kirim ulang.
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /** Token valid = hash cocok, belum kedaluwarsa, belum dipakai. */
    public function cariValid(string $tokenPolos): ?array
    {
        if ($tokenPolos === '') {
            return null;
        }

        return $this->where('token_hash', hash('sha256', $tokenPolos))
            ->where('berlaku_sampai >', date('Y-m-d H:i:s'))
            ->where('dipakai_pada', null)
            ->first();
    }
}