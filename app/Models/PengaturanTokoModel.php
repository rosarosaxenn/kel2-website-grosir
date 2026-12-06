<?php

namespace App\Models;

use CodeIgniter\Model;

class PengaturanTokoModel extends Model
{
    protected $table = 'pengaturan_toko_detail';
    protected $primaryKey = 'id_pengaturan';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_toko',
        'konfigurasi',
        'logo',
        'updated_at'
    ];

    protected $useTimestamps = false;

    public function getTokoAktif()
    {
        return $this->db->table('toko')
            ->where('status_aktif', true)
            ->orderBy('id_toko', 'ASC')
            ->get()
            ->getRowArray();
    }

    public function getPengaturan($idToko)
    {
        return $this->where('id_toko', $idToko)
            ->first();
    }

    public function simpanPengaturan($idToko, array $konfigurasi, $logo = null)
    {
        $data = [
            'id_toko' => $idToko,
            'konfigurasi' => json_encode(
                $konfigurasi,
                JSON_UNESCAPED_UNICODE
            ),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($logo !== null) {
            $data['logo'] = $logo;
        }

        $lama = $this->getPengaturan($idToko);

        if ($lama) {
            return $this->update($lama['id_pengaturan'], $data);
        }

        return $this->insert($data);
    }

    public function catatRiwayat(
        $idToko,
        $idPengguna,
        $aktivitas,
        $keterangan = null
    ) {
        return $this->db->table('riwayat_pengaturan_toko')
            ->insert([
                'id_toko' => $idToko,
                'id_pengguna' => $idPengguna,
                'aktivitas' => $aktivitas,
                'keterangan' => $keterangan,
                'created_at' => date('Y-m-d H:i:s')
            ]);
    }

    public function getRiwayat($idToko)
    {
        return $this->db->table('riwayat_pengaturan_toko r')
            ->select('r.*, p.nama_lengkap')
            ->join(
                'pengguna p',
                'p.id_pengguna = r.id_pengguna',
                'left'
            )
            ->where('r.id_toko', $idToko)
            ->orderBy('r.created_at', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function updateIdentitasToko($idToko, array $data)
    {
        return $this->db->table('toko')
            ->where('id_toko', $idToko)
            ->update($data);
    }
}
