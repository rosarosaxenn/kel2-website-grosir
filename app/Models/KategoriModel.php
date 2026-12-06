<?php

namespace App\Models;

use CodeIgniter\Model;

class KategoriModel extends Model
{
    protected $table            = 'kategori';
    protected $primaryKey       = 'id_kategori';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'nama_kategori',
        'deskripsi',
        'status_aktif'
    ];

    protected $useTimestamps = false;

    /**
     * Mengambil kategori beserta jumlah produk.
     */
    public function getKategoriWithJumlahProduk(): array
    {
        return $this->db->table('kategori k')
            ->select('
                k.id_kategori,
                k.nama_kategori,
                k.deskripsi,
                k.status_aktif,
                k.created_at,
                COUNT(b.id_barang) AS jumlah_produk
            ', false)
            ->join(
                'barang b',
                'b.id_kategori = k.id_kategori',
                'left'
            )
            ->groupBy('k.id_kategori')
            ->orderBy('k.id_kategori', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Mengambil statistik kategori.
     */
    public function getStatistik(): array
    {
        $db = $this->db;

        $total = $db->table('kategori')
            ->countAllResults();

        $aktif = $db->table('kategori')
            ->where('status_aktif', true)
            ->countAllResults();

        $tidakAktif = $db->table('kategori')
            ->where('status_aktif', false)
            ->countAllResults();

        $jumlahProduk = $db->table('barang')
            ->countAllResults();

        return [
            'total'          => (int) $total,
            'aktif'          => (int) $aktif,
            'tidak_aktif'    => (int) $tidakAktif,
            'jumlah_produk'  => (int) $jumlahProduk
        ];
    }
}
